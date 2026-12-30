<?php

namespace Psalm\WordPressPlugin\Hooks;

/**
 * @internal
 */
enum HookKind
{
    case Action;
    case Filter;
}
