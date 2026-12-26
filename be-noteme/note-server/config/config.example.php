<?php
return [
    'db_host' => '127.0.0.1',
    'db_port' => 3306,
    'db_name' => 'noteme',
    'db_user' => 'root',
    'db_password' => '',
    'rpc_secret' => 'replace-with-a-long-random-secret',
    'cache_dir' => __DIR__ . '/../../storage/cache',
    'cache_ttl' => 60,
    'dedup_dir' => __DIR__ . '/../../storage/rpc-history',
    'dedup_ttl' => 300,
    'log_file' => __DIR__ . '/../../storage/logs/note.log'
];
