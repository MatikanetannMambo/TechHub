<?php
/**
 * TechHub Database Configuration Template
 *
 * Copy this file to `config/database.local.php` and adjust values for your
 * local MySQL / MariaDB server. Never commit `config/database.local.php`.
 */

return [
    'host' => getenv('TECHHUB_DB_HOST') ?: '127.0.0.1',
    'port' => getenv('TECHHUB_DB_PORT') ?: '3306',
    'dbname' => getenv('TECHHUB_DB_NAME') ?: 'techhub',
    'username' => getenv('TECHHUB_DB_USER') ?: 'root',
    'password' => getenv('TECHHUB_DB_PASS') !== false ? getenv('TECHHUB_DB_PASS') : '',
    'charset' => 'utf8mb4',
];
