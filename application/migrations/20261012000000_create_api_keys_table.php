<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * API keys for the REST API of generated modules (Admin -> API).
 *
 * Only the SHA-256 hash of a key is stored, never the key. `hint` is its first
 * characters, to recognise it in the list. `abilities` is JSON:
 * {"products": ["read", "create"]}.
 */
class Migration_Create_api_keys_table extends CI_Migration
{
    public function up()
    {
        $this->dbforge->add_field(array(
            'id' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true),
            'name' => array('type' => 'VARCHAR', 'constraint' => 60),
            'key_hash' => array('type' => 'CHAR', 'constraint' => 64),
            'hint' => array('type' => 'VARCHAR', 'constraint' => 12),
            'abilities' => array('type' => 'TEXT'),
            'rate_limit' => array('type' => 'INT', 'constraint' => 11, 'unsigned' => true),
            'expires_on' => array('type' => 'DATE', 'null' => true),
            'last_used_at' => array('type' => 'DATETIME', 'null' => true),
            'created_at' => array('type' => 'DATETIME'),
            'updated_at' => array('type' => 'DATETIME'),
        ));
        $this->dbforge->add_key('id', true);
        $this->dbforge->create_table('api_keys');
        $this->db->query('CREATE UNIQUE INDEX api_keys_hash_unique ON api_keys (key_hash)');
    }

    public function down()
    {
        $this->dbforge->drop_table('api_keys');
    }
}
