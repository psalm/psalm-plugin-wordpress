<?php

namespace Psalm\WordPressPlugin\Handler;

use Psalm\Plugin\EventHandler\AfterCodebasePopulatedInterface;
use Psalm\Plugin\EventHandler\Event\AfterCodebasePopulatedEvent;
use Psalm\Type\TaintKind;

/** @internal */
final class TaintSinkHandler implements AfterCodebasePopulatedInterface
{
    private const FUNCTIONS = [
        'wp_remote_request' => [ TaintKind::INPUT_SSRF ],
        'wp_remote_get' => [ TaintKind::INPUT_SSRF ],
        'wp_remote_post' => [ TaintKind::INPUT_SSRF ],
        'wp_remote_head' => [ TaintKind::INPUT_SSRF ],
        'wp_redirect' => [ TaintKind::INPUT_REDIRECT ],
        'maybe_unserialize' => [ TaintKind::INPUT_UNSERIALIZE ],
        'load_template' => [ TaintKind::INPUT_INCLUDE ],
        'wp_delete_file' => [ TaintKind::INPUT_FILE ],
        'wp_mkdir_p' => [ TaintKind::INPUT_FILE ],
        'unzip_file' => [ TaintKind::INPUT_FILE, TaintKind::INPUT_FILE ],
        'copy_dir' => [ TaintKind::INPUT_FILE, TaintKind::INPUT_FILE ],
        'move_dir' => [ TaintKind::INPUT_FILE, TaintKind::INPUT_FILE ],
        'insert_with_markers' => [ TaintKind::INPUT_FILE ],
        'wp_json_file_decode' => [ TaintKind::INPUT_FILE ],
        'get_file_data' => [ TaintKind::INPUT_FILE ],
        'get_plugin_data' => [ TaintKind::INPUT_FILE ],
        'wp_get_image_editor' => [ TaintKind::INPUT_FILE ],
        'list_files' => [ TaintKind::INPUT_FILE ],
    ];

    private const METHODS = [
        'wp_http' => [
            'request' => [ TaintKind::INPUT_SSRF ],
            'get' => [ TaintKind::INPUT_SSRF ],
            'post' => [ TaintKind::INPUT_SSRF ],
            'head' => [ TaintKind::INPUT_SSRF ],
        ],
        'wp_filesystem_base' => self::FILESYSTEM,
        'wp_filesystem_direct' => self::FILESYSTEM,
    ];

    private const FILESYSTEM = [
        'get_contents' => [ TaintKind::INPUT_FILE ],
        'get_contents_array' => [ TaintKind::INPUT_FILE ],
        'put_contents' => [ TaintKind::INPUT_FILE ],
        'copy' => [ TaintKind::INPUT_FILE, TaintKind::INPUT_FILE ],
        'move' => [ TaintKind::INPUT_FILE, TaintKind::INPUT_FILE ],
        'delete' => [ TaintKind::INPUT_FILE ],
        'rmdir' => [ TaintKind::INPUT_FILE ],
        'mkdir' => [ TaintKind::INPUT_FILE ],
        'touch' => [ TaintKind::INPUT_FILE ],
        'chmod' => [ TaintKind::INPUT_FILE ],
        'dirlist' => [ TaintKind::INPUT_FILE ],
    ];

    #[\Override]
    public static function afterCodebasePopulated(AfterCodebasePopulatedEvent $event): void
    {
        $codebase = $event->getCodebase();

        $functions = $codebase->functions->getAllStubbedFunctions();
        foreach (self::FUNCTIONS as $name => $sinks) {
            if (isset($functions[$name])) {
                self::mark($functions[$name]->params, $sinks);
            }
        }

        foreach (self::METHODS as $class => $methods) {
            if ($codebase->classlike_storage_provider->has($class)) {
                $storage = $codebase->classlike_storage_provider->get($class);
                foreach ($methods as $name => $sinks) {
                    if (isset($storage->methods[$name])) {
                        self::mark($storage->methods[$name]->params, $sinks);
                    }
                }
            }
        }
    }

    private static function mark(array $params, array $sinks): void
    {
        foreach ($sinks as $i => $taints) {
            if (isset($params[$i])) {
                $params[$i]->sinks |= $taints;
            }
        }
    }
}
