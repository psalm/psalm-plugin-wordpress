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

// The parent class of WP_Tests_Exception.
class PHPUnit_Framework_Exception extends \PHPUnit\Framework\Exception {}
