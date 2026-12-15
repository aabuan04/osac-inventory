@php $logo = file_exists(public_path('images/da-logo.png')); @endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign In | AMAD OSAC Inventory System</title>
    <link href="{{ asset('backend') }}/css/styles.css" rel="stylesheet">
    <link href="{{ asset('css/amad.css') }}?v=16" rel="stylesheet">
    <style>
        .login{min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;background:linear-gradient(135deg,#e7f0e2,#fff8e4)}
        .login .card{width:100%;max-width:430px;border:0;border-top:4px solid var(--gold);padding:18px;border-radius:20px;box-shadow:0 20px 50px rgba(20,60,30,.16)}
        .login .amad-logo{width:96px;height:96px;margin:0 auto 16px}
        .login .amad-logo-text{font-size:1.2rem}
        .login .form-control{height:46px}
    </style>
</head>
<body>
    <div class="login">
        <div class="card">
            <div class="card-body">
                <div class="text-center mb-4">
                    @if ($logo)
                        <img src="{{ asset('images/da-logo.png') }}" alt="AMAD logo" class="amad-logo d-block">
                    @else
                        <div class="amad-logo amad-logo-text">AMAD</div>
                    @endif
                    <h4 class="mb-1">OSAC Inventory System</h4>
                    <div class="text-muted small">Agribusiness and Marketing Assistance Division</div>
                </div>

                @if (session('status'))
                    <div class="alert alert-success">{{ session('status') }}</div>
                @endif
                @if ($errors->any())
                    <div class="alert alert-danger">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ route('login') }}">
                    @csrf
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" name="email" id="email" class="form-control" value="{{ old('email') }}" required autofocus>
                    </div>
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" name="password" id="password" class="form-control" required>
                    </div>
                    <div class="form-check mb-3">
                        <input type="checkbox" name="remember" id="remember" class="form-check-input">
                        <label for="remember" class="form-check-label">Remember me</label>
                    </div>
                    <button type="submit" class="btn btn-success btn-block py-2">Sign In</button>
                    <div class="text-center mt-3"><a href="{{ route('password.request') }}" class="small">Forgot password? (admin only)</a></div>
                </form>
            </div>
        </div>
    </div>
    <script src="{{ asset('js/form-validation.js') }}?v=2"></script>
</body>
</html>
