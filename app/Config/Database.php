<?php

namespace Config;

use CodeIgniter\Database\Config;

/**
 * Database Configuration
 *
 * Connection settings come from the DB_* variables (environment or .env).
 */
class Database extends Config
{
    /**
     * The directory that holds the Migrations and Seeds directories.
     */
    public string $filesPath = APPPATH . 'Database' . DIRECTORY_SEPARATOR;

    /**
     * Lets you choose which connection group to use if no other is specified.
     */
    public string $defaultGroup = 'default';

    /**
     * PostgreSQL.
     *
     * @var array<string, mixed>
     */
    public array $default = [
        'DSN'        => '',
        'hostname'   => '127.0.0.1',
        'username'   => 'postgres',
        'password'   => '',
        'database'   => '',
        'schema'     => 'public',
        'DBDriver'   => 'Postgre',
        'DBPrefix'   => '',
        'pConnect'   => false,
        'DBDebug'    => true,
        'charset'    => 'utf8',
        'swapPre'    => '',
        'failover'   => [],
        'port'       => 5432,
        'dateFormat' => [
            'date'     => 'Y-m-d',
            'datetime' => 'Y-m-d H:i:s',
            'time'     => 'H:i:s',
        ],
    ];

    /**
     * SQLite, for local development.
     *
     * @var array<string, mixed>
     */
    public array $sqlite = [
        'database'    => ROOTPATH . 'db.sqlite3',
        'DBDriver'    => 'SQLite3',
        'DBPrefix'    => '',
        'DBDebug'     => true,
        'swapPre'     => '',
        'failover'    => [],
        'foreignKeys' => false,
        'busyTimeout' => 1000,
        'synchronous' => null,
        'dateFormat'  => [
            'date'     => 'Y-m-d',
            'datetime' => 'Y-m-d H:i:s',
            'time'     => 'H:i:s',
        ],
    ];

    public function __construct()
    {
        parent::__construct();

        // getenv() and not env(): real environment variables must win over .env.
        $driver = getenv('DB_CONNECTION') ?: 'sqlite';

        // Local PHP without ext-pgsql falls back to SQLite; production must fail loudly instead.
        if ($driver === 'sqlite' || (ENVIRONMENT !== 'production' && ! extension_loaded('pgsql'))) {
            $this->defaultGroup = 'sqlite';

            $path = getenv('DB_DATABASE') ?: $this->sqlite['database'];

            $this->sqlite['database'] = strpbrk($path, '/\\') === false ? ROOTPATH . $path : $path;

            return;
        }

        $this->default['hostname'] = getenv('DB_HOST') ?: $this->default['hostname'];
        $this->default['port']     = (int) (getenv('DB_PORT') ?: $this->default['port']);
        $this->default['database'] = getenv('DB_DATABASE') ?: $this->default['database'];
        $this->default['username'] = getenv('DB_USERNAME') ?: $this->default['username'];
        $this->default['password'] = getenv('DB_PASSWORD') ?: $this->default['password'];
    }
}
