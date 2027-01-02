<?php // loads a_calls.php

function minimum_version_class_check(object $context): void
{
    if (class_exists(\WP_Block_Patterns_Registry :: class) || $context instanceof \WP_HTML_Processor) {
        require_once __DIR__ . '/a_calls.php';
    }
}
