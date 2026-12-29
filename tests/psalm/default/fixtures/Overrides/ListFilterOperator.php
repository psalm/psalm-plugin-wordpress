<?php // The operator of wp_list_filter() is case-insensitive

namespace Overrides\ListFilterOperator;

wp_list_filter( [ [ 'kind' => 'book' ] ], [ 'kind' => 'book' ], 'Or' );
