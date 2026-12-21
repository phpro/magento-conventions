<?php
declare(strict_types=1);

namespace Phpro\MagentoConventions\Tests\Performance;

use Phpro\MagentoConventions\Performance\LoadInLoopRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/** @extends RuleTestCase<LoadInLoopRule> */
final class LoadInLoopRuleTest extends RuleTestCase
{
    private const FIXTURES = __DIR__ . '/fixtures/';
    private const MODEL_STUB = __DIR__ . '/../Architecture/fixtures/phpstan/Magento/Framework/Model/AbstractModel.php';
    private const COLLECTION_STUB = self::FIXTURES . 'Magento/Framework/Data/Collection.php';
    private const STUBS = self::FIXTURES . 'LoadInLoop/Stubs.php';

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        // PHPStan resolves the fixture classes through the autoloader, so they have to be loaded.
        require_once self::MODEL_STUB;
        require_once self::COLLECTION_STUB;
        require_once self::STUBS;
        require_once self::FIXTURES . 'LoadInLoop/Violations.php';
        require_once self::FIXTURES . 'LoadInLoop/Allowed.php';
    }

    protected function getRule(): Rule
    {
        return new LoadInLoopRule();
    }

    public function testReportsFetchesInsideLoops(): void
    {
        $this->analyse(
            [self::MODEL_STUB, self::COLLECTION_STUB, self::STUBS, self::FIXTURES . 'LoadInLoop/Violations.php'],
            [
                [self::message('load', 'model'), 20],
                [self::message('getById', 'repository'), 21],
                [self::message('get', 'repository'), 22],
                [self::message('getList', 'repository'), 23],
                [self::message('get', 'repository'), 24],
                [self::message('getById', 'repository'), 25],
                [self::message('load', 'collection'), 26],
                [self::message('getItems', 'collection'), 27],
                [self::message('load', 'model'), 34],
                [self::message('getById', 'repository'), 38],
                [self::message('load', 'collection'), 43],
                [self::message('getById', 'repository'), 52],
                [self::message('getItems', 'collection'), 56],
                [self::message('getList', 'repository'), 56],
                [self::message('load', 'model'), 67],
                [self::message('getById', 'repository'), 68],
            ]
        );
    }

    public function testAllowsFetchesOutsideLoopsAndOtherCalls(): void
    {
        $this->analyse(
            [self::MODEL_STUB, self::COLLECTION_STUB, self::STUBS, self::FIXTURES . 'LoadInLoop/Allowed.php'],
            []
        );
    }

    private static function message(string $method, string $kind): string
    {
        return sprintf(
            'Do not call %s() on a %s inside a loop, collect the ids and fetch the set once before the loop.',
            $method,
            $kind
        );
    }
}
