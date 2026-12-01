<?php
/**
 * File docblock without a reason.
 */
namespace Acme\A\Model;

/**
 * This class replaces the core category.
 *
 * @preference-reason adds a method a plugin needs
 */
#[Foo]
final class TaggedWithAttribute
{
    public function extra() { return 1; }
}
