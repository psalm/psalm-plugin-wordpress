<?php // the stubs do not have to know the version

namespace MinimumVersion\UnknownVersion;

if (version_compare(get_bloginfo('version'), '7.9', '>=')) {
    get_block_bindings_source('shop/price');
}
