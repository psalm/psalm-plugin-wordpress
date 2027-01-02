<?php // Filters with the names of the actions in c_publisher.php

namespace Hooks\Order\UnreadNames;

apply_filters( 'unread_names_pattern_paid', 'a' );
apply_filters( 'unread_names_outer_paid', 'a' );
apply_filters( 'unread_names_loop', 'a' );
apply_filters( 'unread_names_property', 'a' );
apply_filters( 'unread_names_method', 'a' );
apply_filters( 'unread_names_branch', 'a' );
apply_filters( 'unread_names_constant', 'a' );
apply_filters( 'unread_names_order_formatted', 'a' );
apply_filters( 'unread_names_literal', 'a' );

final class Names {
	public const SAVED = 'unread_names_constant';
}
