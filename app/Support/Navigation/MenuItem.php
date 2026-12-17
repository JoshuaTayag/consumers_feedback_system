<?php

namespace App\Support\Navigation;

use App\Models\User;

/** One link in the main menu and on the home page. No permissions means any logged-in user. */
final class MenuItem
{
    /** @param  array<int, string>  $permissions */
    public function __construct(
        public readonly string $label,
        public readonly string $routeName,
        public readonly array $permissions = [],
        public readonly string $icon = 'fa-circle',
        public readonly string $description = '',
    ) {
    }

    public function url(): string
    {
        return route($this->routeName);
    }

    public function isVisibleTo(User $user): bool
    {
        return $this->permissions === [] || $user->canAny($this->permissions);
    }

    public function isCurrent(): bool
    {
        return request()->routeIs($this->routeName);
    }
}
