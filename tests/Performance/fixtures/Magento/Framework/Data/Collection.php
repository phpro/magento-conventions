<?php
declare(strict_types=1);

namespace Magento\Framework\Data;

class Collection
{
    public function load(): self
    {
        return $this;
    }

    /** @return list<object> */
    public function getItems(): array
    {
        return [];
    }

    public function getSize(): int
    {
        return 0;
    }
}
