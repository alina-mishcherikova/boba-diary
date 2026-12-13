<?php

declare(strict_types=1);

use Rector\CodeQuality\Rector\If_\ExplicitNullableObjectInstanceRector;
use Rector\Config\RectorConfig;
use Rector\Php82\Rector\Class_\ReadOnlyClassRector;

return RectorConfig::configure()
    ->withPaths([
        __DIR__.'/src',
        __DIR__.'/tests',
    ])
    ->withPhpSets()
    ->withComposerBased(symfony: true)
    ->withPreparedSets(
        deadCode: true,
        codeQuality: true,
        typeDeclarations: true,
    )
    ->withSkip([
        // Symfony services may need to be proxied.
        ReadOnlyClassRector::class => [__DIR__.'/src/Service'],
        // Keep the report's check that exactly one association is set.
        ExplicitNullableObjectInstanceRector::class => [__DIR__.'/src/Entity/Report.php'],
    ]);
