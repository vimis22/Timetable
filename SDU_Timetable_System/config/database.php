<?php
/**
 * PostgreSQL connection settings.
 *
 * Every value can be overridden with an environment variable
 * (SDU_DB_HOST, SDU_DB_PORT, SDU_DB_NAME, SDU_DB_USER, SDU_DB_PASSWORD),
 * which is handy for local testing or deployment without editing this file.
 */
return [
    'host'     => getenv('SDU_DB_HOST') ?: 'localhost',
    'port'     => getenv('SDU_DB_PORT') ?: '5432',
    'dbname'   => getenv('SDU_DB_NAME') ?: 'sdu_time',
    'user'     => getenv('SDU_DB_USER') ?: 'postgres',
    'password' => getenv('SDU_DB_PASSWORD') ?: '11110000',
];
