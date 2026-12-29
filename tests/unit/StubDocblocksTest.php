<?php

namespace PsalmWordPress\Tests;

use Composer\InstalledVersions;
use Psalm\Config;
use Psalm\Exception\CodeException;
use Psalm\Plugin\RegistrationInterface;
use Psalm\Tests\Traits\InvalidCodeAnalysisTestTrait;
use PsalmWordPress\Plugin;

class StubDocblocksTest extends BaseTestCase
{
    use InvalidCodeAnalysisTestTrait;

    private const BROKEN_DOCBLOCK = <<<'EOD'
		<?php
		/** @return array{ */
		function broken_docblock() {
			return [];
		}
		EOD;

    private ?\SimpleXMLElement $pluginConfig = null;

    protected function makeConfig(): Config
    {
        $config = new TestConfig();
        $config->addPluginClass(Plugin::class, $this->pluginConfig);
        return $config;
    }

    /**
     * @return iterable<string,array{string,error_message:string}>
     */
    public static function providerInvalidCodeParse(): iterable
    {
        return [
            'broken docblock in project code' => [
                self::BROKEN_DOCBLOCK,
                'error_message' => 'InvalidDocblock',
            ],
        ];
    }

    public function testBrokenDocblockInAnotherStubIsReported(): void
    {
        $this->addStubFile(self::$src_dir_path . 'custom_stubs.php', self::BROKEN_DOCBLOCK);

        $this->expectException(CodeException::class);
        $this->expectExceptionMessageMatches('/InvalidDocblock.*custom_stubs\.php/');

        $this->testConfig->visitStubFiles($this->project_analyzer->getCodebase());
    }

    public function testVendorStubsOfThePluginReportNoDocblockIssue(): void
    {
        // setUp() has visited the stubs, and any issue there is thrown
        $this->expectNotToPerformAssertions();
    }

    public function testVendorStubsLoadedByTheUserReportDocblockIssues(): void
    {
        $this->pluginConfig = new \SimpleXMLElement('<pluginClass><useDefaultStubs value="false" /></pluginClass>');
        $this->setUp();

        $stubs = (string) realpath(InstalledVersions::getInstallPath('php-stubs/wordpress-stubs') . '/wordpress-stubs.php');
        $this->testConfig->addStubFile($stubs);

        $this->expectException(CodeException::class);
        $this->expectExceptionMessageMatches('/InvalidDocblock.*wordpress-stubs\.php/');

        $this->testConfig->visitStubFiles($this->project_analyzer->getCodebase());
    }

    public function testFindsStubFilesFromAnyWorkingDirectory(): void
    {
        $registration = new class implements RegistrationInterface {
            /** @var list<string> */
            public array $stubFiles = [];

            public function addStubFile(string $file_name): void
            {
                $this->stubFiles[] = $file_name;
            }

            public function registerHooksFromClass(string $handler): void {}
        };

        $cwd = (string) getcwd();
        $hooks = Plugin::$hooks;
        Plugin::$hooks = [];
        chdir(sys_get_temp_dir());

        try {
            (new Plugin())($registration);

            $this->assertCount(7, array_filter($registration->stubFiles, 'is_file'));
            $this->assertArrayHasKey('init', Plugin::$hooks);
        } finally {
            chdir($cwd);
            Plugin::$hooks = $hooks;
        }
    }
}
