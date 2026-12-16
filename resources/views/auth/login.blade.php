<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Login | BiteSavr</title>
    <link rel="icon" type="image/png" href="{{ asset('images/bitesavr-mark.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/pages/login.css', 'resources/js/app.js'])
</head>

<body>
    <a class="bs-skip-link" href="#main">Lewati ke formulir masuk</a>
    <main class="box" id="main">
        <div class="logo bs-brand-lockup"><img class="bs-brand-mark" src="{{ asset('images/bitesavr-mark.png') }}" alt=""><span>Bite<b>Savr</b></span></div>
        <p class="sub">Surplus food marketplace Pekanbaru</p>
        <h1>Masuk ke Dashboard</h1>

        <x-page-feedback />

        <form method="POST" action="{{ route('login.post') }}">
            @csrf
            <div class="field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus
                    placeholder="admin@bitesavr.id">
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required placeholder="••••••••">
            </div>
            <div class="remember">
                <input type="checkbox" id="remember" name="remember">
                <label for="remember" style="margin:0">Ingat saya</label>
            </div>
            <x-button type="submit" class="btn-main" loading-text="Memeriksa akun…">Masuk</x-button>
        </form>

        <div class="divider">atau</div>

        <a href="{{ route('auth.google') }}" class="btn-google">
            <svg viewBox="0 0 48 48" aria-hidden="true" focusable="false">
                <path fill="#EA4335"
                    d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z" />
                <path fill="#4285F4"
                    d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z" />
                <path fill="#FBBC05"
                    d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z" />
                <path fill="#34A853"
                    d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.18 1.48-4.97 2.31-8.16 2.31-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z" />
                <path fill="none" d="M0 0h48v48H0z" />
            </svg>
            Masuk dengan Google
        </a>

        <div class="back">
            <a href="/">← Kembali ke Beranda</a>
        </main>
    </div>
</body>

</html>
