@isset($item['label'])
    @php
        // Tabler's grey gets too light in dark mode, its "muted" stays the same.
        $color = ($item['label_color'] ?? 'primary') === 'secondary' ? 'muted' : ($item['label_color'] ?? 'primary');
        // Tabler puts nearly white text on every color. Use one that is readable.
        $textColor = match ($color) {
            'success', 'warning', 'info', 'azure', 'orange', 'yellow', 'lime', 'green', 'teal', 'cyan' => 'dark',
            'red', 'danger', 'pink' => 'white',
            default => $color.'-fg',
        };
    @endphp
    {{-- Tabler puts a badge on the corner of a nav-link. Keep this one beside the text. --}}
    <span class="badge badge-sm bg-{{ $color }} text-{{ $textColor }} text-uppercase ms-2 position-static" style="transform: none">{{ $item['label'] }}</span>
@endisset
