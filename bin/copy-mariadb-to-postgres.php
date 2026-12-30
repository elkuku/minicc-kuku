<?php

/*
 * Copies all application data from a MariaDB/MySQL database into a PostgreSQL
 * database that already has the schema (run doctrine:migrations:migrate first).
 * The target tables are emptied first. Everything runs in one transaction.
 *
 * Usage: php bin/copy-mariadb-to-postgres.php <source-url> <target-url>
 *   php bin/copy-mariadb-to-postgres.php 'mysql://main:main@127.0.0.1:3306/main' "$DATABASE_URL"
 */

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Tools\DsnParser;

require dirname(__DIR__).'/vendor/autoload.php';

/** @var list<string> $arguments */
$arguments = $_SERVER['argv'] ?? [];

if (3 !== count($arguments)) {
    fwrite(\STDERR, "Usage: php bin/copy-mariadb-to-postgres.php <source-url> <target-url>\n");
    exit(1);
}

// Parents before children, so that the foreign keys hold during the copy.
$tables = ['payment_method', 'user', 'store', 'contract', 'deposit', 'transaction'];

$parser = new DsnParser(['mysql' => 'pdo_mysql', 'mariadb' => 'pdo_mysql', 'postgres' => 'pdo_pgsql', 'postgresql' => 'pdo_pgsql']);
$source = DriverManager::getConnection($parser->parse($arguments[1]));
$target = DriverManager::getConnection($parser->parse($arguments[2]));

$quote = static fn (Connection $connection, string $name): string => $connection->quoteSingleIdentifier($name);

$target->transactional(static function (Connection $target) use ($source, $tables, $quote): void {
    $target->executeStatement(
        'TRUNCATE '.implode(', ', array_map(static fn (string $t): string => $quote($target, $t), $tables)).' RESTART IDENTITY'
    );

    foreach ($tables as $table) {
        $rows = $source->fetchAllAssociative('SELECT * FROM '.$quote($source, $table).' ORDER BY id');

        foreach ($rows as $row) {
            $target->insert(
                $quote($target, $table),
                array_combine(array_map(static fn (string $c): string => $quote($target, $c), array_keys($row)), $row)
            );
        }

        // Inserting explicit ids does not move the identity sequence.
        $target->executeQuery(sprintf(
            "SELECT setval(pg_get_serial_sequence('%s', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM %s",
            $quote($target, $table),
            $quote($target, $table),
        ));

        $copied = $target->fetchOne('SELECT COUNT(*) FROM '.$quote($target, $table));
        $copied = is_numeric($copied) ? (int) $copied : 0;
        if ($copied !== count($rows)) {
            throw new RuntimeException(sprintf('%s: %d rows read, %d rows in the target', $table, count($rows), $copied));
        }

        printf("%-15s %6d rows\n", $table, $copied);
    }
});

echo "Done.\n";
