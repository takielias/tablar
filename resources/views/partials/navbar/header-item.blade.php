{{-- A wide bar at the top has no room for headings, so there they only show in the phone menu. --}}
<li class="nav-item subheader px-2 px-lg-3 pt-3 pb-1 {{ $item['class'] ?? '' }} @unless(in_array(config('tablar.layout'), ['fluid-vertical', 'combo', 'vertical', 'vertical-right', 'vertical-transparent'])) d-md-none @endunless" @isset($item['id']) id="{{ $item['id'] }}" @endisset>
    {{ $navbarItemHelper->headerText($item) }}
</li>
