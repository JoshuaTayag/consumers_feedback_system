{{-- Main menu: built by App\Support\Navigation\MainMenu, showing only what the user can open. --}}
<ul class="navbar-nav me-auto main-menu">
  @foreach (\App\Support\Navigation\MainMenu::sectionsFor(auth()->user()) as $menuSection)
    @if ($menuSection->isDirectLink())
      @php($menuItem = $menuSection->items()[0])
      <li class="nav-item">
        <a class="nav-link text-uppercase @if ($menuSection->isCurrent()) active fw-semibold @endif" href="{{ $menuItem->url() }}" @if ($menuSection->isCurrent()) aria-current="page" @endif>
          <i class="fas {{ $menuSection->icon }} me-1 d-xl-none d-xxl-inline"></i>{{ $menuSection->label }}
        </a>
      </li>
    @else
      <li class="nav-item dropdown">
        <a id="menu_{{ $menuSection->key }}" class="nav-link dropdown-toggle text-uppercase @if ($menuSection->isCurrent()) active fw-semibold @endif" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
          <i class="fas {{ $menuSection->icon }} me-1 d-xl-none d-xxl-inline"></i>{{ $menuSection->label }}
        </a>
        <ul class="dropdown-menu shadow-sm" aria-labelledby="menu_{{ $menuSection->key }}">
          @foreach ($menuSection->groups as $menuGroup)
            @if (! $loop->first)
              <li><hr class="dropdown-divider"></li>
            @endif
            @if ($menuGroup->title)
              <li><h6 class="dropdown-header">{{ $menuGroup->title }}</h6></li>
            @endif
            @foreach ($menuGroup->items as $menuItem)
              <li>
                <a class="dropdown-item @if ($menuItem->isCurrent()) active @endif" href="{{ $menuItem->url() }}" @if ($menuItem->isCurrent()) aria-current="page" @endif>
                  <i class="fas {{ $menuItem->icon }} fa-fw me-2 text-muted"></i>{{ $menuItem->label }}
                </a>
              </li>
            @endforeach
          @endforeach
        </ul>
      </li>
    @endif
  @endforeach
</ul>
