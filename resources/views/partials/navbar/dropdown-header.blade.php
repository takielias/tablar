{{-- dropdown-item gives it the indent of its level, disabled keeps the arrow keys off it. --}}
<div class="dropdown-item disabled dropdown-header {{ $item['class'] ?? '' }}" style="--tblr-disabled-color: var(--tblr-secondary); --tblr-dropdown-link-disabled-color: var(--tblr-secondary)" @isset($item['id']) id="{{ $item['id'] }}" @endisset>
    {{ $navbarItemHelper->headerText($item) }}
</div>
