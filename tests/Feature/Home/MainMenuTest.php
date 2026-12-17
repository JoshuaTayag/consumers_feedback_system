<?php

namespace Tests\Feature\Home;

use App\Support\Navigation\MainMenu;
use App\Support\Navigation\MenuSection;
use Tests\Concerns\ActsAsUserWithPermissions;
use Tests\DatabaseTestCase;

class MainMenuTest extends DatabaseTestCase
{
    use ActsAsUserWithPermissions;

    private function sectionLabels(array $permissions): array
    {
        $user = $this->actingAsUserWithPermissions($permissions);

        return array_map(fn (MenuSection $section) => $section->label, MainMenu::sectionsFor($user));
    }

    public function test_without_permissions_only_the_ledger_shows(): void
    {
        $this->assertSame(['Ledger'], $this->sectionLabels([]));
    }

    public function test_sections_and_groups_appear_only_with_access(): void
    {
        $user = $this->actingAsUserWithPermissions(['lifeline-list', 'feeder-list']);
        $sections = collect(MainMenu::sectionsFor($user))->keyBy('key');

        $this->assertSame(['consumers', 'ledger', 'data_management'], $sections->keys()->all());
        $this->assertSame(['Lifeline'], array_map(fn ($group) => $group->title, $sections['consumers']->groups));
        $this->assertSame(['Distribution'], array_map(fn ($group) => $group->title, $sections['data_management']->groups));
        $this->assertSame(['Feeders'], array_map(fn ($item) => $item->label, $sections['data_management']->items()));
    }

    public function test_every_menu_link_points_to_an_existing_route(): void
    {
        $user = $this->actingAsUserWithPermissions(array_merge(...array_map(
            fn ($constant) => $constant,
            array_values((new \ReflectionClass(\App\Support\ModulePermissions::class))->getConstants())
        )));

        foreach ([...MainMenu::sectionsFor($user), MainMenu::managementFor($user)] as $section) {
            foreach ($section->items() as $item) {
                $this->assertNotEmpty($item->url(), "Menu item {$item->label} has no route.");
            }
        }

        $this->assertCount(5, MainMenu::sectionsFor($user));
    }

    public function test_the_page_menu_shows_only_permitted_links(): void
    {
        $this->actingAsUserWithPermissions(['membership-list']);

        $this->get(route('changePasswordForm'))
            ->assertOk()
            ->assertSee('menu_consumers', false)
            ->assertSee(route('membership.index'))
            ->assertDontSee('menu_warehouse', false)
            ->assertDontSee('menu_data_management', false)
            ->assertDontSee(route('indexCM'));
    }
}
