<?php
declare(strict_types=1);

namespace Phpro\MagentoConventions\Architecture\Test;

use Phpro\MagentoConventions\Architecture\Scanner\ModuleScanner;
use PHPUnit\Framework\TestCase;

/**
 * Enforces the [arch] rules of the magento-php and magento-di instruction files.
 * Violations that existed at install time sit in the allowlist of the project's architecture-config.php, which may only shrink.
 */
abstract class ArchitectureTestCase extends TestCase
{
    /** Absolute path of the project's architecture-config.php. */
    abstract protected function configFile(): string;

    public function testNoNewViolationsAndNoStaleAllowlistEntries(): void
    {
        /** @var array{vendors: list<string>, allowlist: list<string>, root?: string} $config */
        $config = require $this->configFile();

        $vendors = $config['vendors'] ?? [];
        self::assertTrue(is_array($vendors) && $vendors !== [], '"vendors" must list at least one vendor in ' . $this->configFile());
        self::assertNotContains('Magento', $vendors, '"vendors" must not contain Magento, the checks are for project code.');
        self::assertTrue(is_array($config['allowlist'] ?? null), '"allowlist" must be a list in ' . $this->configFile());

        $scanner = new ModuleScanner($config['root'] ?? $this->projectRoot(), $vendors);
        foreach ($vendors as $vendor) {
            self::assertGreaterThan(
                0,
                $scanner->moduleCountFor((string) $vendor),
                'No modules found for the vendor ' . $vendor . '. Check "vendors" and the autoload section of the project composer.json.'
            );
        }
        $found = $scanner->scan();

        $new = array_values(array_diff($found, $config['allowlist']));
        $stale = array_values(array_diff($config['allowlist'], $found));

        self::assertSame([], $new, "New architecture violations. Fix the code, do not allowlist them:\n" . $this->asLines($new));
        self::assertSame([], $stale, "Allowlist entries that no longer occur. Remove them from architecture-config.php:\n" . $this->asLines($stale));
    }

    private function projectRoot(): string
    {
        $dir = dirname($this->configFile());
        while (!$this->isProjectComposerJson($dir . '/composer.json')) {
            $parent = dirname($dir);
            if ($parent === $dir) {
                self::fail('No composer.json above ' . $this->configFile() . '. Set "root" in architecture-config.php.');
            }
            $dir = $parent;
        }

        return $dir;
    }

    /** A module under the code root may carry its own composer.json, which is not the project's. */
    private function isProjectComposerJson(string $file): bool
    {
        if (!is_file($file)) {
            return false;
        }
        $composer = json_decode((string) file_get_contents($file), true);

        return !is_array($composer) || ($composer['type'] ?? '') !== 'magento2-module';
    }

    /** @param list<string> $keys */
    private function asLines(array $keys): string
    {
        return implode("\n", array_map(static fn (string $key): string => "    '" . $key . "',", $keys));
    }
}
