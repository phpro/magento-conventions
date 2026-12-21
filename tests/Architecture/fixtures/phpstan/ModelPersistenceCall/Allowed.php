<?php
declare(strict_types=1);

namespace Acme\Fixture;

use Magento\Framework\Model\AbstractModel;

class ProductRepository
{
    public function save(AbstractModel $model): void
    {
    }

    public function load(int $id): void
    {
    }
}

class Allowed
{
    public function run(ProductRepository $repository, AbstractModel $model): int
    {
        $repository->save($model);
        $repository->load(1);

        return $model->getId();
    }
}
