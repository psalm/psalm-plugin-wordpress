<?php // WP_Tests_Exception has a parent class with any PHPUnit

namespace TestLibrary\ExpectException;

abstract class Import_Test extends \WP_UnitTestCase {
	public function test_exception(): void {
		$this->expectException( \WP_Tests_Exception::class );
	}
}
