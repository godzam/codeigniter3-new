<?php

defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH.'src/autoload.php';

use App\Api\Access;

/**
 * The stored API keys (table api_keys). See App\Api\Access for what a key looks
 * like and what it may do.
 *
 * @property CI_DB_query_builder $db
 */
class Apikeys
{
    protected $CI;

    public function __construct()
    {
        $this->CI = &get_instance();
        $this->CI->load->database();
    }

    /**
     * False until the migration has run.
     */
    public function available()
    {
        return $this->CI->db->writer()->table_exists('api_keys');
    }

    /**
     * The key a client sent, or null when it does not exist or has expired.
     *
     * @return array<string, mixed>|null
     */
    public function authenticate($plain)
    {
        if (!Access::wellFormed($plain) || !$this->available()) {
            return null;
        }

        // On the write server, if there is one: a deleted key stops at once, and noting
        // the use below does not move the rest of the request there.
        $db = $this->CI->db->writer();
        $row = $db->get_where('api_keys', ['key_hash' => Access::hash($plain)])->row_array();
        if (!$row || ($row['expires_on'] !== null && $row['expires_on'] < date('Y-m-d'))) {
            return null;
        }

        // Once a minute is precise enough, and saves a write on every request.
        if ($row['last_used_at'] === null || strtotime($row['last_used_at']) < time() - 60) {
            $db->where('id', $row['id'])->update('api_keys', ['last_used_at' => date('Y-m-d H:i:s')]);
        }

        return self::decode($row);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find($id)
    {
        $row = $this->CI->db->get_where('api_keys', ['id' => (int) $id])->row_array();

        return $row ? self::decode($row) : null;
    }

    /**
     * @param array<string, mixed> $values name, abilities, rate_limit, expires_on
     *
     * @return array{id: int, plain: string} the only time the key itself is available
     */
    public function create(array $values)
    {
        $key = Access::generate();
        $now = date('Y-m-d H:i:s');
        $this->CI->db->insert('api_keys', self::encode($values) + [
            'key_hash' => $key['hash'],
            'hint' => $key['hint'],
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return ['id' => (int) $this->CI->db->insert_id(), 'plain' => $key['plain']];
    }

    /**
     * @param array<string, mixed> $values
     */
    public function update($id, array $values)
    {
        $this->CI->db->where('id', (int) $id)->update('api_keys', self::encode($values) + ['updated_at' => date('Y-m-d H:i:s')]);
    }

    public function delete($id)
    {
        $this->CI->db->where('id', (int) $id)->delete('api_keys');
    }

    /**
     * Takes a deleted module away from every key, so that a new module with the
     * same name does not inherit access.
     */
    public function forget_module($slug)
    {
        if (!$this->available()) {
            return;
        }

        foreach ($this->CI->db->select('id, abilities')->get('api_keys')->result_array() as $row) {
            $abilities = self::decode($row)['abilities'];
            if (isset($abilities[$slug])) {
                unset($abilities[$slug]);
                $this->CI->db->where('id', $row['id'])->update('api_keys', self::encode(['abilities' => $abilities]));
            }
        }
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    protected static function decode(array $row)
    {
        $abilities = json_decode((string) $row['abilities'], true);

        return ['abilities' => is_array($abilities) ? $abilities : []] + $row;
    }

    /**
     * @param array<string, mixed> $values
     *
     * @return array<string, mixed>
     */
    protected static function encode(array $values)
    {
        return ['abilities' => json_encode((object) $values['abilities'])] + $values;
    }
}
