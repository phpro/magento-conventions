<?php
declare(strict_types=1);

namespace Magento\Framework\Model;

abstract class AbstractModel
{
    public function load(int $id): self
    {
        return $this;
    }

    public function save(): self
    {
        return $this;
    }

    public function delete(): self
    {
        return $this;
    }

    public function getId(): int
    {
        return 1;
    }
}
