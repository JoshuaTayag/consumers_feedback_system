<?php

namespace App\Support\Navigation;

/** A titled group of links inside a menu section (title null = no heading). */
final class MenuGroup
{
    /** @param  array<int, MenuItem>  $items */
    public function __construct(
        public readonly ?string $title,
        public readonly array $items,
    ) {
    }
}
