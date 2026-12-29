<?php

namespace PsalmWordPress\Tests;

use Psalm\Tests\Traits\InvalidCodeAnalysisTestTrait;
use Psalm\Tests\Traits\ValidCodeAnalysisTestTrait;

class ConstantsTest extends BaseTestCase
{
    use InvalidCodeAnalysisTestTrait;
    use ValidCodeAnalysisTestTrait;

    /**
     * @return iterable<string,array{string,assertions?:array<string,string>,error_levels?:string[]}>
     */
    public static function providerValidCodeParse(): iterable
    {
        return [
            'site configured constants in conditions' => [
                <<<'EOD'
				<?php
				if ( WP_DEBUG ) {
					echo 'debug';
				} else {
					echo 'no debug';
				}

				if ( SCRIPT_DEBUG ) {
					echo '.js';
				} else {
					echo '.min.js';
				}

				if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) {
					echo 'ajax';
				}

				$debug = WP_DEBUG;
				$script_debug = SCRIPT_DEBUG;
				$doing_ajax = DOING_AJAX;
				EOD,
                'assertions' => [
                    '$debug===' => 'bool',
                    '$script_debug===' => 'bool',
                    '$doing_ajax===' => 'bool',
                ],
            ],
            'constant types' => [
                <<<'EOD'
				<?php
				$array_a = ARRAY_A;
				$hour = HOUR_IN_SECONDS;
				$ep_all = EP_ALL;
				$petabyte = PB_IN_BYTES;
				$yottabyte = YB_IN_BYTES;
				$debug_log = WP_DEBUG_LOG;
				$debug_display = WP_DEBUG_DISPLAY;
				$abspath = ABSPATH;
				EOD,
                'assertions' => [
                    '$array_a===' => "'ARRAY_A'",
                    '$hour===' => '3600',
                    '$ep_all===' => '8191',
                    '$petabyte===' => '1125899906842624',
                    '$yottabyte===' => 'float(1.2089258196146292E+24)',
                    '$debug_log===' => 'bool|string',
                    '$debug_display===' => 'bool|null',
                    '$abspath===' => 'string',
                ],
            ],
            'get_post with ARRAY_A' => [
                <<<'EOD'
				<?php
				$post = get_post( 1, ARRAY_A );
				EOD,
                'assertions' => [
                    '$post===' => 'non-empty-array<string, mixed>|null',
                ],
            ],
        ];
    }

    /**
     * @return iterable<string,array{string,error_message:string,error_levels?:string[]}>
     */
    public static function providerInvalidCodeParse(): iterable
    {
        return [
            'get_post with OBJECT_K' => [
                <<<'EOD'
				<?php
				$post = get_post( 1, OBJECT_K );
				EOD,
                'error_message' => 'InvalidArgument',
            ],
        ];
    }
}
