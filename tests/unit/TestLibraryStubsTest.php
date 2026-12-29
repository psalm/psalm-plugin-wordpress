<?php

namespace PsalmWordPress\Tests;

use Psalm\Tests\Traits\ValidCodeAnalysisTestTrait;

class TestLibraryStubsTest extends BaseTestCase
{
    use ValidCodeAnalysisTestTrait;

    /**
     * @return iterable<string,array{string,assertions?:array<string,string>,error_levels?:string[]}>
     */
    public static function providerValidCodeParse(): iterable
    {
        return [
            'assertNotWPError removes WP_Error' => [
                <<<'EOD'
				<?php
				abstract class Import_Test extends WP_UnitTestCase {
					/** @param int|WP_Error $post_id */
					public function import( $post_id ): int {
						$this->assertNotWPError( $post_id );
						return $post_id;
					}
				}
				EOD,
            ],
            'assertWPError keeps only WP_Error' => [
                <<<'EOD'
				<?php
				abstract class Import_Test extends WP_UnitTestCase {
					/** @param int|WP_Error $post_id */
					public function import( $post_id ): WP_Error {
						$this->assertWPError( $post_id );
						return $post_id;
					}
				}
				EOD,
            ],
        ];
    }
}
