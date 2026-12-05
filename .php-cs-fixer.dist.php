<?php

$finder = (new PhpCsFixer\Finder())
    ->in(__DIR__)
    ->exclude('var')
    ->notPath([
        'config/bundles.php',
        'config/reference.php',
        // Third-party code, also excluded from PHPStan and Rector
        'src/Service/PhpXlsxGenerator.php',
        // Copied from elkuku/symfony-utils by its recipe, keep it identical
        'bin/maintenance.php',
    ])
;

return (new PhpCsFixer\Config())
    ->setRiskyAllowed(true)
    ->setRules([
        '@Symfony' => true,
        '@Symfony:risky' => true,
        // Rector's withPhpSets() adds declare(strict_types=1); don't let the two fight
        'declare_strict_types' => false,
        '@autoPHPMigration' => true,
        // Import classes like Rector's withImportNames() does, so both tools agree
        'global_namespace_import' => [
            'import_classes' => true,
            'import_constants' => false,
            'import_functions' => false,
        ],
    ])
    ->setFinder($finder)
;
