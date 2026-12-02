<?php
declare(strict_types=1);

namespace Phpro\MagentoConventions\Architecture\Test;

use Phpro\MagentoConventions\Architecture\Scanner\CodeRoots;
use Phpro\MagentoConventions\Architecture\Scanner\ModuleScanner;
use PHPUnit\Framework\TestCase;

/**
 * Enforces the [arch] rules of the magento-php and magento-di instruction files on the project in projectRoot().
 * Any violation fails the test.
 */
abstract class ArchitectureTestCase extends TestCase
{
    abstract protected function projectRoot(): string;

    /** @return list<string>|null the vendors to scan, or null to deduce them from the code roots */
    protected function vendors(): ?array
    {
        return null;
    }

    /** Lists the violations on stderr and skips the test instead of failing, for a project that cannot fix them yet. */
    protected function reportOnly(): bool
    {
        return false;
    }

    /** PHPUnit shows skip reasons only on request, stderr is always shown. */
    protected function writeReport(string $lines): void
    {
        file_put_contents('php://stderr', $lines . "\n");
    }

    public function testNoArchitectureViolations(): void
    {
        $root = $this->projectRoot();
        $vendors = $this->vendors() ?? CodeRoots::detectVendors($root);

        self::assertNotSame(
            [],
            $vendors,
            'No vendor with modules found under ' . $root . '. Run phpunit from the project root, or set MAGENTO_CONVENTIONS_ARCHITECTURE_VENDORS in phpunit.xml.'
        );
        self::assertNotContains('magento', array_map('strtolower', $vendors), 'The vendors must not contain Magento, the checks are for project code.');

        $scanner = new ModuleScanner($root, $vendors);
        foreach ($vendors as $vendor) {
            self::assertGreaterThan(
                0,
                $scanner->moduleCountFor($vendor),
                'No modules found for the vendor ' . $vendor . '. Check the vendor name and the autoload section of the project composer.json.'
            );
        }

        $found = $scanner->scan();
        if ($found === []) {
            $this->addToAssertionCount(1);

            return;
        }

        $lines = implode("\n", array_map(static fn (string $key): string => '    ' . $key, $found));
        if ($this->reportOnly()) {
            $this->writeReport(count($found) . " architecture violations:\n" . $lines);
            self::markTestSkipped(count($found) . ' architecture violations, report only mode is on, the list is on stderr');
        }

        self::fail(count($found) . " architecture violations. Fix the code:\n" . $lines);
    }
}
