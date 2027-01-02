<?php // A check of a value from a hook is redundant only by a docblock, a level that projects can relax

namespace Hooks\Arguments\DefensiveChecks;

/** @param array<string, string> $mimes */
function core_filter( array $mimes ): array {
	$mimes = apply_filters( 'upload_mimes', $mimes );

	// error: RedundantConditionGivenDocblockType, DocblockTypeContradiction
	return is_array( $mimes ) ? $mimes : array();
}

/** @param array{to: string, subject: string, message: string, headers: string, attachments: string, embeds: string} $mail */
function item_of_a_documented_array( array $mail ): string {
	$mail = apply_filters( 'wp_mail', $mail );

	// error: RedundantConditionGivenDocblockType, DocblockTypeContradiction
	return is_string( $mail['subject'] ) ? $mail['subject'] : '';
}

function project_filter( array $sizes ): array {
	/** @param array $sizes */
	$sizes = apply_filters( 'defensive_checks_sizes', $sizes );

	// error: RedundantConditionGivenDocblockType, DocblockTypeContradiction
	return is_array( $sizes ) ? $sizes : array();
}

/** @param int $id */
do_action( 'defensive_checks_saved', 1 );

add_action( 'defensive_checks_saved', function ( $id ): void {
	if ( ! is_int( $id ) ) { // error: DocblockTypeContradiction
		return;
	}
} );

// a native type is no docblock type
add_action( 'defensive_checks_saved', function ( int $id ): void {
	if ( ! is_int( $id ) ) { // error: TypeDoesNotContainType
		return;
	}
} );
