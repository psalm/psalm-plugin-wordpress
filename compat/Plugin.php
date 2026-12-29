<?php

namespace PsalmWordPress;

// The name of the plugin class before 4.0. Existing psalm.xml files still have it.
class_alias(\Psalm\WordPressPlugin\Plugin::class, Plugin::class);

// Lets Composer find the name for an optimized class map, which lists only declared classes.
if (false) {
    final class Plugin {}
}
