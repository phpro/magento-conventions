<?php
namespace Acme\A\Model;
use Magento\Catalog\Model\Product as Base;
class Product extends Base
{
    public function __construct() {}
    public function getName() { return 'rewritten'; }
}
