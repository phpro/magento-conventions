<?php
declare(strict_types=1);

namespace Acme\Catalog\Api {
    interface ProductRepositoryInterface
    {
    }
}

namespace Acme\Catalog\Controller\Index {
    use Acme\Catalog\Api\ProductRepositoryInterface;

    class Violation
    {
        public function __construct(private ProductRepositoryInterface $repository)
        {
        }
    }
}
