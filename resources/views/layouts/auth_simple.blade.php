@php $logo = file_exists(public_path('images/da-logo.png')); @endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') | AMAD OSAC Inventory System</title>
    <link href="{{ asset('backend') }}/css/styles.css" rel="stylesheet">
    <link href="{{ asset('css/amad.css') }}?v=16" rel="stylesheet">
    <style>
        .login{min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;background:linear-gradient(135deg,#dcebdc,#f3f8f3)}
        .login .card{width:100%;max-width:430px;border:0;padding:18px;border-radius:20px;box-shadow:0 20px 50px rgba(0,0,0,.25)}
        .login .amad-logo{width:80px;height:80px;margin:0 auto 12px}
        .login .form-control{height:46px}
    </style>
</head>
<body>
    <div class="login">
        <div class="card">
            <div class="card-body">
                <div class="text-center mb-3">
                    @if ($logo)
                        <img src="{{ asset('images/da-logo.png') }}" alt="AMAD logo" class="amad-logo d-block">
                    @endif
                    <h5 class="mb-0">OSAC Inventory System</h5>
                </div>
                @if (session('status'))
                    <div class="alert alert-success">{{ session('status') }}</div>
                @endif
                @if ($errors->any())
                    <div class="alert alert-danger">{{ $errors->first() }}</div>
                @endif
                @yield('body')
            </div>
        </div>
    </div>
    <script src="{{ asset('js/form-validation.js') }}?v=2"></script>
</body>
</html>
