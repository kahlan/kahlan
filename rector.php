<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;

return RectorConfig::configure()
    ->withPaths([__DIR__ . '/src'])
    ->withSkip([
        __DIR__ . '/src/Jit/TokenStream.php',
        \Rector\Php74\Rector\If_\IfToNullCoalescingAssignRector::class,
        \Rector\Php73\Rector\FuncCall\StringifyStrNeedlesRector::class => [
            __DIR__ . '/src/Reporter/Coverage/Collector.php',
        ],
        // Injects `\Kahlan\Plugin\Quit::quit` in patched code: `::class` would drop the leading backslash.
        \Rector\Php55\Rector\String_\StringClassNameToClassConstantRector::class => [
            __DIR__ . '/src/Jit/Patcher/Quit.php',
        ],
    ])
    ->withPhpSets()
    ->withImportNames();
