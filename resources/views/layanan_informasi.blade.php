@extends('layouts.dashboard')
@section('title', 'Layanan Informasi')

@section('content')
    @php
        $legenda = [
            'kosong' => 'Tersedia',
            'menunggu' => 'Menunggu',
            'terisi' => 'Terisi',
            'saya' => 'Booking saya',
            'maintenance' => 'Maintenance',
        ];

        $aturan = [
            ['ban', 'Dilarang merokok', 'Area lapangan bebas asap rokok demi kenyamanan semua pemain.'],
            ['star', 'Jaga sportivitas', 'Hormati lawan, wasit, dan sesama pengguna lapangan.'],
            ['ban', 'Dilarang mabuk', 'Dilarang membawa atau mengonsumsi minuman keras di area GOR.'],
            ['shoe', 'Wajib sepatu non-marking', 'Gunakan sepatu yang tidak meninggalkan bekas di lantai.'],
            ['clean', 'Jagalah kebersihan', 'Buang sampah pada tempatnya setelah selesai bermain.'],
            ['ban', 'Dilarang berkelahi', 'Perselisihan diselesaikan baik-baik, pelanggar bisa dikeluarkan.'],
        ];

        $ikon = [
            'ban' => '<circle cx="12" cy="12" r="9"/><path d="M5.6 5.6l12.8 12.8"/>',
            'star' => '<path d="m12 3 2.7 5.5 6 .9-4.4 4.2 1 6-5.3-2.8-5.3 2.8 1-6L3.3 9.4l6-.9z"/>',
            'shoe' => '<path d="M3 17v-3c2 0 4-1 5-3l2 2 3-1 5 3c1 .6 3 1 3 3v2H3z"/>',
            'clean' => '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/>',
        ];
    @endphp

    <link rel="stylesheet" href="{{ asset('css/layanan.css') }}">
    <link rel="stylesheet" href="{{ asset('css/boking.css') }}">

    <div class="li">

        {{-- ===== JADWAL LAPANGAN ===== --}}
        <section class="li-sec">
            <header class="li-head">
                <div>
                    <h1>Jadwal Lapangan.</h1>
                    <p>Pantau ketersediaan lapangan agar pemesananmu tidak bentrok dengan pemain lain.<br>Pilih tanggal
                        untuk melihat jadwal pada hari tersebut.</p>
                </div>
                <form method="GET" action="{{ route('layanan.index') }}" class="li-date">
                    <label>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                            stroke-linejoin="round">
                            <rect x="3" y="4" width="18" height="18" rx="2" />
                            <path d="M16 2v4M8 2v4M3 10h18" />
                        </svg>
                        <input type="date" name="tanggal" value="{{ $tanggal->toDateString() }}"
                            onchange="this.form.submit()">
                    </label>
                </form>
            </header>

            <section class="schedule-panel" aria-labelledby="schedule-title">
                <header class="schedule-header">
                    <div>
                        <h2 id="schedule-title">{{ $labelTanggal }}</h2>
                        <p>Ringkasan jadwal lapangan per jam.</p>
                        <form method="GET" action="{{ route('booking.create') }}" class="schedule-date">
                            <label for="schedule-date">Pilih tanggal</label>
                            <input type="date" name="tanggal" id="schedule-date" value="{{ $tanggal->toDateString() }}"
                                required>
                            <button type="submit">Lihat</button>
                        </form>
                    </div>
                    <label class="schedule-booking-button" for="booking-confirm-toggle">
                        Booking <span aria-hidden="true">→</span>
                    </label>
                </header>

                <div class="schedule-legend" aria-label="Keterangan status jadwal">
                    <strong>Status Jadwal</strong>
                    <span><i class="legend-color legend-color--available"></i>Tersedia</span>
                    <span><i class="legend-color legend-color--waiting"></i>Menunggu</span>
                    <span><i class="legend-color legend-color--occupied"></i>Terisi</span>
                    <span><i class="legend-color legend-color--mine"></i>Booking saya</span>
                    <span><i class="legend-color legend-color--maintenance"></i>Maintenance</span>
                </div>

                <div class="schedule-table-wrap">
                    <table class="schedule-table">
                        <thead>
                            <tr>
                                <th scope="col">Waktu</th>
                                @forelse ($lapangans as $lapangan)
                                    <th scope="col">{{ $lapangan->nama_lapangan }} ({{ $lapangan->tipe_lantai }})</th>
                                @empty
                                    <th scope="col">Belum ada lapangan aktif</th>
                                @endforelse
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($jadwal as $hour => $baris)
                                <tr>
                                    <th scope="row">
                                        {{ sprintf('%02d:00 - %02d:00', $hour, $hour + 1) }}
                                    </th>
                                    @foreach ($lapangans as $lapangan)
                                        @php
                                            $status = $baris[$lapangan->id_lapangan];
                                        @endphp
                                        <td class="schedule-cell schedule-cell--{{ $status }}">
                                            {{ $legenda[$status] }}
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

        </section>

        {{-- ===== BOOKING TERAKHIR ===== --}}
        <section class="li-sec li-last">
            <div class="li-last-head">
                <h2>Booking Terakhir</h2>
                <a href="{{ route('tagihan.index') }}">Lihat semua</a>
            </div>

            @if ($terakhir->isEmpty())
                <p class="li-empty">Kamu belum pernah melakukan pemesanan. <a href="{{ route('pilihBook_view') }}">Pesan
                        sekarang</a></p>
            @else
                @php
                    $warnaStatus = [
                        'menunggu' => 'wait',
                        'dikonfirmasi' => 'info',
                        'lunas' => 'ok',
                        'selesai' => 'mut',
                        'batal' => 'bad',
                        'dibatalkan' => 'bad',
                        'cancelled' => 'bad',
                    ];
                @endphp
                <div class="li-card">
                    <div class="li-scroll">
                        <table class="li-table li-booking">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Lapangan</th>
                                    <th>Jam</th>
                                    <th>Status</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($terakhir as $b)
                                    @php $st = strtolower((string) $b->status_booking); @endphp
                                    <tr>
                                        <td>{{ $b->tgl_main?->locale('id')->translatedFormat('j M Y') ?? '-' }}</td>
                                        <td>{{ $b->lapangan->nama_lapangan ?? 'Lapangan ' . $b->id_lapangan }}</td>
                                        <td>{{ substr((string) $b->jam_mulai, 0, 5) }} &middot; {{ max(1, (int) $b->durasi) }} jam
                                        </td>
                                        <td><span class="li-chip {{ $warnaStatus[$st] ?? 'mut' }}">{{ ucfirst($st) }}</span></td>
                                        <td>Rp {{ number_format((float) $b->total_bayar, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </section>

        {{-- ===== PERATURAN ===== --}}
        <section class="li-sec li-rules">
            <h2>Peraturan Saat Berada<br>Di Lapangan.</h2>
            <div class="li-rule-grid">
                @foreach ($aturan as [$k, $judul, $isi])
                    <article class="li-rule">
                        <span class="li-ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round">{!! $ikon[$k] !!}</svg></span>
                        <div>
                            <h3>{{ $judul }}</h3>
                            <p>{{ $isi }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

        <div class="li-banner" style="--img:url('{{ asset('img/lapangan.jpeg') }}')"><span>GOR KAMANDANOE</span></div>

        {{-- ===== SARAN & KRITIK ===== --}}
        <section class="li-sec li-saran" id="saran">
            <div class="li-saran-head">
                <h2>Saran &amp; Kritik</h2>
                <p>Sampaikan masukanmu untuk membantu kami meningkatkan layanan.</p>
            </div>

            <form method="POST" action="{{ route('layanan.saran') }}" class="li-form">
                @csrf
                <h3>Tuliskan Saran atau Kritik</h3>

                @if (session('sukses_saran'))
                    <p class="li-ok">{{ session('sukses_saran') }}</p>
                @endif
                @if ($errors->any())
                    <div class="li-err">@foreach ($errors->all() as $e)
                    <p>{{ $e }}</p>@endforeach
                    </div>
                @endif

                <label>Nama
                    <input type="text" name="nama" maxlength="100" value="{{ old('nama', auth()->user()->username) }}"
                        placeholder="Nama kamu">
                </label>
                <label>Isi Saran
                    <textarea name="isi" rows="5" maxlength="1000" placeholder="Tulis saran atau kritikmu di sini..."
                        required>{{ old('isi') }}</textarea>
                </label>
                <button type="submit">Kirim</button>
            </form>
        </section>
    </div>
@endsection