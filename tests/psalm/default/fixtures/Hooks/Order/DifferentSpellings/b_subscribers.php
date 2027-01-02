<?php // The subscribers between the hooks of a_first.php and c_last.php

namespace Hooks\Order\DifferentSpellings;

use function Psalm\Testing\assertType;

add_filter( 'spellings_label_first_sale', fn( string $label ): string => $label );
add_filter( 'spellings_label_first_list', fn( array $prices ): array => $prices );
add_filter( 'spellings_prices_first_sale', fn( string $label ): string => $label );
add_filter( 'spellings_prices_first_list', fn( array $prices ): array => $prices );
add_filter( 'spellings_title_sale', fn( array $title ): array => $title ); // error: InvalidArgument "expects callable[impure](string):string"

function listen( string $name ): void {
	add_filter( "spellings_label_first_{$name}", fn( array $prices ): array => $prices );
	add_filter( "spellings_prices_first_{$name}", fn( string $label ): string => $label );
	add_filter( "spellings_title_{$name}", fn( array $title ): array => $title ); // error: InvalidArgument "expects callable[impure](string):string"

	// the second param is the same in all of them
	add_filter( "spellings_label_first_{$name}", function ( $value, $id ): mixed {
		assertType( 'mixed', $value );
		assertType( 'int', $id );
		return $value;
	}, 10, 2 );
	add_filter( "spellings_prices_first_{$name}", function ( $value, $id ): mixed {
		assertType( 'mixed', $value );
		assertType( 'int', $id );
		return $value;
	}, 10, 2 );
}
