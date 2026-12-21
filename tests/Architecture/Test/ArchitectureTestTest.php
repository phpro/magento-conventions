<?php
declare(strict_types=1);

namespace Phpro\MagentoConventions\Tests\Architecture\Test;

use Composer\InstalledVersions;
use Phpro\MagentoConventions\Architecture\Test\ArchitectureTest;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\TestCase;

final class ArchitectureTestTest extends TestCase
{
    private const FIXTURES = __DIR__ . '/../fixtures/';
    private const ROOT = 'MAGENTO_CONVENTIONS_ARCHITECTURE_ROOT';
    private const VENDORS = 'MAGENTO_CONVENTIONS_ARCHITECTURE_VENDORS';
    private const REPORT_ONLY = 'MAGENTO_CONVENTIONS_ARCHITECTURE_REPORT_ONLY';

    /** @var array<string, string|false> */
    private array $environment = [];
    private string $cwd;

    protected function setUp(): void
    {
        $this->cwd = (string) getcwd();
        foreach ([self::ROOT, self::VENDORS, self::REPORT_ONLY] as $name) {
            $this->environment[$name] = getenv($name);
            putenv($name);
        }
    }

    protected function tearDown(): void
    {
        chdir($this->cwd);
        foreach ($this->environment as $name => $value) {
            putenv($value === false ? $name : $name . '=' . $value);
        }
    }

    private function runOnFixture(string $fixture): void
    {
        putenv(self::ROOT . '=' . realpath(self::FIXTURES . $fixture));
        (new ArchitectureTest('testNoArchitectureViolations'))->testNoArchitectureViolations();
    }

    public function testChecksTheProjectAtTheConfiguredRoot(): void
    {
        $this->runOnFixture('clean');
        $this->addToAssertionCount(1);

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessageMatches('/InstallData\.php/');
        $this->runOnFixture('legacy-setup');
    }

    public function testRootDefaultsToTheComposerRootPackageAndNotTheWorkingDirectory(): void
    {
        $composerRoot = (string) realpath((string) InstalledVersions::getRootPackage()['install_path']);
        $fixture = (string) realpath(self::FIXTURES . 'legacy-setup');
        chdir($fixture);

        try {
            (new ArchitectureTest('testNoArchitectureViolations'))->testNoArchitectureViolations();
        } catch (AssertionFailedError $e) {
            self::assertStringContainsString($composerRoot, $e->getMessage());
            self::assertStringNotContainsString($fixture, $e->getMessage());

            return;
        }
        self::fail('The Composer root of the test run holds no modules, so the check must fail on it.');
    }

    public function testVendorsCanBeSetInPhpunitXmlThroughAnEnvironmentVariable(): void
    {
        putenv(self::VENDORS . '=Nope');

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessageMatches('/No modules found for the vendor Nope/');
        $this->runOnFixture('legacy-setup');
    }

    public function testVendorsListIsSplitOnCommasAndTrimmed(): void
    {
        putenv(self::VENDORS . '=Acme, Typo');

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessageMatches('/No modules found for the vendor Typo/');
        $this->runOnFixture('legacy-setup');
    }

    public function testReportOnlyIsSwitchedOnThroughAnEnvironmentVariable(): void
    {
        putenv(self::REPORT_ONLY . '=1');

        try {
            $this->runOnFixture('legacy-setup');
        } catch (\Throwable $e) {
            self::assertNotSame(AssertionFailedError::class, $e::class, 'Report only mode must skip, not fail: ' . $e->getMessage());
            self::assertStringContainsString('report only', $e->getMessage());

            return;
        }
        self::fail('Report only mode must stop the test with a skip.');
    }

    public function testOtherValuesOfTheReportOnlyVariableKeepEnforcementOn(): void
    {
        putenv(self::REPORT_ONLY . '=yes');

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessageMatches('/architecture violations\. Fix the code/');
        $this->runOnFixture('legacy-setup');
    }
}
