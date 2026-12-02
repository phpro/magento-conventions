<?php
declare(strict_types=1);

namespace Phpro\MagentoConventions\Tests\Architecture\fixtures\phpstan\Rules;

use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;

/**
 * Needs the receiver type, which a string match on the method name cannot see.
 *
 * @implements Rule<MethodCall>
 */
final class ModelPersistenceCallRule implements Rule
{
    private const METHODS = ['load', 'save', 'delete'];
    private const MODEL = 'Magento\Framework\Model\AbstractModel';

    public function getNodeType(): string
    {
        return MethodCall::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if (!$node->name instanceof Identifier || !in_array($node->name->toLowerString(), self::METHODS, true)) {
            return [];
        }

        if (!(new ObjectType(self::MODEL))->isSuperTypeOf($scope->getType($node->var))->yes()) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf('Do not call %s() on a model, use a repository or resource model.', $node->name->toString()))
                ->identifier('phpro.modelPersistenceCall')
                ->build(),
        ];
    }
}
