@extends('layouts.admin')
@section('title', 'Dashboard Admin | BiteSavr')
@section('content')

<div class="ph">
    <div>
        <h1>Selamat datang, {{ auth()->user()->display_name }}</h1>
        <p>Panel administrasi BiteSavr — kelola mitra, pengguna, produk, dan transaksi.</p>
    </div>
    <div class="row">
        <x-button href="{{ route('admin.mitra.create') }}" variant="accent">+ Tambah Mitra</x-button>
    </div>
</div>

<x-card class="card">
    <h2 style="margin-bottom:14px">Tren Transaksi</h2>
    <form method="GET" action="{{ route('admin.dashboard') }}" class="admin-trend-filter">
        <div>
            <label for="start_date">Dari tanggal</label>
            <input id="start_date" name="start_date" type="date" value="{{ $startDate->toDateString() }}" required>
        </div>
        <div>
            <label for="end_date">Sampai tanggal</label>
            <input id="end_date" name="end_date" type="date" value="{{ $endDate->toDateString() }}" required>
        </div>
        <x-button type="submit" variant="secondary">Terapkan</x-button>
    </form>
    <div class="admin-trend-chart" role="img" aria-label="Grafik jumlah transaksi harian">
        @foreach ($trendData as $point)
            <div class="admin-trend-chart__day" data-trend-date="{{ $point['date'] }}">
                <span>{{ $point['total'] }}</span>
                <i style="height: {{ $point['height'] }}%"></i>
                <small>{{ $point['date'] }}</small>
            </div>
        @endforeach
    </div>
</x-card>

{{-- KPI Cards --}}
<x-card class="card">
    <div class="g g4" style="gap:0">
        <div class="kpi" style="padding:4px 18px 4px 0">
            <span class="l">Total Mitra</span>
            <span class="v">{{ $stats['total_mitra'] }}</span>
            <span class="d up">{{ $stats['mitra_verified'] }} terverifikasi</span>
        </div>
        <div class="kpi" style="padding:4px 18px;border-left:1px solid var(--line)">
            <span class="l">Total Pengguna</span>
            <span class="v">{{ number_format($stats['total_user']) }}</span>
            <span class="d">Pelanggan terdaftar</span>
        </div>
        <div class="kpi" style="padding:4px 18px;border-left:1px solid var(--line)">
            <span class="l">Produk Tersedia</span>
            <span class="v">{{ $stats['total_produk'] }}</span>
            <span class="d">Aktif di katalog</span>
        </div>
        <div class="kpi" style="padding:4px 18px;border-left:1px solid var(--line)">
            <span class="l">Total Pendapatan</span>
            <span class="v">Rp{{ number_format($stats['total_pendapatan'], 0, ',', '.') }}</span>
            <span class="d up">{{ $stats['transaksi_hari_ini'] }} transaksi hari ini</span>
        </div>
    </div>
</x-card>

<div class="g g12">
    {{-- Mitra Terbaru --}}
    <x-card class="card">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px">
            <h2>Mitra Terbaru</h2>
            <a href="{{ route('admin.mitra.index') }}" style="font-size:13px;color:var(--acc)">Lihat semua →</a>
        </div>
        <ul class="list">
            @forelse($recentMitra as $m)
            <li>
                <span class="av">{{ strtoupper(substr($m->nama_usaha, 0, 2)) }}</span>
                <div class="grow">
                    <b>{{ $m->nama_usaha }}</b>
                    <span>{{ $m->kategori ?? 'Mitra' }} · {{ $m->products_count ?? 0 }} produk</span>
                </div>
                <x-badge :variant="match ($m->status_verifikasi) {
                    'verified' => 'success',
                    'rejected' => 'danger',
                    default => 'warning',
                }">{{ $m->status_label }}</x-badge>
            </li>
            @empty
            <li><x-alert type="info">Belum ada mitra yang terdaftar.</x-alert></li>
            @endforelse
        </ul>
    </x-card>

    {{-- Transaksi Terbaru --}}
    <x-card class="card">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px">
            <h2>Transaksi Terbaru</h2>
            <a href="{{ route('admin.transactions.index') }}" style="font-size:13px;color:var(--acc)">Lihat semua →</a>
        </div>
        <div class="tw" role="region" aria-label="Transaksi terbaru" tabindex="0">
            <table>
                <caption class="bs-sr-only">Transaksi terbaru</caption>
                <thead>
                    <tr>
                        <th scope="col">Kode</th>
                        <th scope="col">Pelanggan</th>
                        <th scope="col">Produk</th>
                        <th scope="col">Total</th>
                        <th scope="col">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentTransactions as $t)
                    <tr>
                        <td><code>{{ $t->kode_transaksi }}</code></td>
                        <td>{{ $t->user?->display_name ?? '-' }}</td>
                        <td>{{ $t->product?->nama_produk ?? '-' }}</td>
                        <td class="num">Rp{{ number_format($t->total_harga, 0, ',', '.') }}</td>
                        <td>
                            <x-badge :variant="match ($t->status_bayar) {
                                'paid' => 'success',
                                'failed' => 'danger',
                                'expired' => 'neutral',
                                default => 'warning',
                            }">{{ $t->status_bayar_label }}</x-badge>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="5"><x-alert type="info">Belum ada transaksi terbaru.</x-alert></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>
</div>

@endsection
