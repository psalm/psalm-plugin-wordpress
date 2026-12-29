<?php // The WP_Error assertions of WP_UnitTestCase narrow the type

namespace TestLibrary\AssertWPError;

abstract class Import_Test extends \WP_UnitTestCase {
	// assertNotWPError removes WP_Error
	/** @param int|\WP_Error $post_id */
	public function import( $post_id ): int {
		$this->assertNotWPError( $post_id );
		return $post_id;
	}

	// assertWPError keeps only WP_Error
	/** @param int|\WP_Error $post_id */
	public function fail_import( $post_id ): \WP_Error {
		$this->assertWPError( $post_id );
		return $post_id;
	}
}
