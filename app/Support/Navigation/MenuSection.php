<?php

namespace App\Support\Navigation;

/** A top-level menu entry: a dropdown of groups, or (isLink) a plain link to its only item. */
final class MenuSection
{
    /** @param  array<int, MenuGroup>  $groups */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string $icon,
        public readonly array $groups,
        public readonly bool $isLink = false,
    ) {
    }

    /** @return array<int, MenuItem> */
    public function items(): array
    {
        return array_merge(...array_map(fn (MenuGroup $group) => $group->items, $this->groups));
    }

    public function isDirectLink(): bool
    {
        return $this->isLink && count($this->items()) === 1;
    }

    public function isCurrent(): bool
    {
        foreach ($this->items() as $item) {
            if ($item->isCurrent()) {
                return true;
            }
        }

        return false;
    }
}
