@php
    // Common units plus every unit already used in the system. A box using this list can still be typed freely (for example "bottle (500 ml)").
    $unitChoices = collect([
        'box', 'boxes',
        'pack', 'packs',
        'piece', 'pieces', 'pcs',
        'bottle', 'bottles',
        'liter', 'liters', 'milliliter', 'milliliters', 'ml',
        'kilogram', 'kilograms', 'kg',
        'gram', 'grams', 'g',
        'sachet', 'sachets',
        'can', 'cans',
        'jar', 'jars',
        'pouch', 'pouches',
        'sack', 'sacks',
        'bag', 'bags',
        'dozen', 'bundle', 'bundles',
        'tray', 'trays', 'set', 'sets',
        'tube', 'tubes', 'bar', 'bars',
        'roll', 'rolls', 'carton', 'cartons',
        'crate', 'crates', 'pair', 'pairs',
        'bunch', 'bunches', 'bale', 'bales',
    ])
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
