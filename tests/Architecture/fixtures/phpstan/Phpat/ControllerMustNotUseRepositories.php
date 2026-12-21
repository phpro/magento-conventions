<?php
declare(strict_types=1);

namespace Phpro\MagentoConventions\Tests\Architecture\fixtures\phpstan\Phpat;

use PHPat\Selector\Selector;
use PHPat\Test\Builder\Rule;
use PHPat\Test\PHPat;

final class ControllerMustNotUseRepositories
{
    public function testControllersDoNotDependOnRepositories(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::classname('/\\\\Controller\\\\/', true))
            ->shouldNotDependOn()
            ->classes(Selector::classname('/RepositoryInterface$/', true))
            ->because('a controller goes through a service or an action, not straight to a repository');
    }
}
