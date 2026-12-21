<?php
namespace Acme\B\Plugin;
/** reads ResourceConnection in a comment only */
class NoSql { /** @around-reason replaces the lookup */ public function aroundLoad($s, callable $proceed) { return 1; } }
