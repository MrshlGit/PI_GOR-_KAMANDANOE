@extends('layouts.admin')
@section('title', 'Laporan Keuangan')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-laporan-keuangan.css') }}">
@endpush

@section('content')
    <div class="top">
        <button class="burger" id="burger" aria-label="Menu"><svg class="ic"><use href="#i-menu"/></svg></button>
        <div class="judul">
            <h1>Laporan Keuangan</h1>
        </div>
    </div>

    {{-- Filter periode dan grafik penjualan lapangan, makanan, dan alat. --}}
    <section class="box finance-chart" aria-labelledby="finance-chart-title">
        <div class="box-h">
            <div>
                <h2 id="finance-chart-title">Grafik Penjualan</h2>
            </div>
            <form method="GET" action="{{ route('admin.laporan-keuangan.index') }}" class="finance-period-form">
                <label for="periode">Tampilkan</label>
                <select id="periode" name="periode">
                    <option value="hari" @selected($periode === 'hari')>Per hari</option>
                    <option value="bulan" @selected($periode === 'bulan')>Per bulan</option>
                    <option value="tahun" @selected($periode === 'tahun')>Per tahun</option>
                </select>
                <button class="btn kuning" type="submit">Terapkan</button>
            </form>
        </div>
        <div id="finance-chart" class="finance-chart-content" data-chart='@json($grafik)'></div>
    </section>

    <div class="finance-insights">
        
        {{-- Ringkasan pelanggan dan komposisi kategori penjualan. --}}
        <section class="box finance-top-customers" aria-labelledby="top-customers-title">
            <div class="box-h">
                <div>
                    <h2 id="top-customers-title">Top 5 Akun</h2>
                </div>
            </div>
            <div class="scroll">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>PERINGKAT</th>
                            <th>AKUN</th>
                            <th class="kanan">TOTAL TRANSAKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($topPelanggan as $index => $pelanggan)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td><b>{{ $pelanggan['username'] }}</b></td>
                                <td class="kanan">Rp {{ number_format($pelanggan['total'], 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3">Belum ada transaksi terbayar.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="box finance-sales-mix" aria-labelledby="sales-mix-title">
            <div class="box-h">
                <div>
                    <h2 id="sales-mix-title">Penjualan Terbesar</h2>
                </div>
            </div>
            <div id="finance-donut" class="finance-donut-layout" data-chart='@json($kategoriPenjualan)'>
                <div class="finance-donut" role="img" aria-label="Komposisi penjualan"></div>
                <ul class="finance-donut-legend"></ul>
            </div>
        </section>

        <section class="box finance-top-items" aria-labelledby="top-food-title">
            <div class="box-h">
                <h2 id="top-food-title">Top 5 Makanan Terlaris</h2>
            </div>
            <div class="scroll">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>PERINGKAT</th>
                            <th>MAKANAN</th>
                            <th class="kanan">JUMLAH DIPESAN</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($topMakanan as $index => $item)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td><b>{{ $item['nama'] }}</b></td>
                                <td class="kanan">{{ number_format($item['jumlah'], 0, ',', '.') }} {{ $item['satuan'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3">Belum ada makanan terjual.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="box finance-top-items" aria-labelledby="top-equipment-title">
            <div class="box-h">
                <h2 id="top-equipment-title">Top 5 Alat Paling Disewa</h2>
            </div>
            <div class="scroll">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>PERINGKAT</th>
                            <th>ALAT</th>
                            <th class="kanan">JUMLAH DISEWA</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($topAlat as $index => $item)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td><b>{{ $item['nama'] }}</b></td>
                                <td class="kanan">{{ number_format($item['jumlah'], 0, ',', '.') }} {{ $item['satuan'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3">Belum ada alat disewa.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin-laporan-keuangan.js') }}" data-admin-page-script defer></script>
@endpush
