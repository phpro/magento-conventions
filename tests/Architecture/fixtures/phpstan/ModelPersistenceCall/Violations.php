<?php
declare(strict_types=1);

namespace Acme\Fixture;

use Magento\Framework\Model\AbstractModel;

class Product extends AbstractModel
{
}

class Violations
{
    public function run(AbstractModel $model, Product $product): void
    {
        $model->save();
        $product->load(1);
        $product->delete();
    }
}
