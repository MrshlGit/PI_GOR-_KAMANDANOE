<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lupa Kata Sandi · GOR Kamandanoe</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Lato:wght@700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
</head>
<body>
<div class="auth">

    @include('auth_side')

    <main class="auth-main">
        <div class="card">

            <h1>Lupa Kata Sandi?</h1>
            <p class="sub">Masukkan email yang terdaftar di akunmu. Kami akan mengirim tautan untuk membuat kata sandi baru.</p>

            @if (session('status'))
                <div class="alert alert-ok"><p>{{ session('status') }}</p></div>
            @endif
            @if (session('demo_link'))
                <div class="alert alert-ok">
                    <p><a href="{{ session('demo_link') }}" style="font-weight:700">Buat kata sandi baru &rarr;</a></p>
                </div>
            @endif
            @if ($errors->any())
                <div class="alert alert-err">
                    @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('password.email') }}">
                @csrf

                <div class="field">
                    <label for="email">Email</label>
                    <div class="input-wrap">
                        <svg class="ic"><use href="#i-mail"/></svg>
                        <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" required autofocus>
                    </div>
                </div>

                <button type="submit" class="button">Kirim Tautan Reset →</button>
            </form>

            <p class="switch"><a href="{{ route('login') }}">&larr; Kembali ke login</a></p>
        </div>
    </main>

</div>
</body>
</html>