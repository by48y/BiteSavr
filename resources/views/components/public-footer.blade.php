<footer class="bs-footer">
    <div class="wrap bs-footer__wrap">
        <div class="bs-footer__main">
            <div class="bs-footer__brand">
                <a class="bs-footer__wordmark" href="{{ url('/') }}" aria-label="BiteSavr, kembali ke beranda">
                    <span class="bs-footer__mark" aria-hidden="true"><img src="{{ asset('images/bitesavr-mark.png') }}" alt=""></span>
                    <span>Bite<span>Savr</span></span>
                </a>
                <p>Selamatkan makanan berlebih, temukan rasa baru, dan nikmati harga yang lebih bersahabat.</p>
                <span class="bs-footer__place"><span aria-hidden="true">⌖</span> Dibuat dengan semangat lokal di Pekanbaru</span>
            </div>

            <nav class="bs-footer__links" aria-label="Jelajahi BiteSavr">
                <h2>Jelajahi</h2>
                <a href="{{ route('katalog') }}">Lihat semua deal <span aria-hidden="true">↗</span></a>
                <a href="{{ url('/') }}#bagstory">Kenapa BiteSavr?</a>
                @auth
                    @if(auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}">Panel admin</a>
                    @elseif(auth()->user()->isMitra())
                        <a href="{{ route('mitra.dashboard') }}">Dashboard mitra</a>
                    @else
                        <a href="{{ route('pesanan.index') }}">Pesanan saya</a>
                    @endif
                @else
                    <a href="{{ route('login') }}">Masuk ke akun</a>
                @endauth
            </nav>

            <div class="bs-footer__partner">
                <span class="bs-footer__eyebrow">Untuk hotel &amp; restoran</span>
                <h2>Punya makanan berlebih hari ini?</h2>
                <p>Ubah surplus jadi kesempatan. Jangkau pelanggan baru sambil mengurangi makanan terbuang.</p>
                <a class="bs-footer__cta" href="{{ route('login') }}">Mulai jadi mitra <span aria-hidden="true">→</span></a>
            </div>
        </div>

        <div class="bs-footer__bottom">
            <span>© {{ now()->year }} BiteSavr. Makanan baik, dampak baik.</span>
            <a href="#nav">Kembali ke atas <span aria-hidden="true">↑</span></a>
        </div>
    </div>
</footer>
