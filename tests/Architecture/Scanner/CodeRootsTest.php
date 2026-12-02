<?php
declare(strict_types=1);

namespace Phpro\MagentoConventions\Tests\Architecture\Scanner;

use Phpro\MagentoConventions\Architecture\Scanner\CodeRoots;
use PHPUnit\Framework\TestCase;

final class CodeRootsTest extends TestCase
{
    /**
     * @param list<string> $vendors
     * @return list<string>
     */
    private function dirs(string $fixture, array $vendors = ['Acme']): array
    {
        $root = __DIR__ . '/../fixtures/' . $fixture;

        return array_map(
            static fn (string $dir): string => substr($dir, strlen($root) + 1),
            CodeRoots::vendorDirectories($root, $vendors)
        );
    }

    public function testWithoutComposerJsonFallsBackToAppCode(): void
    {
        self::assertSame(['app/code/Acme'], $this->dirs('clean'));
    }

    public function testPsr0RootsAreVendorParentsAndGeneratedCodeIsSkipped(): void
    {
        self::assertSame(['app/code/Acme'], $this->dirs('layout-psr0'));
    }

    public function testPsr4PrefixPointsAtTheVendorDirectory(): void
    {
        self::assertSame(['src/Acme'], $this->dirs('layout-psr4'));
    }

    public function testOverlappingPsr4AndPsr0RootsYieldTheDirectoryOnce(): void
    {
        self::assertSame(['src/Acme'], $this->dirs('layout-overlap'));
    }

    public function testVendorsThatAreNotConfiguredAreIgnored(): void
    {
        self::assertSame([], $this->dirs('layout-psr4', ['Other']));
    }

    /** @return list<string> */
    private function detected(string $fixture): array
    {
        return CodeRoots::detectVendors(__DIR__ . '/../fixtures/' . $fixture);
    }

    public function testDetectsVendorsFromTheFallbackCodeRoot(): void
    {
        self::assertSame(['Acme'], $this->detected('clean'));
    }

    public function testDetectionSkipsMagentoFoldersWithoutModulesAndHiddenFolders(): void
    {
        self::assertSame(['Acme'], $this->detected('vendors-mixed'));
    }

    public function testDetectionReadsPsr4PrefixesAndSkipsGeneratedCode(): void
    {
        self::assertSame(['Acme'], $this->detected('layout-psr4'));
        self::assertSame(['Acme'], $this->detected('layout-psr0'));
    }

    public function testDetectionOnAFolderWithoutCodeFindsNothing(): void
    {
        self::assertSame([], CodeRoots::detectVendors(__DIR__));
    }
}
