<?php

use Rector\Config\RectorConfig;
use Rector\Exception\Configuration\InvalidConfigurationException;
use Rector\PHPUnit\PHPUnit100\Rector\Class_\ParentTestClassConstructorRector;
use Rector\Symfony\Bridge\Symfony\Routing\SymfonyRoutesProvider;
use Rector\Symfony\Contract\Bridge\Symfony\Routing\SymfonyRoutesProviderInterface;
use Rector\Symfony\Symfony30\Rector\MethodCall\StringFormTypeToClassRector;
use Rector\Symfony\Symfony34\Rector\Closure\ContainerGetNameToTypeInTestsRector;

try {
    return RectorConfig::configure()
        ->withPaths([
            __DIR__.'/src',
            __DIR__.'/tests',
        ])
        ->withSkip([
            __DIR__.'/src/Service/PhpXlsxGenerator.php',
            // Generated migrations that already ran: keep them as they are.
            __DIR__.'/src/Migrations',
            __DIR__.'/tests/bootstrap.php',
            Rector\PHPUnit\CodeQuality\Rector\Class_\PreferPHPUnitThisCallRector::class,
            // 'routing.loader' has no public class-name alias in the container
            ContainerGetNameToTypeInTestsRector::class => [
                __DIR__.'/tests/Controller/ControllerNamingTest.php',
            ],
            // WebTestCase::__construct() is final; overriding it is a fatal error
            ParentTestClassConstructorRector::class => [
                __DIR__.'/tests/Twig/TwigExtension2Test.php',
            ],
            // Rector 2.9.3 reports the existing $token parameter as a change.
            // Remove after the fix https://github.com/rectorphp/rector-src/pull/9170 is released.
            Rector\Arguments\Rector\ClassMethod\ArgumentAdderRector::class => [
                __DIR__.'/src/Security/AppUserChecker.php',
            ],
        ])

        ->withSymfonyContainerXml(__DIR__.'/var/cache/dev/App_KernelDevDebugContainer.xml')
        ->withSymfonyContainerPhp(__DIR__.'/tests/symfony-container.php')
        ->registerService(SymfonyRoutesProvider::class, SymfonyRoutesProviderInterface::class)
        ->withPreparedSets(
            deadCode: true,
            codeQuality: true,
            codingStyle: true,
            typeDeclarations: true,
            privatization: true,
            rectorPreset: true,
            phpunitCodeQuality: true,
            doctrineCodeQuality: true,
            symfonyCodeQuality: true,
            symfonyConfigs: true,
        )
        ->withAttributesSets(
            symfony: true,
            doctrine: true
        )
        ->withComposerBased(
            twig: true,
            doctrine: true,
            phpunit: true,
            symfony: true
        )
        ->withPhpSets()
        ->withImportNames(removeUnusedImports: true)
        ->withRules([
            //  StringFormTypeToClassRector::class,
        ]);
} catch (InvalidConfigurationException $e) {
    echo $e->getMessage();
}
