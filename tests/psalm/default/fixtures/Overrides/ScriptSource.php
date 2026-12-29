<?php // wp_register_script() takes the result of plugins_url()

namespace Overrides\ScriptSource;

wp_register_script( 'shop', plugins_url( 'shop.js', __FILE__ ) );
