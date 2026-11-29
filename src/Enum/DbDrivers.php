<?php

declare(strict_types=1);

namespace App\Enum;

enum DbDrivers: string
{
    case PostgreSQL = 'postgresql';
    // The Symfony CLI exports DATABASE_URL with this scheme.
    case Postgres = 'postgres';
    case MySQL = 'mysql';
    case MariaDB = 'mariadb';
}
