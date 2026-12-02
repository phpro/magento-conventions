<?php
declare(strict_types=1);

namespace Phpro\MagentoConventions\Tests\Architecture\Scanner;

use Phpro\MagentoConventions\Architecture\Scanner\ModuleScanner;
use PHPUnit\Framework\TestCase;

final class ModuleScannerTest extends TestCase
{
    /** @return list<string> */
    private function scan(string $fixture): array
    {
        return (new ModuleScanner(__DIR__ . '/../fixtures/' . $fixture, ['Acme']))->scan();
    }

    public function testCleanFixtureHasNoViolations(): void
    {
        self::assertSame([], $this->scan('clean'));
    }

    public function testMissingSequence(): void
    {
        self::assertSame(['missing-sequence:Acme_A->Acme_B'], $this->scan('missing-sequence'));
    }

    public function testMissingSequenceFromFullyQualifiedName(): void
    {
        self::assertSame(['missing-sequence:Acme_A->Acme_B'], $this->scan('missing-sequence-fqn'));
    }

    public function testCycle(): void
    {
        self::assertSame(['cycle:Acme_A,Acme_B'], $this->scan('cycle'));
    }

    public function testCoreClassPreference(): void
    {
        self::assertSame(
            ['core-preference:app/code/Acme/A/etc/di.xml:Magento\Catalog\Model\Product'],
            $this->scan('core-preference')
        );
    }

    public function testConstructorAndInterfacePreferencesPass(): void
    {
        self::assertSame([], $this->scan('preference-ok'));
    }

    public function testPreferenceToClassThatRewritesMoreThanTheConstructor(): void
    {
        self::assertSame(
            ['core-preference:app/code/Acme/A/etc/di.xml:Magento\Catalog\Model\Product'],
            $this->scan('preference-rewrite')
        );
    }

    public function testPreferenceReasonOnlyCountsInTheClassDocblockWithAReason(): void
    {
        self::assertSame(
            [
                'core-preference:app/code/Acme/A/etc/di.xml:Magento\Cms\Model\Page',
                'core-preference:app/code/Acme/A/etc/di.xml:Magento\Customer\Model\Customer',
                'core-preference:app/code/Acme/A/etc/di.xml:Magento\Quote\Model\Quote',
                'core-preference:app/code/Acme/A/etc/di.xml:Magento\Sales\Model\Order',
                'core-preference:app/code/Acme/A/etc/di.xml:Magento\Store\Model\Store',
            ],
            $this->scan('preference-reason')
        );
    }

    public function testAroundPluginWithoutReason(): void
    {
        self::assertSame(
            [
                'around-reason:app/code/Acme/A/Plugin/Save.php::aroundBad',
                'around-reason:app/code/Acme/A/Plugin/Save.php::aroundEmptyReason',
                'around-reason:app/code/Acme/A/Plugin/Save.php::aroundWorse',
            ],
            $this->scan('around')
        );
    }

    public function testLegacySetupScripts(): void
    {
        self::assertSame(
            [
                'legacy-setup:app/code/Acme/A/Setup/InstallData.php',
                'legacy-setup:app/code/Acme/A/Setup/InstallSchema.php',
                'legacy-setup:app/code/Acme/A/Setup/UpgradeData.php',
                'legacy-setup:app/code/Acme/A/Setup/UpgradeSchema.php',
            ],
            $this->scan('legacy-setup')
        );
    }

    public function testSqlInPluginsAndObserversOnly(): void
    {
        self::assertSame(
            [
                'sql-in-plugin-observer:app/code/Acme/A/Observer/Direct.php',
                'sql-in-plugin-observer:app/code/Acme/A/Plugin/Multi.php',
                'sql-in-plugin-observer:app/code/Acme/A/Plugin/Raw.php',
            ],
            $this->scan('sql')
        );
    }

    public function testPsr0CodeRootSkipsGeneratedCode(): void
    {
        self::assertSame(['legacy-setup:app/code/Acme/A/Setup/InstallData.php'], $this->scan('layout-psr0'));
    }

    public function testPsr4VendorRoot(): void
    {
        self::assertSame(['legacy-setup:src/Acme/A/Setup/InstallData.php'], $this->scan('layout-psr4'));
    }

    public function testOverlappingPsr4AndPsr0RootsReportOnce(): void
    {
        self::assertSame(['legacy-setup:src/Acme/A/Setup/InstallData.php'], $this->scan('layout-overlap'));
    }

    public function testPreferenceTargetIsFoundUnderTheSrcCodeRoot(): void
    {
        self::assertSame([], $this->scan('layout-src-preference'));
    }

    public function testMalformedModuleXmlThrowsInsteadOfDroppingTheModule(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/Cannot parse .*module\.xml: .+ on line \d+/');
        $this->scan('bad-module-xml');
    }

    public function testMalformedDiXmlThrowsInsteadOfSkippingItsPreferences(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/Cannot parse .*di\.xml: .+ on line \d+/');
        $this->scan('bad-di-xml');
    }
}
