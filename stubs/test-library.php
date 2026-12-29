<?php

abstract class WP_UnitTestCase_Base
{
    /**
     * Set by set_up().
     *
     * @deprecated Use factory() instead.
     * @var WP_UnitTest_Factory
     * @psalm-suppress PropertyNotSetInConstructor
     */
    protected $factory;
}

// The test library declares this alias, the parent class of WP_Tests_Exception.
class_alias(\PHPUnit\Framework\Exception::class, 'PHPUnit_Framework_Exception');
