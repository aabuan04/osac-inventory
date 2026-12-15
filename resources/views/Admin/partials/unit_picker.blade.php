@php
    $unitName = $unitName ?? '';
    $unitValue = (string) ($unitValue ?? '');
    $unitField = $unitField ?? null;
    $unitDataName = $unitDataName ?? null;
    $unitId = $unitId ?? null;
    $unitLabel = $unitLabel ?? 'Unit of Measure';
    $unitRequired = $unitRequired ?? false;
    $isCustomUnit = $unitValue !== '' && !$unitChoices->contains(function ($choice) use ($unitValue) {
        return (string) $choice === $unitValue;
    });
@endphp
<div class="unit-picker" data-unit-picker data-unit-required="{{ $unitRequired ? 'true' : 'false' }}">
    <input type="hidden" @if ($unitName !== '') name="{{ $unitName }}" @endif value="{{ $unitValue }}"
        @if ($unitField) data-f="{{ $unitField }}" @endif
        @if ($unitDataName) data-name="{{ $unitDataName }}" @endif
        data-unit-value>
    <select @if ($unitId) id="{{ $unitId }}" @endif class="form-control" data-unit-select
        aria-label="{{ $unitLabel }}" @if ($unitRequired && !$isCustomUnit) required @endif>
        <option value=""></option>
        @foreach ($unitChoices as $choice)
            <option value="{{ $choice }}" {{ !$isCustomUnit && $unitValue === (string) $choice ? 'selected' : '' }}>{{ $choice }}</option>
        @endforeach
        <option value="__custom__" {{ $isCustomUnit ? 'selected' : '' }}>Other / custom</option>
    </select>
    <input type="text" class="form-control mt-1 {{ $isCustomUnit ? '' : 'd-none' }}"
        data-unit-custom value="{{ $isCustomUnit ? $unitValue : '' }}"
        placeholder="Enter a custom unit" aria-label="Custom unit"
        @if (!$isCustomUnit) disabled @endif
        @if ($unitRequired && $isCustomUnit) required @endif>
</div>
