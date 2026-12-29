<?php

namespace PsalmWordPress;

use Psalm\Config;
use Psalm\Plugin\PluginEntryPointInterface;
use Psalm\Plugin\RegistrationInterface;
use PsalmWordPress\Handler\CoreIncludeHandler;
use PsalmWordPress\Handler\HookCallHandler;
use PsalmWordPress\Handler\HookCollector;
use PsalmWordPress\Handler\ListPluckHandler;
use PsalmWordPress\Handler\ParseArgsHandler;
use PsalmWordPress\Handler\ParseUrlHandler;
use PsalmWordPress\Handler\ShortcodeTaintHandler;
use PsalmWordPress\Handler\StubDocblockHandler;
use PsalmWordPress\Handler\WpdbHandler;
use PsalmWordPress\Handler\WpQueryHandler;
use PsalmWordPress\Hooks\HookFile;
use PsalmWordPress\Hooks\HookRegistry;

/** @api */
final class Plugin implements PluginEntryPointInterface
{
    private const HANDLERS = [
        HookCallHandler::class,
        HookCollector::class,
        ParseUrlHandler::class,
    ];

    /** They complete the default stubs, and could contradict the ones of the user. */
    private const DEFAULT_STUBS_HANDLERS = [
        CoreIncludeHandler::class,
        ListPluckHandler::class,
        ParseArgsHandler::class,
        ShortcodeTaintHandler::class,
        StubDocblockHandler::class,
        WpdbHandler::class,
        WpQueryHandler::class,
    ];

    #[\Override]
    public function __invoke(RegistrationInterface $registration, ?\SimpleXMLElement $config = null): void
    {
        $options = PluginConfig::fromXml($config);

        if ($options->useDefaultStubs) {
            $vendor_stubs = Stubs::getVendorFiles();
            foreach ([ ...$vendor_stubs, ...Stubs::getOwnFiles() ] as $file) {
                $registration->addStubFile($file);
            }

            StubDocblockHandler::$stubFiles = array_fill_keys($vendor_stubs, true);
            Config::getInstance()->globals += Stubs::GLOBALS;
        }

        HookRegistry::reset();
        HookCallHandler::$requireAllParams = $options->requireAllParams;
        if ($options->useDefaultHooks) {
            $directory = PackageDirectory::get('wp-hooks/wordpress-core') . '/hooks';
            HookFile::load($directory . '/actions.json');
            HookFile::load($directory . '/filters.json');
        }

        foreach ($options->hookFiles as $file) {
            HookFile::load($file);
        }

        foreach ([ ...self::HANDLERS, ...($options->useDefaultStubs ? self::DEFAULT_STUBS_HANDLERS : []) ] as $handler) {
            class_exists($handler); // registration does not autoload
            $registration->registerHooksFromClass($handler);
        }
    }
}
