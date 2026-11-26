<?php
declare(strict_types=1);

namespace Phpro\MagentoConventions\Tests\Architecture\PHPStan;

use PHPat\Rule\Assertion\Relation\Depend\MethodParamRule;
use PHPat\Test\PHPat;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<MethodParamRule> */
final class ControllerRepositoryPhpatTest extends RuleTestCase
{
    private const FIXTURES = __DIR__ . '/../fixtures/phpstan/ControllerRepository/';

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        require_once self::FIXTURES . 'Violation.php';
        require_once self::FIXTURES . 'Allowed.php';
    }

    protected function getRule(): Rule
    {
        return self::getContainer()->getByType(MethodParamRule::class);
    }

    /** @return list<string> */
    public static function getAdditionalConfigFiles(): array
    {
        $phpatRoot = dirname((string) (new \ReflectionClass(PHPat::class))->getFileName(), 3);

        return [
            $phpatRoot . '/extension.neon',
            __DIR__ . '/../../../configs/architecture.neon',
            __DIR__ . '/../../../configs/architecture-phpat.neon',
            __DIR__ . '/../fixtures/phpstan/phpat-probe.neon',
        ];
    }

    public function testControllerWithARepositoryParameterIsReported(): void
    {
        $this->analyse([self::FIXTURES . 'Violation.php'], [
            ['Acme\Catalog\Controller\Index\Violation should not depend on Acme\Catalog\Api\ProductRepositoryInterface', 15, 'a controller goes through a service or an action, not straight to a repository'],
        ]);
    }

    public function testControllerWithoutARepositoryAndOtherLayersAreAllowed(): void
    {
        $this->analyse([self::FIXTURES . 'Allowed.php'], []);
    }
}
