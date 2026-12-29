<?php // A broken docblock of project code is reported, unlike one of the vendor stubs

namespace StubDocblocks\BrokenDocblockInProjectCode;

// broken docblock in project code
/** @return array{ */
function broken_docblock(): array { // error: InvalidDocblock "Unclosed bracket"
	return [];
}
