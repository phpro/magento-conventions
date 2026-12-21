<?php
namespace Acme\A\Plugin;
class Multi { public function afterX() { return $this->db->query("SELECT id
   FROM sales_order"); } }
