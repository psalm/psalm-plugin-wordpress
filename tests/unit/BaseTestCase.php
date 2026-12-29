<?php

namespace PsalmWordPress\Tests;

use Psalm;
use Psalm\Config;
use Psalm\Config\ProjectFileFilter;
use Psalm\Internal\Analyzer\FileAnalyzer;
use Psalm\Internal\IncludeCollector;
use Psalm\Plugin\EventHandler\Event\AfterCodebasePopulatedEvent;

abstract class BaseTestCase extends Psalm\Tests\TestCase
{
    // the scan reads the enums of the polyfills in vendor/, which are a ParseError in the default 7.4
    protected const ANALYSIS_PHP_VERSION = '8.2';

    public function setUp(): void
    {
        parent::setUp();
        $this->project_analyzer->getConfig()->initializePlugins($this->project_analyzer);
        $this->project_analyzer->getConfig()->visitStubFiles($this->project_analyzer->getCodebase());
    }

    /**
     * @return Config
     */
    protected function makeConfig(): Config
    {
        $config = new TestConfig();
        $config->addPluginClass('PsalmWordPress\\Plugin');
        return $config;
    }

    public function analyzeFile(
        $file_path,
        \Psalm\Context $context,
        bool $track_unused_suppressions = true,
        bool $taint_flow_tracking = false,
    ): void {
        $codebase = $this->project_analyzer->getCodebase();
        $codebase->addFilesToAnalyze([ $file_path => $file_path ]);

        $codebase->scanFiles();
        // as ProjectAnalyzer does between the scan and the analysis
        $codebase->config->eventDispatcher->dispatchAfterCodebasePopulated(new AfterCodebasePopulatedEvent($codebase));
        $this->project_analyzer->trackUnusedSuppressions();

        $file_analyzer = new FileAnalyzer(
            $this->project_analyzer,
            $file_path,
            $codebase->config->shortenFileName($file_path),
        );
        $file_analyzer->analyze($context);
    }
}

// Psalm's TestConfig wants its own src/ and doesn't let a subclass choose other project files
class TestConfig extends Config
{
    public function __construct()
    {
        parent::__construct();

        $this->throw_exception = true;
        $this->base_dir = (string) getcwd();
        $this->project_files = ProjectFileFilter::loadFromXMLElement(
            new \SimpleXMLElement('<projectFiles><directory name="./" /><ignoreFiles><directory name="vendor" /></ignoreFiles></projectFiles>'),
            $this->base_dir,
            true,
        );
        $this->setIncludeCollector(new IncludeCollector());
        $this->collectPredefinedConstants();
        $this->collectPredefinedFunctions();

        // Psalm 7 reports the docblock issues of the stubs plugins add, and the third-party WordPress stubs have some
        $this->setAdvancedErrorLevel('InvalidDocblock', [ [ 'type' => 'suppress', 'directory' => [ [ 'name' => 'vendor' ] ] ] ], 'error');
    }
}
