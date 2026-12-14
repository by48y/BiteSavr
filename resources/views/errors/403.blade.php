<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Akses Ditolak | BiteSavr</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@700;800&family=Inter:wght@400;500&display=swap" rel="stylesheet">
    @vite('resources/css/pages/errors.css')
</head>

<body>
    <a class="bs-skip-link" href="#main">Lewati ke konten utama</a>
    <main id="main">
        <h1>403</h1>
        <h2>Akses Ditolak</h2>
        <p>{{ $exception->getMessage() ?: 'Anda tidak memiliki izin untuk mengakses halaman ini.' }}</p>
        <a href="/">← Kembali ke Beranda</a>
    </main>
</body>

</html>
