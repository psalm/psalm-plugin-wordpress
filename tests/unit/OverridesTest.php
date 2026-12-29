<?php

namespace PsalmWordPress\Tests;

use Psalm\Tests\Traits\ValidCodeAnalysisTestTrait;

class OverridesTest extends BaseTestCase
{
    use ValidCodeAnalysisTestTrait;

    /**
     * @return iterable<string,array{string}>
     */
    public static function providerValidCodeParse(): iterable
    {
        return [
            'WP_CLI::add_command with an object and an array synopsis' => [
                <<<'EOD'
				<?php
				final class Foo_Command {}

				WP_CLI::add_command( 'foo', new Foo_Command(), [
					'synopsis' => [ [ 'type' => 'positional', 'name' => 'id' ] ],
				] );
				EOD,
            ],
            'home_url with a scheme of its own' => [
                <<<'EOD'
				<?php
				$url = home_url( '', 'login' );
				EOD,
            ],
        ];
    }
}
