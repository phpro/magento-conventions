<?php
declare(strict_types=1);

namespace Phpro\MagentoConventions\Tests\Architecture\Templates;

use PHPUnit\Framework\ExpectationFailedException;
use PHPUnit\Framework\TestCase;

final class TemplatesTest extends TestCase
{
    private const TEMPLATES = __DIR__ . '/../../../resources/architecture/';

    private string $dir;
    private string $vendor;

    protected function setUp(): void
    {
        $this->vendor = 'Tpl' . bin2hex(random_bytes(4));
        $this->dir = sys_get_temp_dir() . '/arch-templates-' . $this->vendor;
        $setup = $this->dir . '/app/code/' . $this->vendor . '/A/Setup';
        mkdir($setup, 0777, true);
        mkdir($this->dir . '/app/code/' . $this->vendor . '/A/etc', 0777, true);
        mkdir($this->dir . '/app/code/' . $this->vendor . '/Architecture/Test/Unit', 0777, true);
        file_put_contents($this->dir . '/composer.json', '{"name": "acme/shop", "type": "project"}');
        file_put_contents(
            $this->dir . '/app/code/' . $this->vendor . '/A/etc/module.xml',
            '<?xml version="1.0"?><config><module name="' . $this->vendor . '_A"></module></config>'
        );
        file_put_contents($setup . '/InstallData.php', '<?php namespace ' . $this->vendor . '\A\Setup; class InstallData {}');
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

    private function install(string $allowlist): void
    {
        $unit = $this->dir . '/app/code/' . $this->vendor . '/Architecture/Test/Unit';
        $test = file_get_contents(self::TEMPLATES . 'ArchitectureTest.php.dist');
        $config = file_get_contents(self::TEMPLATES . 'architecture-config.php.dist');
        self::assertIsString($test);
        self::assertIsString($config);
        self::assertStringContainsString("'allowlist' => [],", $config);

        $config = str_replace(['{{VENDORS}}', "'allowlist' => [],"], ["'" . $this->vendor . "'", "'allowlist' => " . $allowlist . ','], $config);
        file_put_contents($unit . '/ArchitectureTest.php', str_replace('{{VENDOR}}', $this->vendor, $test));
        file_put_contents($unit . '/architecture-config.php', $config);
    }

    private function runInstalledTest(): void
    {
        $class = $this->vendor . '\\Architecture\\Test\\Unit\\ArchitectureTest';
        require_once $this->dir . '/app/code/' . $this->vendor . '/Architecture/Test/Unit/ArchitectureTest.php';
        $case = new $class('testNoNewViolationsAndNoStaleAllowlistEntries');
        $case->testNoNewViolationsAndNoStaleAllowlistEntries();
    }

    public function testFilledTemplatesFailOnAnUnlistedViolation(): void
    {
        $this->install('[]');

        $this->expectException(ExpectationFailedException::class);
        $this->expectExceptionMessageMatches('/New architecture violations.*InstallData\.php/s');
        $this->runInstalledTest();
    }

    public function testFilledTemplatesPassOnceTheViolationIsAllowlisted(): void
    {
        $this->install("['legacy-setup:app/code/" . $this->vendor . "/A/Setup/InstallData.php']");

        $this->runInstalledTest();
        $this->addToAssertionCount(1);
    }
}
