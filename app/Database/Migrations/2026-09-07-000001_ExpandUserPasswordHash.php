<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class ExpandUserPasswordHash extends Migration
{
    public function up()
    {
        $this->forge->modifyColumn('users', [
            'pass' => [
                'name' => 'pass',
                'type' => 'VARCHAR',
                'constraint' => 255,
                'null' => false,
            ],
        ]);
    }

    public function down()
    {
        // Retain the safe hash capacity; shrinking could truncate credentials.
        $this->forge->modifyColumn('users', [
            'pass' => [
                'name' => 'pass',
                'type' => 'VARCHAR',
                'constraint' => 255,
                'null' => false,
            ],
        ]);
    }
}
