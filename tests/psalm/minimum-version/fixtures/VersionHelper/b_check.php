<?php // the check

namespace MinimumVersion\VersionHelper;

const MINIMUM_WP_VERSION = '5.7';

function is_supported(): bool
{
    return is_wp_version_compatible(MINIMUM_WP_VERSION);
}
