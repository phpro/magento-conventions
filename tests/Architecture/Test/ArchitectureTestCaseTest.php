<?php
declare(strict_types=1);

namespace Phpro\MagentoConventions\Tests\Architecture\Test;

use Phpro\MagentoConventions\Architecture\Test\ArchitectureTestCase;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

final class ArchitectureTestCaseTest extends TestCase
{
    private const SETUP = 'app/code/Acme/A/Setup/';
    private const KEYS = [
        'legacy-setup:' . self::SETUP . 'InstallData.php',
        'legacy-setup:' . self::SETUP . 'InstallSchema.php',
        'legacy-setup:' . self::SETUP . 'UpgradeData.php',
        'legacy-setup:' . self::SETUP . 'UpgradeSchema.php',
    ];

    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/arch-test-' . bin2hex(random_bytes(4));
        mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($items as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }
        rmdir($this->dir);
    }

    /** @param array<string, mixed> $config */
    private function runCase(string $configFile, array $config): void
    {
        file_put_contents($configFile, '<?php return ' . var_export($config, true) . ';');

        $case = new class ('testNoNewViolationsAndNoStaleAllowlistEntries') extends ArchitectureTestCase {
            public string $file = '';

            protected function configFile(): string
            {
                return $this->file;
            }
        };
        $case->file = $configFile;
        $case->testNoNewViolationsAndNoStaleAllowlistEntries();
    }

    /** @param list<string> $allowlist */
    private function checkLegacyFixture(array $allowlist): void
    {
        $this->runCase($this->dir . '/architecture-config.php', [
            'vendors' => ['Acme'],
            'allowlist' => $allowlist,
            'root' => dirname(__DIR__) . '/fixtures/legacy-setup',
        ]);
    }

    public function testExactAllowlistPasses(): void
    {
        $this->checkLegacyFixture(self::KEYS);
        $this->addToAssertionCount(1);
    }

    public function testViolationMissingFromAllowlistFails(): void
    {
        $this->expectException(ExpectationFailedException::class);
        $this->expectExceptionMessageMatches('/New architecture violations.*InstallData\.php/s');
        $this->checkLegacyFixture(array_slice(self::KEYS, 1));
    }

    public function testStaleAllowlistEntryFails(): void
    {
        $this->expectException(ExpectationFailedException::class);
        $this->expectExceptionMessageMatches('/Allowlist entries that no longer occur.*Gone\.php/s');
        $this->checkLegacyFixture([...self::KEYS, 'legacy-setup:' . self::SETUP . 'Gone.php']);
    }

    public function testRootSkipsTheComposerJsonOfAMagentoModule(): void
    {
        $fixture = dirname(__DIR__) . '/fixtures/layout-psr4';
        $project = $this->dir . '/project';
        $unit = $project . '/src/Acme/Architecture/Test/Unit';
        mkdir($unit, 0777, true);
        mkdir($project . '/src/Acme/A/etc', 0777, true);
        mkdir($project . '/src/Acme/A/Setup', 0777, true);
        copy($fixture . '/composer.json', $project . '/composer.json');
        file_put_contents($project . '/src/Acme/Architecture/composer.json', '{"name": "acme/architecture", "type": "magento2-module"}');
        copy($fixture . '/src/Acme/A/etc/module.xml', $project . '/src/Acme/A/etc/module.xml');
        copy($fixture . '/src/Acme/A/Setup/InstallData.php', $project . '/src/Acme/A/Setup/InstallData.php');

        $this->runCase($unit . '/architecture-config.php', [
            'vendors' => ['Acme'],
            'allowlist' => ['legacy-setup:src/Acme/A/Setup/InstallData.php'],
        ]);
        $this->addToAssertionCount(1);
    }

    public function testRootDefaultsToTheNearestComposerJsonAboveTheConfig(): void
    {
        $fixture = dirname(__DIR__) . '/fixtures/layout-psr4';
        $project = $this->dir . '/project';
        $unit = $project . '/src/Acme/Architecture/Test/Unit';
        mkdir($unit, 0777, true);
        mkdir($project . '/src/Acme/A/etc', 0777, true);
        mkdir($project . '/src/Acme/A/Setup', 0777, true);
        copy($fixture . '/composer.json', $project . '/composer.json');
        copy($fixture . '/src/Acme/A/etc/module.xml', $project . '/src/Acme/A/etc/module.xml');
        copy($fixture . '/src/Acme/A/Setup/InstallData.php', $project . '/src/Acme/A/Setup/InstallData.php');

        $this->runCase($unit . '/architecture-config.php', [
            'vendors' => ['Acme'],
            'allowlist' => ['legacy-setup:src/Acme/A/Setup/InstallData.php'],
        ]);
        $this->addToAssertionCount(1);
    }

    /** @param array<string, mixed> $config */
    private function expectFailureWith(array $config, string $pattern): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessageMatches($pattern);
        $this->runCase($this->dir . '/architecture-config.php', $config + ['root' => dirname(__DIR__) . '/fixtures/legacy-setup']);
    }

    public function testVendorThatMatchesNoModuleFails(): void
    {
        $this->expectFailureWith(['vendors' => ['Nope'], 'allowlist' => []], '/No modules found for the vendor Nope/');
    }

    public function testMissingVendorsFails(): void
    {
        $this->expectFailureWith(['allowlist' => []], '/"vendors" must list at least one vendor/');
    }

    public function testMagentoAsVendorFails(): void
    {
        $this->expectFailureWith(['vendors' => ['Acme', 'Magento'], 'allowlist' => []], '/must not contain Magento/');
    }

    public function testMissingAllowlistFails(): void
    {
        $this->expectFailureWith(['vendors' => ['Acme']], '/"allowlist" must be a list/');
    }

    public function testOneMistypedVendorAmongMatchingOnesFails(): void
    {
        $this->expectFailureWith(['vendors' => ['Acme', 'Typo'], 'allowlist' => []], '/No modules found for the vendor Typo/');
    }
}
