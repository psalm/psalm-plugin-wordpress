<?php // Any other mismatch with the signature of a WordPress method is reported

namespace ParameterNames\Signatures;

abstract class Without_Depth extends \Walker {
	#[\Override] public function end_el( &$output, $item ): void {} // error: MethodSignatureMismatch "has fewer parameters than parent method"
}

abstract class Without_Reference extends \Walker {
	#[\Override] public function end_el( $output, $item, $depth = 0, $args = [] ): void {} // error: MethodSignatureMismatch "is not passed by reference"
}
