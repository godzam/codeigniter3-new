<?php

namespace AppTests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;

/**
 * The separate database server for writing (CI_DB_driver::$write), with two
 * SQLite files standing in for the two servers: whatever is written to one
 * never shows up in the other, like a replica that never catches up.
 */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class WriteServerTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        if (!extension_loaded('sqlite3')) {
            $this->markTestSkipped('Needs the sqlite3 extension.');
        }

        $system = dirname(__DIR__, 2).'/system/';
        if (!defined('BASEPATH')) {
            define('BASEPATH', $system);
        }
        eval('function log_message() {} function is_cli() { return true; } function config_item($k) { return ""; }');
        require_once $system.'database/DB_driver.php';
        require_once $system.'database/DB_query_builder.php';
        eval('class CI_DB extends CI_DB_query_builder {}');
        require_once $system.'database/DB_result.php';
        require_once $system.'database/drivers/sqlite3/sqlite3_driver.php';
        require_once $system.'database/drivers/sqlite3/sqlite3_result.php';
        eval('class CI_DB_test_driver extends CI_DB_sqlite3_driver {
            public static $start = false;
            protected function _starts_on_writer() { return self::$start; }
        }');

        $this->dir = sys_get_temp_dir().'/write-server-'.bin2hex(random_bytes(4));
        mkdir($this->dir);
        foreach (['read', 'write'] as $server) {
            $file = new \SQLite3($this->dir.'/'.$server);
            $file->exec('CREATE TABLE items (id INTEGER PRIMARY KEY, name TEXT)');
            $file->exec("INSERT INTO items (name) VALUES ('on $server')");
            $file->close();
        }
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->dir.'/*') ?: []);
        rmdir($this->dir);
    }

    /**
     * @return \CI_DB_sqlite3_driver
     */
    private function connect(bool $split = true, bool $start = false)
    {
        \CI_DB_test_driver::$start = $start;
        $db = new \CI_DB_test_driver([
            'database' => $this->dir.'/read', 'dbdriver' => 'sqlite3', 'db_debug' => false,
            // SQLite has no servers; the host only switches the feature on.
            'write' => ['hostname' => $split ? 'writer' : '', 'port' => '', 'database' => $this->dir.'/write'],
        ]);
        $db->initialize();

        return $db;
    }

    /**
     * @return array<int, string>
     */
    private function names($db): array
    {
        return array_column($db->select('name')->order_by('id')->get('items')->result_array(), 'name');
    }

    public function testNothingChangesWhileItIsNotFilledIn(): void
    {
        $db = $this->connect(false, true);
        $db->insert('items', ['name' => 'new']);

        $this->assertFalse($db->has_writer());
        $this->assertSame($db, $db->writer());
        $this->assertSame(['on read', 'new'], $this->names($db));
    }

    public function testReadsStayAndWritesMoveTogetherWithTheReadsAfterThem(): void
    {
        $db = $this->connect();
        $this->assertSame(['on read'], $this->names($db));

        $db->insert('items', ['name' => 'new']);
        $this->assertSame(2, $db->insert_id());
        $this->assertSame(1, $db->affected_rows());
        $this->assertSame(['on write', 'new'], $this->names($db));

        $this->assertSame(['on read'], $this->names($this->connect()), 'the read server was not written to');
    }

    public function testATransactionRunsOnTheWriteServer(): void
    {
        $db = $this->connect();
        $db->trans_begin();
        $this->assertSame(['on write'], $this->names($db));
        $db->insert('items', ['name' => 'new']);
        $db->trans_rollback();
        $this->assertSame(['on write'], $this->names($db));
    }

    public function testWriterDoesNotMoveTheOtherQueries(): void
    {
        $db = $this->connect();
        $this->assertSame(['on write'], $this->names($db->writer()));
        $db->writer()->insert('items', ['name' => 'new']);
        $this->assertSame(['on read'], $this->names($db));
        $this->assertStringContainsString('SELECT', $db->last_query());
    }

    public function testARequestCanStartOnTheWriteServer(): void
    {
        $db = $this->connect(true, true);
        $this->assertSame(['on write'], $this->names($db));
        $db->close();
        $this->assertFalse($db->conn_id);
        $this->assertSame(['on write'], $this->names($db), 'and stays there after connecting again');
    }

    public function testParameters(): void
    {
        $base = ['hostname' => 'localhost', 'username' => 'u', 'password' => 'p', 'failover' => [['hostname' => 'spare']]];
        $this->assertSame($base, \CI_DB_driver::writer_params($base));

        // Only a port: "localhost" would use MySQL's socket and ignore it.
        $p = \CI_DB_driver::writer_params($base + ['write' => ['hostname' => '', 'port' => '3307', 'username' => '', 'sticky' => '5']]);
        $this->assertSame(['127.0.0.1', '3307', 'u', []], [$p['hostname'], $p['port'], $p['username'], $p['failover']]);

        $p = \CI_DB_driver::writer_params($base + ['write' => ['hostname' => 'primary', 'username' => 'w', 'password' => 's']]);
        $this->assertSame(['primary', 'w', 's'], [$p['hostname'], $p['username'], $p['password']]);

        $this->expectException(\RuntimeException::class);
        \CI_DB_driver::writer_params(['dsn' => 'mysql:host=a', 'write' => ['hostname' => 'b']]);
    }

    #[DataProvider('queries')]
    public function testWhatMayUseTheReadServer(bool $readOnly, string $sql): void
    {
        $this->assertSame($readOnly, (new \CI_DB_test_driver([]))->is_read_only($sql), $sql);
    }

    /**
     * @return iterable<array{bool, string}>
     */
    public static function queries(): iterable
    {
        foreach ([
            'SELECT * FROM a', "\n  select 1", '(SELECT 1) UNION (SELECT 2)', 'SHOW TABLES', 'DESCRIBE a', 'EXPLAIN SELECT 1',
            'WITH x AS (SELECT 1) SELECT * FROM x', 'SELECT updated_at, block FROM a', 'SELECT 1;',
        ] as $sql) {
            yield [true, $sql];
        }
        foreach ([
            'INSERT INTO a VALUES (1)', 'UPDATE a SET b=1', 'DELETE FROM a', 'REPLACE INTO a VALUES (1)', 'TRUNCATE a', 'CREATE TABLE a (b INT)',
            'ALTER TABLE a ADD b INT', 'DROP TABLE a', 'OPTIMIZE TABLE a', 'CALL p()', 'SET @a = 1', '/* note */ SELECT 1',
            'SELECT * FROM a FOR UPDATE', 'SELECT * FROM a LOCK IN SHARE MODE', "SELECT GET_LOCK('a', 1)", "SELECT RELEASE_LOCK('a')",
            'SELECT pg_advisory_unlock(1)', 'SELECT LAST_INSERT_ID()', "SELECT nextval('s')", "SELECT * INTO OUTFILE 'f' FROM a",
            'WITH x AS (SELECT 1) DELETE FROM a', 'EXPLAIN ANALYZE UPDATE a SET b=1', 'SELECT 1; DELETE FROM a',
        ] as $sql) {
            yield [false, $sql];
        }
    }
}
