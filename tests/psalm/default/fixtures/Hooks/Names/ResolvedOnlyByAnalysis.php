<?php // One invocation of a hook does not set the types of the others

namespace Hooks\Names\ResolvedOnlyByAnalysis;

// a hook name only the analysis resolves
$hook = 'only_analysis_save';
/** @param int|string $id */
do_action( $hook, 'one' );
do_action( $hook, 2 );
do_action( $hook, 2, 3 );
add_action( $hook, function ( int $id ): void {} );

// more arguments than the invocations the collector reads
do_action( 'only_analysis_known', 1 );
do_action( 'only_analysis_none' );
$hook = 'only_analysis_known';
do_action( $hook, 1, 2 );
$hook = 'only_analysis_none';
do_action( $hook, 1 );
