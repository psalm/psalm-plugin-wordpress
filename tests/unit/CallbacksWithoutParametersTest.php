<?php

namespace PsalmWordPress\Tests;

use Psalm\Tests\Traits\InvalidCodeAnalysisTestTrait;
use Psalm\Tests\Traits\ValidCodeAnalysisTestTrait;

class CallbacksWithoutParametersTest extends BaseTestCase
{
    use InvalidCodeAnalysisTestTrait;
    use ValidCodeAnalysisTestTrait;

    /**
     * @return iterable<string,array{string,assertions?:array<string,string>,error_levels?:string[]}>
     */
    public static function providerValidCodeParse(): iterable
    {
        return [
            'hook without args, undeclared return types' => [
                <<<'EOD'
				<?php
				do_action( 'np_valid_init' );

				function np_valid_init() {}

				final class NpValidPlugin {
					public function init() {}

					public function hooks(): void {
						add_action( 'np_valid_init', 'np_valid_init' );
						add_action( 'np_valid_init', [ $this, 'init' ] );
						add_action( hook_name: 'np_valid_init', callback: [ $this, 'init' ] );
					}
				}
				EOD,
                'ignored_issues' => [ 'MissingReturnType' ],
            ],
            'hook with a param' => [
                <<<'EOD'
				<?php
				/** @param string $content The content. */
				$result = apply_filters( 'np_valid_content', 'a' );

				function np_valid_text(): string {
					return 'b';
				}

				function np_valid_upper( string $content ): string {
					return strtoupper( $content );
				}

				final class NpValidText {
					public static function text(): string {
						return 'b';
					}
				}

				add_filter( 'np_valid_content', 'np_valid_text' );
				add_filter( 'np_valid_content', 'NpValidText::text' );
				add_filter( 'np_valid_content', [ NpValidText::class, 'text' ] );
				add_filter( 'np_valid_content', '__return_empty_string' );
				add_filter( 'np_valid_content', 'np_valid_upper' );
				EOD,
            ],
            'unresolvable callback' => [
                <<<'EOD'
				<?php
				do_action( 'np_valid_unresolved_action' );

				/** @param string $content The content. */
				$result = apply_filters( 'np_valid_unresolved_filter', 'a' );

				final class NpValidInstance {
					public static function instance(): self {
						return new self();
					}

					public function init() {}

					public function text(): string {
						return 'b';
					}
				}

				add_action( 'np_valid_unresolved_action', [ NpValidInstance::instance(), 'init' ] );
				add_filter( 'np_valid_unresolved_filter', [ NpValidInstance::instance(), 'text' ] );
				EOD,
                'ignored_issues' => [ 'MissingReturnType' ],
            ],
            'unknown accepted_args' => [
                <<<'EOD'
				<?php
				/**
				 * @param string $content The content.
				 * @param int    $id      The id.
				 */
				$result = apply_filters( 'np_valid_count', 'a', 1 );
				do_action( 'np_valid_count_none' );

				function np_valid_count_zero(): string {
					return 'b';
				}

				function np_valid_count_two( string $content, int $id ): string {
					return $content . $id;
				}

				function np_valid_count_init(): void {}

				function np_valid_count_register( int $n ): void {
					add_filter( 'np_valid_count', 'np_valid_count_zero', 10, $n );
					add_filter( 'np_valid_count', 'np_valid_count_two', 10, $n );
					add_filter( 'np_valid_count', 'np_valid_count_zero', accepted_args: $n );
					add_filter( 'np_valid_count', 'np_valid_count_two', accepted_args: $n );
					add_action( 'np_valid_count_none', 'np_valid_count_init', 10, $n );
				}
				EOD,
            ],
        ];
    }

    /**
     * @return iterable<string,array{string,error_message:string,error_levels?:string[],php_version?:string}>
     */
    public static function providerInvalidCodeParse(): iterable
    {
        return [
            'requires a param on a hook without args' => [
                <<<'EOD'
				<?php
				do_action( 'np_invalid_one' );

				function np_invalid_one( string $a ): void {}

				add_action( 'np_invalid_one', 'np_invalid_one' );
				EOD,
                'error_message' => 'InvalidArgument',
            ],
            'requires more params than it gets' => [
                <<<'EOD'
				<?php
				/** @param string $content The content. */
				do_action( 'np_invalid_two', 'a' );

				final class NpInvalidTwo {
					public function two( $a, $b ): void {}

					public function hooks(): void {
						add_action( 'np_invalid_two', [ $this, 'two' ] );
					}
				}
				EOD,
                'error_message' => 'InvalidArgument',
                'error_levels' => [ 'MissingParamType' ],
            ],
            'wrong type of an optional param' => [
                <<<'EOD'
				<?php
				/** @param string $content The content. */
				do_action( 'np_invalid_optional', 'a' );

				function np_invalid_optional( int $a = 0 ): void {}

				add_action( 'np_invalid_optional', 'np_invalid_optional' );
				EOD,
                'error_message' => 'InvalidScalarArgument',
            ],
            'wrong filter return type without params' => [
                <<<'EOD'
				<?php
				/** @param string $content The content. */
				$result = apply_filters( 'np_invalid_return', 'a' );

				function np_invalid_return(): int {
					return 1;
				}

				add_filter( 'np_invalid_return', 'np_invalid_return' );
				EOD,
                'error_message' => 'InvalidScalarArgument',
            ],
            'private method' => [
                <<<'EOD'
				<?php
				do_action( 'np_invalid_private' );

				final class NpInvalidPrivate {
					private static function init(): void {}
				}

				add_action( 'np_invalid_private', [ NpInvalidPrivate::class, 'init' ] );
				EOD,
                'error_message' => 'InvalidArgument',
            ],
            'built-in function on a hook without args' => [
                <<<'EOD'
				<?php
				do_action( 'np_invalid_builtin' );

				add_action( 'np_invalid_builtin', 'flush' );
				EOD,
                'error_message' => 'HookInvalidArgs',
            ],
            'explicit accepted_args on a hook with a param' => [
                <<<'EOD'
				<?php
				/** @param string $content The content. */
				do_action( 'np_invalid_explicit', 'a' );

				function np_invalid_explicit(): void {}

				add_action( 'np_invalid_explicit', 'np_invalid_explicit', 10, 1 );
				EOD,
                'error_message' => 'PossiblyInvalidArgument',
            ],
            'accepted_args from a variable with a known value' => [
                <<<'EOD'
				<?php
				/** @param string $content The content. */
				do_action( 'np_invalid_variable', 'a' );

				function np_invalid_variable(): void {}

				$n = 1;
				add_action( 'np_invalid_variable', 'np_invalid_variable', 10, $n );
				EOD,
                'error_message' => 'PossiblyInvalidArgument',
            ],
            'wrong filter return type with an unknown accepted_args' => [
                <<<'EOD'
				<?php
				/** @param string $content The content. */
				$result = apply_filters( 'np_invalid_count_return', 'a' );

				function np_invalid_count_return(): int {
					return 1;
				}

				function np_invalid_count_register( int $n ): void {
					add_filter( 'np_invalid_count_return', 'np_invalid_count_return', accepted_args: $n );
				}
				EOD,
                'error_message' => 'InvalidScalarArgument',
            ],
            'explicit accepted_args on a hook without args' => [
                <<<'EOD'
				<?php
				do_action( 'np_invalid_explicit_none' );

				function np_invalid_explicit_none(): void {}

				add_action( 'np_invalid_explicit_none', 'np_invalid_explicit_none', 10, 1 );
				EOD,
                'error_message' => 'InvalidArgument',
            ],
        ];
    }
}
