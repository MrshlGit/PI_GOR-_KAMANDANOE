@extends('layouts.admin')
@section('title', 'Pemesanan')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-pemesanan.css') }}">
@endpush

@section('content')
    <div class="top">
        <button class="burger" id="burger" aria-label="Menu"><svg class="ic"><use href="#i-menu"/></svg></button>
        <div class="judul">
            <h1>Pemesanan</h1>
            <p>Ringkasan seluruh pemesanan lapangan, konsumsi, dan alat.</p>
        </div>
    </div>

    <section class="box order-dashboard-summary">
        <div class="box-h">
            <div>
                <h2>Ringkasan Semua Pemesanan</h2>
                <p>Jumlah data pemesanan berdasarkan kategori.</p>
            </div>
        </div>
        <div class="scroll">
            <table class="tbl">
                <thead>
                    <tr>
                        <th>KATEGORI</th>
                        <th>JUMLAH PESANAN</th>
                        <th class="kanan">KELOLA</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Pemesanan Lapangan</td>
                        <td>{{ number_format($jumlahPemesanan['lapangan'], 0, ',', '.') }}</td>
                        <td class="kanan"><a class="btn kuning" href="{{ route('admin.lapangan.index') }}">Buka</a></td>
                    </tr>
                    <tr>
                        <td>Pemesanan Konsumsi</td>
                        <td>{{ number_format($jumlahPemesanan['makanan'], 0, ',', '.') }}</td>
                        <td class="kanan"><a class="btn kuning" href="{{ route('admin.pemesanan.katalog.index', 'makanan') }}">Buka</a></td>
                    </tr>
                    <tr>
                        <td>Persewaan Alat</td>
                        <td>{{ number_format($jumlahPemesanan['alat'], 0, ',', '.') }}</td>
                        <td class="kanan"><a class="btn kuning" href="{{ route('admin.pemesanan.katalog.index', 'alat') }}">Buka</a></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
@endsection
