<?php
namespace Acme\A\Plugin;
class Save {
    /** @around-reason replaces the save */
    public function aroundOk($s, callable $proceed) { return 1; }
    public function aroundBad($s, callable $proceed) { return $proceed(); }
    /** no reason tag here */
    public function aroundWorse($s, callable $proceed) { return $proceed(); }
    /** @around-reason */
    public function aroundEmptyReason($s, callable $proceed) { return $proceed(); }
    /**
     * @around-reason replaces the save
     */
    #[Foo]
    final public function aroundModifiersOk($s, callable $proceed) { return 1; }
    public function afterFine($s, $r) { return $r; }
}
