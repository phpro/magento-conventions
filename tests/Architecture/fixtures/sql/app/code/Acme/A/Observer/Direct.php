<?php
namespace Acme\A\Observer;
use Magento\Framework\App\ResourceConnection;
class Direct { public function __construct(private ResourceConnection $r) {} }
