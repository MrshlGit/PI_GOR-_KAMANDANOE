<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kata Sandi Baru · GOR Kamandanoe</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Lato:wght@700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
</head>
<body>
<div class="auth">

    @include('auth_side')

    <main class="auth-main">
        <div class="card">

            <h1>Buat Kata Sandi Baru</h1>
            <p class="sub">Masukkan kata sandi baru untuk akunmu. Gunakan minimal 8 karakter.</p>

            @if ($errors->any())
                <div class="alert alert-err">
                    @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('password.update') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div class="field">
                    <label for="email">Email</label>
                    <div class="input-wrap">
                        <svg class="ic"><use href="#i-mail"/></svg>
                        <input class="input" id="email" type="email" name="email" value="{{ old('email', $email) }}" required>
                    </div>
                </div>

                <div class="field">
                    <label for="password">Kata Sandi Baru</label>
                    <div class="input-wrap">
                        <svg class="ic"><use href="#i-lock"/></svg>
                        <input class="input" id="password" type="password" name="password" placeholder="Minimal 8 karakter" required autofocus>
                        <button type="button" class="eye" onclick="lihatPassword(this)" aria-label="Tampilkan password"><svg><use href="#i-eye"/></svg></button>
                    </div>
                </div>

                <div class="field">
                    <label for="password_confirmation">Ulangi Kata Sandi Baru</label>
                    <div class="input-wrap">
                        <svg class="ic"><use href="#i-lock"/></svg>
                        <input class="input" id="password_confirmation" type="password" name="password_confirmation" placeholder="Ketik ulang kata sandi" required>
                        <button type="button" class="eye" onclick="lihatPassword(this)" aria-label="Tampilkan password"><svg><use href="#i-eye"/></svg></button>
                    </div>
                </div>

                <button type="submit" class="button">Simpan Kata Sandi →</button>
            </form>

            <p class="switch"><a href="{{ route('login') }}">&larr; Kembali ke login</a></p>
        </div>
    </main>

</div>
</body>
</html>