<?php

namespace PsalmWordPress;

// The autoloader may find the class in another installation, e.g. the one of a global Psalm.
require_once __DIR__ . '/../src/Plugin.php';

// The name of the plugin class before 4.0. Existing psalm.xml files still have it.
class_alias(\Psalm\WordPressPlugin\Plugin::class, Plugin::class, false);

// Lets Composer find the name for an optimized class map, which lists only declared classes.
if (false) {
    final class Plugin {}
}
