<?php

namespace Psalm\WordPressPlugin\Issue;

use Psalm\Issue\PluginIssue;

final class HookNameCollision extends PluginIssue
{
    public const DOCUMENTATION_URL = 'https://psalm.github.io/psalm-plugin-wordpress/issues/HookNameCollision/';
    public const ERROR_LEVEL = 1;
}
