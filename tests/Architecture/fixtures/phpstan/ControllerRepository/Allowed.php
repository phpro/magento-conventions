<?php
declare(strict_types=1);

namespace Acme\Catalog\Controller\Index {
    class Allowed
    {
        public function __construct(private \Acme\Catalog\Service\Lookup $lookup)
        {
        }
    }
}

namespace Acme\Catalog\Service {
    class Lookup
    {
    }
}

namespace Acme\Catalog\Model {
    class UsesRepository
    {
        public function __construct(private \Acme\Catalog\Api\ProductRepositoryInterface $repository)
        {
        }
    }
}
