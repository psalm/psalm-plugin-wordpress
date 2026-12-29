<?php

declare(strict_types=1);

use PhpCsFixer\Config;
use PhpCsFixer\Finder;
use PhpCsFixer\Runner\Parallel\ParallelConfigFactory;

return (new Config())
    ->setUnsupportedPhpVersionAllowed(true)
    ->setRiskyAllowed(false)
    ->setRules([
        '@PER-CS3x0' => true,
        'binary_operator_spaces' => ['default' => 'single_space'],
        // import
        'global_namespace_import' => [
            'import_classes' => false,
            'import_constants' => false,
            'import_functions' => false,
        ],
        'no_unused_imports' => true,
        'ordered_imports' => true,
    ])
    ->setFinder(
        (new Finder())
            ->in([
                __DIR__ . '/Handler',
                __DIR__ . '/stubs',
                __DIR__ . '/tests',
            ])
            ->name('*.php')
            ->exclude(['vendor', 'wordpress', 'psalm'])
            ->append([
                __DIR__ . '/Plugin.php',
                __DIR__ . '/test.php',
                __FILE__,
            ]),
    )
    ->setParallelConfig(ParallelConfigFactory::detect());
