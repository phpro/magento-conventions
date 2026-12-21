<?php
declare(strict_types=1);

namespace Phpro\MagentoConventions\Tests\Architecture\PHPStan;

use Phpro\MagentoConventions\Tests\Architecture\fixtures\phpstan\Rules\ModelPersistenceCallRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<ModelPersistenceCallRule> */
final class ModelPersistenceCallRuleTest extends RuleTestCase
{
    private const FIXTURES = __DIR__ . '/../fixtures/phpstan/';

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        // PHPStan resolves the fixture classes through the autoloader, so they have to be loaded.
        require_once self::FIXTURES . 'Magento/Framework/Model/AbstractModel.php';
        require_once self::FIXTURES . 'ModelPersistenceCall/Violations.php';
        require_once self::FIXTURES . 'ModelPersistenceCall/Allowed.php';
    }

    protected function getRule(): Rule
    {
        return new ModelPersistenceCallRule();
    }

    public function testReportsPersistenceCallsOnModels(): void
    {
        $message = 'Do not call %s() on a model, use a repository or resource model.';

        $this->analyse(
            [self::FIXTURES . 'Magento/Framework/Model/AbstractModel.php', self::FIXTURES . 'ModelPersistenceCall/Violations.php'],
            [
                [sprintf($message, 'save'), 16],
                [sprintf($message, 'load'), 17],
                [sprintf($message, 'delete'), 18],
            ]
        );
    }

    public function testAllowsRepositoryCallsAndOtherModelMethods(): void
    {
        $this->analyse(
            [self::FIXTURES . 'Magento/Framework/Model/AbstractModel.php', self::FIXTURES . 'ModelPersistenceCall/Allowed.php'],
            []
        );
    }
}
