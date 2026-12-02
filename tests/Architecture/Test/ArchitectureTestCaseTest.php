<?php
declare(strict_types=1);

namespace Phpro\MagentoConventions\Tests\Architecture\Test;

use Phpro\MagentoConventions\Architecture\Test\ArchitectureTestCase;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\TestCase;

final class ArchitectureTestCaseTest extends TestCase
{
    private const FIXTURES = __DIR__ . '/../fixtures/';

    private string $report = '';

    /** @param list<string>|null $vendors */
    private function check(string $root, ?array $vendors = null, bool $reportOnly = false): void
    {
        $case = new class ('testNoArchitectureViolations') extends ArchitectureTestCase {
            public string $root = '';
            /** @var list<string>|null */
            public ?array $vendorList = null;
            public bool $report = false;
            public string $written = '';

            protected function projectRoot(): string
            {
                return $this->root;
            }

            protected function vendors(): ?array
            {
                return $this->vendorList;
            }

            protected function reportOnly(): bool
            {
                return $this->report;
            }

            protected function writeReport(string $lines): void
            {
                $this->written .= $lines;
            }
        };
        $case->root = $root;
        $case->vendorList = $vendors;
        $case->report = $reportOnly;
        try {
            $case->testNoArchitectureViolations();
        } finally {
            $this->report = $case->written;
        }
    }

    private function expectFailure(string $pattern): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessageMatches($pattern);
    }

    public function testCleanProjectPasses(): void
    {
        $this->check(self::FIXTURES . 'clean');
        $this->addToAssertionCount(1);
    }

    public function testEveryViolationFailsTheTestAndIsListed(): void
    {
        $this->expectFailure('/architecture violations.*InstallData\.php.*InstallSchema\.php.*UpgradeData\.php.*UpgradeSchema\.php/s');
        $this->check(self::FIXTURES . 'legacy-setup');
    }

    public function testFailureMessageHasNoAllowlistAdvice(): void
    {
        try {
            $this->check(self::FIXTURES . 'legacy-setup');
        } catch (AssertionFailedError $e) {
            self::assertStringNotContainsStringIgnoringCase('allowlist', $e->getMessage());

            return;
        }
        self::fail('The legacy setup fixture must fail.');
    }

    public function testReportOnlyWritesTheListAndSkipsInsteadOfFailing(): void
    {
        try {
            $this->check(self::FIXTURES . 'legacy-setup', null, true);
        } catch (\Throwable $e) {
            self::assertNotSame(AssertionFailedError::class, $e::class, 'Report only mode must skip, not fail: ' . $e->getMessage());
            self::assertStringContainsString('report only', $e->getMessage());
            self::assertStringContainsString('InstallData.php', $this->report);
            self::assertStringContainsString('UpgradeSchema.php', $this->report);

            return;
        }
        self::fail('Report only mode must stop the test with a skip.');
    }

    public function testReportOnlyWritesNothingForACleanProject(): void
    {
        $this->check(self::FIXTURES . 'clean', null, true);

        self::assertSame('', $this->report);
    }

    public function testVendorsAreDeducedFromTheCodeRoots(): void
    {
        $this->expectFailure('/legacy-setup:app\/code\/Acme\/A\/Setup\/InstallData\.php/');
        $this->check(self::FIXTURES . 'legacy-setup');
    }

    public function testExplicitVendorsLimitTheScan(): void
    {
        $this->check(self::FIXTURES . 'vendors-mixed', ['Acme']);
        $this->addToAssertionCount(1);
    }

    public function testFolderWithoutAnyVendorFails(): void
    {
        $this->expectFailure('/No vendor with modules found under .*Run phpunit from the project root/s');
        $this->check(__DIR__);
    }

    public function testVendorThatMatchesNoModuleFails(): void
    {
        $this->expectFailure('/No modules found for the vendor Nope/');
        $this->check(self::FIXTURES . 'legacy-setup', ['Nope']);
    }

    public function testOneMistypedVendorAmongMatchingOnesFails(): void
    {
        $this->expectFailure('/No modules found for the vendor Typo/');
        $this->check(self::FIXTURES . 'legacy-setup', ['Acme', 'Typo']);
    }

    public function testMagentoAsExplicitVendorFails(): void
    {
        $this->expectFailure('/must not contain Magento/');
        $this->check(self::FIXTURES . 'legacy-setup', ['Acme', 'Magento']);
    }

    public function testMagentoIsRefusedInAnyCase(): void
    {
        $this->expectFailure('/must not contain Magento/');
        $this->check(self::FIXTURES . 'legacy-setup', ['Acme', 'magento']);
    }
}
