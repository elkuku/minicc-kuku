<?php

declare(strict_types=1);

namespace App\Service;

use App\Enum\DbDrivers;
use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Process;
use ValueError;

/**
 * @see \App\Tests\Service\BackupManagerTest
 */
readonly class BackupManager
{
    public function __construct(
        #[Autowire(env: 'DATABASE_URL')]
        private string $databaseUrl,
    ) {
    }

    public function getDbUrl(): string
    {
        return $this->databaseUrl;
    }

    /**
     * @throws ProcessFailedException
     */
    public function runBackup(string $backupFile): void
    {
        $process = Process::fromShellCommandline(
            $this->getBackupCommand().' > '.escapeshellarg($backupFile)
        );
        $process->setTimeout(300);
        $process->mustRun();
    }

    public function getBackupCommand(): string
    {
        if ('' === $this->databaseUrl || '0' === $this->databaseUrl) {
            throw new RuntimeException('No DATABASE_URL found in environment');
        }

        $parts = parse_url($this->databaseUrl);
        if (false === $parts) {
            throw new RuntimeException('Invalid DATABASE_URL format');
        }

        $scheme = $parts['scheme'] ?? '';

        try {
            $dbDriver = DbDrivers::from($scheme);
        } catch (ValueError) {
            throw new RuntimeException('Invalid DB driver');
        }

        $dbUser = $parts['user'] ?? '';
        $dbPass = $parts['pass'] ?? '';
        $dbHost = $parts['host'] ?? '';
        $dbPort = $parts['port'] ?? '';
        $dbName = ltrim($parts['path'] ?? '', '/');

        return match ($dbDriver) {
            DbDrivers::PostgreSQL, DbDrivers::Postgres => sprintf(
                '%s pg_dump -h %s -p %s -U %s %s',
                sprintf('PGPASSWORD=%s', escapeshellarg($dbPass)),
                escapeshellarg($dbHost),
                escapeshellarg((string) $dbPort),
                escapeshellarg($dbUser),
                escapeshellarg($dbName)
            ),
            DbDrivers::MySQL => sprintf(
                'mysqldump --no-tablespaces -h%s -P%s -u%s -p%s %s',
                escapeshellarg($dbHost),
                escapeshellarg((string) $dbPort),
                escapeshellarg($dbUser),
                escapeshellarg($dbPass),
                escapeshellarg($dbName)
            ),
            DbDrivers::MariaDB => sprintf(
                'mariadb-dump --no-tablespaces -h%s -P%s -u%s -p%s %s',
                escapeshellarg($dbHost),
                escapeshellarg((string) $dbPort),
                escapeshellarg($dbUser),
                escapeshellarg($dbPass),
                escapeshellarg($dbName)
            ),
        };
    }
}
