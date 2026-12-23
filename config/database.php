<?php
/**
 * This user is only created so that the students who check my work
 * can still access the database and get real data from there.
 * 
 * Also works with .env file as long as the variable names are the same.
 */

return [
    'host'    => getenv('DB_HOST') ?: 'mysql-tural.alwaysdata.net',
    'port'    => getenv('DB_PORT') ?: '3306',
    'dbname'  => getenv('DB_NAME') ?: 'tural_todo_db',
    'user'    => getenv('DB_USER') ?: 'tural_project',
    'pass'    => getenv('DB_PASS') ?: 'Tural1234Project',
    'charset' => 'utf8mb4',
];
