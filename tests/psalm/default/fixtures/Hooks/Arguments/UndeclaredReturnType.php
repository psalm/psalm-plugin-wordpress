<?php // An action callback may return anything, a filter callback has to return the type of the hook

/**
 * @param string $old The old version.
 * @param string $new The new version.
 */
do_action( 'undeclared_return_action', '1', '2' );

/** @param string $value The value. */
$result = apply_filters( 'undeclared_return_filter', 'a' );

final class UndeclaredReturn {
	public function hooks(): void {
		add_action( 'undeclared_return_action', [ $this, 'undeclared' ], 10, 2 );
		add_action( 'undeclared_return_action', [ $this, 'declared' ], 10, 2 );
		add_action( 'undeclared_return_action', [ $this, 'wrong_param' ], 10, 2 ); // error: InvalidScalarArgument "expects callable[impure](string, string), but callable[impure](string, int):void provided"
		add_action( 'undeclared_return_action', [ $this, 'undeclared' ] ); // error: InvalidArgument "expects callable[impure](string), but callable[impure](string, string) provided"

		add_filter( 'undeclared_return_filter', [ $this, 'undeclared_filter' ], 10, 1 ); // error: MixedArgumentTypeCoercion "expects callable[impure](string):string, but parent type callable[impure](string) provided"
		add_filter( 'undeclared_return_filter', [ $this, 'wrong_filter' ], 10, 1 ); // error: InvalidScalarArgument "expects callable[impure](string):string, but callable[impure](string):int provided"
	}

	public function undeclared( string $old, string $new ) { // error: MissingReturnType "does not have a return type"
		echo $old, $new;
	}

	public function declared( string $old, string $new ): int {
		return strlen( $old . $new );
	}

	public function wrong_param( string $old, int $new ): void {
		echo $old, $new;
	}

	public function undeclared_filter( string $value ) { // error: MissingReturnType "does not have a return type"
		return $value;
	}

	public function wrong_filter( string $value ): int {
		return strlen( $value );
	}
}
