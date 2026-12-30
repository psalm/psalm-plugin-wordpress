<?php // A class that a docblock names but does not exist says nothing about the callback

namespace Hooks\Arguments\UnknownClasses;

/**
 * @param int      $id   The id.
 * @param \WP_User $user The user.
 */
do_action( 'unknown_classes_login', 1, new \WP_User() );

final class Login {
	// the class is UnknownClasses\WP_User without a "use"
	/** @param WP_User $user */ // error: UndefinedDocblockClass "Docblock-defined class, interface or enum named Hooks\Arguments\UnknownClasses\WP_User does not exist"
	public function documented( int $id, $user ): void {}

	public function native( int $id, WP_User $user ): void {} // error: UndefinedClass "Class, interface or enum named Hooks\Arguments\UnknownClasses\WP_User does not exist"

	/** @param WP_User $user */ // error: UndefinedDocblockClass "Docblock-defined class, interface or enum named Hooks\Arguments\UnknownClasses\WP_User does not exist"
	public function wrong_id( string $id, $user ): void {}

	/** @return WP_User */ // error: UndefinedDocblockClass "Docblock-defined class, interface or enum named Hooks\Arguments\UnknownClasses\WP_User does not exist"
	public function returned( \WP_User $user ) {
		return $this->returned( $user );
	}

	/** @param list<Missing> $users */ // error: UndefinedDocblockClass "Docblock-defined class, interface or enum named Hooks\Arguments\UnknownClasses\Missing does not exist"
	public function all( array $users ): void {}

	/** @return static */
	public function itself( \WP_User $user ) {
		return $this;
	}

	/** @return Missing */ // error: UndefinedDocblockClass "Docblock-defined class, interface or enum named Hooks\Arguments\UnknownClasses\Missing does not exist"
	public function nothing() {
		return $this->nothing();
	}
}

final class StaticLogin {
	public static function hooks(): void {
		add_action( 'unknown_classes_login', [ __CLASS__, 'documented' ], 10, 2 );
		add_action( 'unknown_classes_login', [ __CLASS__, 'wrong_id' ], 10, 2 ); // error: InvalidScalarArgument "Argument 2 of add_action expects callable[impure](int, mixed), but callable[impure](string, Hooks\Arguments\UnknownClasses\WP_User):void provided"
	}

	/** @param WP_User $user */ // error: UndefinedDocblockClass "Docblock-defined class, interface or enum named Hooks\Arguments\UnknownClasses\WP_User does not exist"
	public static function documented( int $id, $user ): void {}

	/** @param WP_User $user */ // error: UndefinedDocblockClass "Docblock-defined class, interface or enum named Hooks\Arguments\UnknownClasses\WP_User does not exist"
	public static function wrong_id( string $id, $user ): void {}
}

// in a trait, "__CLASS__" is the class that uses it and that overrides the method
trait SavesUser {
	public static function hooks(): void {
		add_action( 'unknown_classes_login', [ __CLASS__, 'save' ], 10, 2 );
	}

	public static function save( int $id, \WP_User $user ): void {}
}

final class UserSaver {
	use SavesUser;

	/** @param WP_User $user */ // error: UndefinedDocblockClass "Docblock-defined class, interface or enum named Hooks\Arguments\UnknownClasses\WP_User does not exist"
	public static function save( int $id, $user ): void {}
}

// a broken "@return" does not let a filter with a string go without its value
/** @param string $label The label. */
$label = apply_filters( 'unknown_classes_label', 'a' );
add_filter( 'unknown_classes_label', [ new Login(), 'nothing' ], 10, 0 ); // error: InvalidArgument "Argument 4 of add_filter expects int<1, max>, but 0 provided"

// the native type is fine, the docblock of the callback is not
/** @param array<array-key, mixed> $users */
do_action( 'unknown_classes_users', [] );
add_action( 'unknown_classes_users', [ new Login(), 'all' ] );

/** @param array{label: string, item?: Missing} $row */
do_action( 'unknown_classes_row', [ 'label' => 'a' ] );

// a closure param without a native type keeps the type of the hook
add_action( 'unknown_classes_row', function ( $row ): void {
	echo esc_html( $row['label'] );
} );

add_action( 'unknown_classes_login', [ new Login(), 'documented' ], 10, 2 );
add_action( 'unknown_classes_login', [ new Login(), 'native' ], 10, 2 ); // error: InvalidArgument "Argument 2 of add_action expects callable[impure](int, WP_User), but callable[impure](int, Hooks\Arguments\UnknownClasses\WP_User):void provided"
add_action( 'unknown_classes_login', [ new Login(), 'wrong_id' ], 10, 2 ); // error: InvalidScalarArgument "Argument 2 of add_action expects callable[impure](int, mixed), but callable[impure](string, Hooks\Arguments\UnknownClasses\WP_User):void provided"

/** @param \WP_User $user The user. */
$user = apply_filters( 'unknown_classes_documented_user', new \WP_User() );

add_filter( 'unknown_classes_documented_user', [ new Login(), 'returned' ] );
add_filter( 'unknown_classes_documented_user', [ new Login(), 'itself' ] ); // error: InvalidArgument "Argument 2 of add_filter expects callable[impure](WP_User):WP_User, but callable[impure](WP_User):Hooks\Arguments\UnknownClasses\Login provided"

// the docblock of the hook has the same mistake
/** @param WP_User $user */
do_action( 'unknown_classes_logout', new \WP_User() ); // error: InvalidArgument "Argument 2 of do_action expects Hooks\Arguments\UnknownClasses\WP_User, but WP_User provided"

add_action( 'unknown_classes_logout', fn( \WP_User $user ) => null );
