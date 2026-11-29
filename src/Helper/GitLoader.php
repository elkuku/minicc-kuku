<?php

declare(strict_types=1);

namespace App\Helper;

use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * @see \App\Tests\Helper\GitLoaderTest
 */
class GitLoader
{
    public function __construct(
        #[Autowire(param: 'kernel.project_dir')]
        private readonly string $rootDir,
    ) {
    }

    public function getBranchName(): string
    {
        $gitHeadFile = $this->rootDir.'/.git/HEAD';
        $branchName = 'no branch name';

        $stringFromFile = file_exists($gitHeadFile)
            ? file($gitHeadFile, FILE_USE_INCLUDE_PATH) : '';

        if (\is_array($stringFromFile)) {
            $firstLine = trim($stringFromFile[0]);

            // On a branch, HEAD holds "ref: refs/heads/<branch>". On a detached HEAD, e.g. a CI
            // checkout of a single commit, it holds only the commit hash.
            $branchName = str_starts_with($firstLine, 'ref: refs/heads/')
                ? substr($firstLine, \strlen('ref: refs/heads/'))
                : 'detached at '.substr($firstLine, 0, 7);
        }

        return $branchName;
    }

    public function getLastCommitMessage(): string
    {
        $gitCommitMessageFile = $this->rootDir.'/.git/COMMIT_EDITMSG';
        $commitMessage = file_exists($gitCommitMessageFile)
            ? file($gitCommitMessageFile, FILE_USE_INCLUDE_PATH) : '';

        return \is_array($commitMessage) ? trim($commitMessage[0]) : '';
    }

    /**
     * @return array{author: string, date: string, sha: string}
     */
    public function getLastCommitDetail(): array
    {
        $matches = [];
        $gitLogFile = $this->rootDir.'/.git/logs/HEAD';
        $gitLogs = file_exists($gitLogFile)
            ? file($gitLogFile, FILE_USE_INCLUDE_PATH) : [];
        $sha = trim(
            (string) $this->execCommand(
                'cd '.$this->rootDir.' && git rev-parse --short HEAD'
            )
        );

        if ($gitLogs) {
            preg_match(
                "/([\w]+) ([\w]+) ([\w\s]+) (<[\w.@]+>) ([\d]+) ([\d-]+)\tcommit: ([\w\s]+)/",
                end($gitLogs),
                $matches
            );
        }

        $logs = [];

        $logs['author'] = $matches[3] ?? 'not defined';
        $logs['date'] = isset($matches[5]) ? date('Y/m/d H:i', (int) $matches[5])
            : 'not defined';
        $logs['sha'] = $sha;

        return $logs;
    }

    protected function execCommand(string $command): bool|string
    {
        ob_start();
        $lastLine = system($command, $status);

        if (0 !== $status) {
            // Command exited with a status != 0
            if ($lastLine) {
                throw new RuntimeException($lastLine);
            }

            throw new RuntimeException('An unknown error occurred');
        }

        ob_end_clean();

        return $lastLine;
    }
}
