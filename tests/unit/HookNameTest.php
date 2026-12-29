<?php

namespace PsalmWordPress\Tests;

use Psalm\Tests\Traits\InvalidCodeAnalysisTestTrait;
use Psalm\Tests\Traits\ValidCodeAnalysisTestTrait;

class HookNameTest extends BaseTestCase
{
    use InvalidCodeAnalysisTestTrait;
    use ValidCodeAnalysisTestTrait;

    /**
     * @return iterable<string,array{code:string,assertions?:array<string,string>,ignored_issues?:list<string>,php_version?:string}>
     */
    public static function providerValidCodeParse(): iterable
    {
        return [
            'subscription before the invocation of a name only Psalm resolves' => [
                'code' => <<<'EOD'
				<?php
				namespace Shop;

				add_action( 'x_' . __NAMESPACE__, function (): void {}, 10, 0 );
				do_action( 'x_' . __NAMESPACE__ );
				EOD,
            ],
            'hook name with a magic constant' => [
                'code' => <<<'EOD'
				<?php
				class Two_Factor {
					public function register(): void {
						add_action( 'two_factor_user_options_' . __CLASS__, array( $this, 'user_options' ) );
						do_action( 'two_factor_user_options_' . __CLASS__ );
					}

					public function user_options(): void {}
				}
				EOD,
            ],
            'hook names that cannot be resolved' => [
                'code' => <<<'EOD'
				<?php
				function f( bool $flag, string $name, array $hooks, object $o ): void {
					do_action( match ( $flag ) { true => 'a', false => 'b' } );
					do_action( $flag ? 'a' : 'b' );
					do_action( 'prefix_' . ( $flag ? 'a' : 'b' ) );
					do_action( $$name );
					do_action( "prefix_{$$name}" );
					do_action( $hooks[ $flag ? 0 : 1 ] );
					do_action( $hooks[''] );
					do_action( ( clone $o )->name );
					apply_filters( $flag ? 'a' : 'b', 1 );
				}
				EOD,
                'ignored_issues' => [ 'MixedArgument', 'ArgumentTypeCoercion' ],
                'php_version' => '8.0',
            ],
            'hook name appending to an array' => [
                'code' => <<<'EOD'
				<?php
				function f( array $hooks ): void {
					do_action( $hooks[] );
				}
				EOD,
                'ignored_issues' => [ 'MixedArgument', 'ArgumentTypeCoercion' ],
            ],
            'calls without arguments' => [
                'code' => <<<'EOD'
				<?php
				apply_filters();
				do_action();
				add_action();
				add_filter();
				_deprecated_hook();
				wp_schedule_event();
				wp_schedule_single_event( 1 );
				EOD,
                'ignored_issues' => [ 'TooFewArguments' ],
            ],
            'first-class callables' => [
                'code' => <<<'EOD'
				<?php
				$a = apply_filters(...);
				$b = do_action(...);
				$c = add_action(...);
				$d = add_filter(...);
				$e = did_action(...);
				$f = _deprecated_hook(...);
				$g = wp_schedule_event(...);
				$h = wp_schedule_single_event(...);
				EOD,
                'ignored_issues' => [],
                'php_version' => '8.1',
            ],
            'documented hook after a name that cannot be resolved' => [
                'code' => <<<'EOD'
				<?php
				function f( bool $flag ): void {
					apply_filters( $flag ? 'a' : 'b', 1 );
				}

				/**
				 * @param int $count The count.
				 */
				$result = apply_filters( 'test_after_unknown', 1 );

				add_filter( 'test_after_unknown', function ( int $count ) {
					return $count;
				} );
				EOD,
            ],
            'add_filter to a filter applied without a value' => [
                'code' => <<<'EOD'
				<?php
				apply_filters( 'test_no_value' );

				add_filter( 'test_no_value', function ( string $value ) {
					return $value;
				} );
				EOD,
                'ignored_issues' => [ 'TooFewArguments' ],
            ],
        ];
    }

    /**
     * @return iterable<string,array{code:string,error_message:string,error_levels?:list<string>}>
     */
    public static function providerInvalidCodeParse(): iterable
    {
        return [
            'unknown hook after a name that cannot be resolved' => [
                'code' => <<<'EOD'
				<?php
				function f( bool $flag ): void {
					do_action( $flag ? 'a' : 'b' );
				}

				do_action( 'test_known_action' );

				add_action( 'test_known_acton', function () {} );
				EOD,
                'error_message' => 'HookNotFound',
            ],
        ];
    }
}
