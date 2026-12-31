<?php // the other half of the circle

namespace Globals\CircularRequire;

class Loader {
	public function load( string $name ): void {
		require __DIR__ . '/a.php';
	}
}
