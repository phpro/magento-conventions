<?php
declare(strict_types=1);

namespace Phpro\MagentoConventions\Architecture\Test;

use Composer\InstalledVersions;

/**
 * The architecture check of the package. A project opts in by collecting this folder in its phpunit.xml:
 *
 *     <directory>vendor/phpro/magento-conventions/src/Architecture/Test</directory>
 *
 * The project root is the root package of Composer, so phpunit may run from any directory. Optional environment
 * variables in the <php> section of phpunit.xml. A variable that is already set in the shell or in CI wins over the
 * phpunit.xml value, unless the element has force="true":
 *
 *     MAGENTO_CONVENTIONS_ARCHITECTURE_ROOT         project root, for a layout where Composer's root package is not the project
 *     MAGENTO_CONVENTIONS_ARCHITECTURE_VENDORS      comma separated vendors to scan instead of the deduced ones
 *     MAGENTO_CONVENTIONS_ARCHITECTURE_REPORT_ONLY  1 or true lists the violations on stderr and skips the test instead of failing
 */
final class ArchitectureTest extends ArchitectureTestCase
{
    private const ROOT = 'MAGENTO_CONVENTIONS_ARCHITECTURE_ROOT';
    private const VENDORS = 'MAGENTO_CONVENTIONS_ARCHITECTURE_VENDORS';
    private const REPORT_ONLY = 'MAGENTO_CONVENTIONS_ARCHITECTURE_REPORT_ONLY';

    protected function projectRoot(): string
    {
        $configured = (string) getenv(self::ROOT);
        if ($configured !== '') {
            return rtrim($configured, '/');
        }

        if (class_exists(InstalledVersions::class)) {
            $installPath = (string) (InstalledVersions::getRootPackage()['install_path'] ?? '');
            $real = $installPath === '' ? false : realpath($installPath);
            if ($real !== false) {
                return $real;
            }
        }

        $cwd = getcwd();
        if ($cwd === false) {
            self::fail('Cannot determine the project root. Set MAGENTO_CONVENTIONS_ARCHITECTURE_ROOT in phpunit.xml.');
        }

        return $cwd;
    }

    protected function vendors(): ?array
    {
        $vendors = array_values(array_unique(array_filter(array_map('trim', explode(',', (string) getenv(self::VENDORS))))));

        return $vendors === [] ? null : $vendors;
    }

    protected function reportOnly(): bool
    {
        return in_array((string) getenv(self::REPORT_ONLY), ['1', 'true'], true);
    }
}
