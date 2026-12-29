<?php // Every method of wpdb that runs a query is a SQL sink

namespace Wpdb\Sinks;

/** @var string $query */
$query = $_GET['q'];

$wpdb = new \wpdb( '', '', '', '' );

// sink query()
$wpdb->query( $query ); // error: TaintedSql

// sink get_results()
$wpdb->get_results( $query ); // error: TaintedSql

// sink get_row()
$wpdb->get_row( $query ); // error: TaintedSql

// sink get_var()
$wpdb->get_var( $query ); // error: TaintedSql

// sink get_col()
$wpdb->get_col( $query ); // error: TaintedSql
