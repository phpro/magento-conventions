<?php
namespace Acme\A\Plugin;
class Raw { public function afterX() { return $this->db->query("SELECT id FROM sales_order"); } }
