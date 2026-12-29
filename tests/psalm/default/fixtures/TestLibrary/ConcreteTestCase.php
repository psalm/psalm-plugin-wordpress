<?php // A test class does not have to set $factory in its constructor

namespace TestLibrary\ConcreteTestCase;

final class Import_Test extends \WP_UnitTestCase {
	public function test_id(): void {
		$this->assertGreaterThan( 0, self::factory()->post->create() );
	}

	public function test_old_factory(): void {
		$this->factory->post->create(); // error: DeprecatedProperty "$factory"
	}
}
