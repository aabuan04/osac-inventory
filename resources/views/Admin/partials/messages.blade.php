@if (session('success'))
    <div class="alert alert-success no-print">{{ session('success') }}</div>
@endif
@foreach (session('warnings', []) as $warning)
    <div class="alert alert-warning no-print"><i class="fas fa-exclamation-triangle mr-1"></i> {{ $warning }}</div>
@endforeach
@if ($errors->any())
    <div class="alert alert-danger no-print">
        @foreach ($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif
