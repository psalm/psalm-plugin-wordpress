<?php

namespace PsalmWordPress\Tests;

use Psalm\Tests\Traits\InvalidCodeAnalysisTestTrait;
use Psalm\Tests\Traits\ValidCodeAnalysisTestTrait;

class ParseArgsTest extends BaseTestCase
{
    use InvalidCodeAnalysisTestTrait;
    use ValidCodeAnalysisTestTrait;

    /**
     * @return iterable<string,array{string,assertions?:array<string,string>}>
     */
    public static function providerValidCodeParse(): iterable
    {
        return [
            'passed value wins over a default' => [
                <<<'EOD'
				<?php
				$result = wp_parse_args( [ 'foo' => 'passed' ], [ 'foo' => 'default', 'bar' => 1 ] );
				EOD,
                'assertions' => [ '$result===' => "array{bar: 1, foo: 'passed'}" ],
            ],
            'optional key is a union with the default' => [
                <<<'EOD'
				<?php
				/** @return array{foo?: int} */
				function options(): array { return []; }

				$result = wp_parse_args( options(), [ 'foo' => 'default' ] );
				EOD,
                'assertions' => [ '$result===' => "array{foo: 'default'|int}" ],
            ],
            'string args' => [
                <<<'EOD'
				<?php
				$result = wp_parse_args( 'foo=passed', [ 'foo' => 'default' ] );
				EOD,
                'assertions' => [ '$result' => 'array<array-key, mixed>' ],
            ],
            'object args' => [
                <<<'EOD'
				<?php
				$result = wp_parse_args( new stdClass(), [ 'foo' => 'default' ] );
				EOD,
                'assertions' => [ '$result' => 'array<array-key, mixed>' ],
            ],
            'string args without defaults' => [
                <<<'EOD'
				<?php
				$result = wp_parse_args( 'foo=passed' );
				EOD,
                'assertions' => [ '$result' => 'array<array-key, mixed>' ],
            ],
            'no defaults' => [
                <<<'EOD'
				<?php
				$result = wp_parse_args( [ 5 => 'a' ] );
				EOD,
                'assertions' => [ '$result===' => "array{5: 'a'}" ],
            ],
            'empty defaults keep numeric keys' => [
                <<<'EOD'
				<?php
				$result = wp_parse_args( [ 5 => 'a' ], [] );
				EOD,
                'assertions' => [ '$result===' => "array{5: 'a'}" ],
            ],
            'possibly empty defaults may keep numeric keys' => [
                <<<'EOD'
				<?php
				/** @return array{0?: int} */
				function defaults(): array { return []; }

				$result = wp_parse_args( [ 5 => 'a' ], defaults() );
				EOD,
                'assertions' => [ '$result===' => 'array<array-key, mixed>' ],
            ],
            'general array args' => [
                <<<'EOD'
				<?php
				/** @return array<string, int> */
				function options(): array { return []; }

				$result = wp_parse_args( options(), [ 'foo' => 'default' ] );
				EOD,
                'assertions' => [ '$result===' => "array{foo: 'default'|int, ...<string, int>}" ],
            ],
            'union of shapes' => [
                <<<'EOD'
				<?php
				/** @return array{a: int}|array{b: int} */
				function options(): array { return [ 'a' => 1 ]; }

				$result = wp_parse_args( options(), [ 'a' => 'x', 'b' => 'y' ] );
				EOD,
                'assertions' => [ '$result===' => "array{a: 'x', b: int}|array{a: int, b: 'y'}" ],
            ],
            'named arguments in reverse order' => [
                <<<'EOD'
				<?php
				$result = wp_parse_args( defaults: [ 'foo' => 'default' ], args: [ 'foo' => 'passed' ] );
				EOD,
                'assertions' => [ '$result===' => "array{foo: 'passed'}" ],
            ],
            'int keyed rest of the defaults leaves a string key alone' => [
                <<<'EOD'
				<?php
				/** @return array{foo?: string} */
				function options(): array { return []; }
				/** @return array<int, int> */
				function defaults(): array { return []; }

				$result = wp_parse_args( options(), defaults() );
				EOD,
                'assertions' => [ '$result===' => 'array{foo?: string, ...<array-key, int>}' ],
            ],
            'literal keys of the args cannot overwrite another default' => [
                <<<'EOD'
				<?php
				/** @return array<'bar'|'baz', int> */
				function options(): array { return []; }

				$result = wp_parse_args( options(), [ 'foo' => 'x' ] );
				EOD,
                'assertions' => [ '$result===' => "array{foo: 'x', ...<'bar'|'baz', int>}" ],
            ],
            'non-empty args give a non-empty array' => [
                <<<'EOD'
				<?php
				/** @return non-empty-array<string, int> */
				function options(): array { return [ 'a' => 1 ]; }
				/** @return array{foo?: int} */
				function defaults(): array { return []; }
				/** @param non-empty-array $value */
				function takes_non_empty( array $value ): void {}

				takes_non_empty( wp_parse_args( options(), defaults() ) );
				EOD,
            ],
            'template args' => [
                <<<'EOD'
				<?php
				/**
				 * @template T of array<string, int>
				 * @param T $args
				 */
				function parse( array $args ): void {
					takes_array( wp_parse_args( $args ) );
					takes_array( wp_parse_args( $args, [ 'foo' => 'default' ] ) );
				}

				function takes_array( array $value ): void {}
				EOD,
            ],
        ];
    }

    /**
     * @return iterable<string,array{string,error_message:string}>
     */
    public static function providerInvalidCodeParse(): iterable
    {
        return [
            'passed value of a wrong type' => [
                <<<'EOD'
				<?php
				function takes_string( string $value ): void {}

				$result = wp_parse_args( [ 'foo' => 1 ], [ 'foo' => 'default' ] );
				takes_string( $result['foo'] );
				EOD,
                'error_message' => 'InvalidScalarArgument',
            ],
        ];
    }
}
