<?php
declare(strict_types=1);

namespace Acme\Fixture\LoadInLoop;

use Magento\Framework\Data\Collection;
use Magento\Framework\Model\AbstractModel;

class Product extends AbstractModel
{
}

class ProductCollection extends Collection
{
}

interface ProductRepositoryInterface
{
    public function get(string $sku): Product;

    public function getById(int $id): Product;

    public function getList(): ProductCollection;
}

class OrderRepository
{
    public function get(int $id): Product
    {
        return new Product();
    }
}

class CachedProducts implements ProductRepositoryInterface
{
    public function get(string $sku): Product
    {
        return new Product();
    }

    public function getById(int $id): Product
    {
        return new Product();
    }

    public function getList(): ProductCollection
    {
        return new ProductCollection();
    }
}

class Registry
{
    public function get(string $key): string
    {
        return $key;
    }
}
