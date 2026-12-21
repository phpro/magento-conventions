<?php
declare(strict_types=1);

namespace Acme\Fixture\LoadInLoop;

class Violations
{
    public function __construct(
        private ProductRepositoryInterface $products,
        private OrderRepository $orders,
        private CachedProducts $cached,
        private ProductCollection $collection,
    ) {
    }

    /** @param list<int> $ids */
    public function foreachLoop(array $ids, Product $product): void
    {
        foreach ($ids as $id) {
            $product->load($id);
            $this->products->getById($id);
            $this->products->get('sku');
            $this->products->getList();
            $this->orders->get($id);
            $this->cached->getById($id);
            $this->collection->load();
            $this->collection->getItems();
        }
    }

    public function otherLoops(Product $product): void
    {
        for ($i = 0; $i < 3; $i++) {
            $product->load($i);
        }

        while (true) {
            $this->products->getById(1);
            break;
        }

        do {
            $this->collection->load();
        } while (false);
    }

    /** @param list<int> $ids */
    public function nestedPositions(array $ids): ?Product
    {
        foreach ($ids as $id) {
            if ($id > 1) {
                $found = $this->products->getById($id);
                return $found;
            }

            foreach ($this->products->getList()->getItems() as $item) {
                echo $item::class;
            }
        }

        return null;
    }

    public function nullsafe(?Product $product, ?ProductRepositoryInterface $repository): void
    {
        foreach ([1] as $id) {
            $product?->load($id);
            $repository?->getById($id);
        }
    }
}
