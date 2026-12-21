<?php
declare(strict_types=1);

namespace Acme\Fixture\LoadInLoop;

class Allowed
{
    public function __construct(
        private ProductRepositoryInterface $products,
        private Registry $registry,
        private ProductCollection $collection,
    ) {
    }

    /** @param list<int> $ids */
    public function outsideLoop(array $ids, Product $product): void
    {
        $product->load(1);
        $this->products->getById(1);
        $this->collection->load();

        foreach ($this->collection->getItems() as $item) {
            echo $item::class;
        }

        foreach ($this->products->getList()->getItems() as $item) {
            echo $item::class;
        }
    }

    /** @param list<int> $ids */
    public function insideLoopButNotAFetch(array $ids, Product $product): void
    {
        foreach ($ids as $id) {
            $this->registry->get('key');
            $product->getId();
            $this->collection->getSize();
        }
    }

    /** @param list<int> $ids */
    public function closureAndArrowFunction(array $ids): void
    {
        foreach ($ids as $id) {
            $deferred = function () use ($id): void {
                $this->products->getById($id);
            };
            $arrow = fn (): Product => $this->products->getById($id);
        }
    }

    public function loopCondition(): void
    {
        while ($this->collection->load()->getSize() > 0) {
            break;
        }
    }
}
