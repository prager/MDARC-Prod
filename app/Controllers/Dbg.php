<?php

namespace App\Controllers;

use CodeIgniter\HTTP\RedirectResponse;

class Dbg extends BaseController
{
    public function db()
    {
        $cfg = config('Database');
        $group = $cfg->defaultGroup ?? 'default';
        $active = (array) ($cfg->$group ?? []);

        // mask password
        if (isset($active['password'])) $active['password'] = '********';

        // lengths help catch hidden spaces/BOM
        $lens = [];
        foreach (['hostname','username','database','password','DBDriver','port'] as $k) {
            if (isset($cfg->$group[$k])) $lens[$k.'_len'] = strlen((string) $cfg->$group[$k]);
        }

        return $this->response->setJSON([
            'CI_ENVIRONMENT' => env('CI_ENVIRONMENT'),
            'defaultGroup'   => $group,
            'active'         => $active,
            'dsn'            => env('database.default.DSN'),
            'database_url'   => getenv('DATABASE_URL') ?: null,
            'lengths'        => $lens,
        ]);
    }
}
