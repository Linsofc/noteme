<?php
return [
    'db_host' => '127.0.0.1',
    'db_port' => 3306,
    'db_name' => 'noteme',
    'db_user' => 'root',
    'db_password' => '',
    'frontend_origin' => 'http://127.0.0.1:5500',
    'frontend_asset_base_url' => 'http://127.0.0.1:5500',
    'note_server_url' => 'http://127.0.0.1:8001',
    'rpc_secret' => 'replace-with-a-long-random-secret',
    'session_name' => 'noteme_session',
    'retry_attempts' => 3,
    'rpc_timeout_seconds' => 2,
    'retry_delay_ms' => 150,
    'log_file' => __DIR__ . '/../../storage/logs/main.log'
];
