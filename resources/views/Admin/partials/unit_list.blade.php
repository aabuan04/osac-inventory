@php
    // Common units plus every unit already used in the system. A box using this list can still be typed freely (for example "bottle (500 ml)").
    $unitChoices = collect(['bottle', 'pack', 'piece', 'sachet', 'box', 'can', 'jar', 'pouch', 'sack', 'bag', 'kg', 'g', 'liter', 'ml', 'dozen', 'bundle', 'tray', 'set', 'tube', 'bar'])
        ->merge(\App\Models\Product::withTrashed()->whereNotNull('unit')->where('unit', '!=', '')->distinct()->pluck('unit'))
        ->map(function ($u) { return trim($u); })
        ->filter()
        ->unique(function ($u) { return strtolower($u); })
        ->sort(function ($a, $b) { return strcasecmp($a, $b); })
        ->values();
@endphp
<datalist id="unitList">
    @foreach ($unitChoices as $u)
        <option value="{{ $u }}"></option>
    @endforeach
</datalist>
