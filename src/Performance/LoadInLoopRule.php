<?php
declare(strict_types=1);

namespace Phpro\MagentoConventions\Performance;

use PhpParser\Node;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Stmt;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

/**
 * Reports a model load, a repository fetch or a collection load inside a loop.
 *
 * It runs on statements because PHPStan marks a statement, not an expression, with the statement
 * types around it. A call in a closure or arrow function is skipped, since the rule cannot tell how
 * often that closure runs. A call in the condition of the loop itself is skipped too.
 *
 * @implements Rule<Stmt>
 */
final class LoadInLoopRule implements Rule
{
    private const PARENT_STMT_TYPES = 'parentStmtTypes';
    private const LOOPS = [Stmt\Foreach_::class, Stmt\For_::class, Stmt\While_::class, Stmt\Do_::class];
    private const SCOPE_BOUNDARIES = [Closure::class, Stmt\Function_::class, Stmt\ClassMethod::class];
    private const MODEL = 'Magento\Framework\Model\AbstractModel';
    private const COLLECTION = 'Magento\Framework\Data\Collection';
    private const REPOSITORY_SUFFIXES = ['Repository', 'RepositoryInterface'];

    public function getNodeType(): string
    {
        return Stmt::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if (!$this->isInsideLoop($node)) {
            return [];
        }

        $errors = [];
        foreach ($this->callsOf($node) as $call) {
            if (!$call->name instanceof Identifier) {
                continue;
            }

            $method = $call->name->toString();
            $receiver = $scope->getType($call->var);
            if ($call instanceof NullsafeMethodCall) {
                $receiver = TypeCombinator::removeNull($receiver);
            }

            $kind = $this->kindOf(strtolower($method), $receiver);
            if ($kind === null) {
                continue;
            }

            $errors[] = RuleErrorBuilder::message(sprintf(
                'Do not call %s() on a %s inside a loop, collect the ids and fetch the set once before the loop.',
                $method,
                $kind
            ))
                ->identifier('phpro.loadInLoop')
                ->line($call->getStartLine())
                ->build();
        }

        return $errors;
    }

    private function isInsideLoop(Node $node): bool
    {
        $types = $node->getAttribute(self::PARENT_STMT_TYPES);
        if (!is_array($types)) {
            return false;
        }

        foreach (array_reverse($types) as $type) {
            if (in_array($type, self::LOOPS, true)) {
                return true;
            }

            if (in_array($type, self::SCOPE_BOUNDARIES, true)) {
                return false;
            }
        }

        return false;
    }

    /**
     * The calls that belong to this statement itself: nested statements are visited on their own.
     *
     * @return list<MethodCall|NullsafeMethodCall>
     */
    private function callsOf(Node $node): array
    {
        $calls = [];
        foreach ($node->getSubNodeNames() as $name) {
            $this->collect($node->{$name}, $calls);
        }

        return $calls;
    }

    /** @param list<MethodCall|NullsafeMethodCall> $calls */
    private function collect(mixed $value, array &$calls): void
    {
        if (is_array($value)) {
            foreach ($value as $item) {
                $this->collect($item, $calls);
            }

            return;
        }

        if (!$value instanceof Node || $value instanceof Stmt || $value instanceof Closure || $value instanceof ArrowFunction) {
            return;
        }

        if ($value instanceof MethodCall || $value instanceof NullsafeMethodCall) {
            $calls[] = $value;
        }

        foreach ($value->getSubNodeNames() as $name) {
            $this->collect($value->{$name}, $calls);
        }
    }

    private function kindOf(string $method, Type $receiver): ?string
    {
        if ($method === 'load' && (new ObjectType(self::MODEL))->isSuperTypeOf($receiver)->yes()) {
            return 'model';
        }

        if (in_array($method, ['load', 'getitems'], true) && (new ObjectType(self::COLLECTION))->isSuperTypeOf($receiver)->yes()) {
            return 'collection';
        }

        if (in_array($method, ['get', 'getbyid', 'getlist'], true) && $this->isRepository($receiver)) {
            return 'repository';
        }

        return null;
    }

    private function isRepository(Type $receiver): bool
    {
        foreach ($receiver->getObjectClassReflections() as $reflection) {
            $names = [$reflection->getName(), ...$reflection->getParentClassesNames()];
            foreach ($reflection->getInterfaces() as $interface) {
                $names[] = $interface->getName();
            }

            foreach ($names as $name) {
                foreach (self::REPOSITORY_SUFFIXES as $suffix) {
                    if (str_ends_with($name, $suffix)) {
                        return true;
                    }
                }
            }
        }

        return false;
    }
}
