<?php // An imported function counts by its real name

namespace Hooks\Names\ImportedFunctions\Acme {
	function do_action( string $name ): void {
		echo $name;
	}
}

namespace Hooks\Names\ImportedFunctions {
	use function Hooks\Names\ImportedFunctions\Acme\do_action;
	use function do_action as fire;

	add_action( 'imported_alias', function ( int $id ): void {} );
	add_action( 'imported_global', function ( int $id ): void {} );
	add_action( 'imported_acme', function (): void {} ); // error: HookNotFound "Hook "imported_acme" not found"

	fire( 'imported_alias', 1 );
	\do_action( 'imported_global', 1 );
	do_action( 'imported_acme' );
}
