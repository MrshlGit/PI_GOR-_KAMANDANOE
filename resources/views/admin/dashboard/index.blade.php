@extends('layouts.admin')
@section('title', 'Dashboard')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin-saran-kritik.css') }}">
@endpush

@section('content')
    @php
        $pendapatan = (float) $statistik['pendapatan_bulan_ini'];
        $pendapatanTeks = $pendapatan >= 1000000
            ? 'Rp ' . number_format($pendapatan / 1000000, 1, ',', '.') . ' jt'
            : 'Rp ' . number_format($pendapatan, 0, ',', '.');
        $kartu = [
            ['Total Pengguna', $statistik['total_pengguna'], 'users', true],
            ['Turnamen Aktif', $statistik['turnamen_aktif'], 'trophy', true],
            ['Pendapatan Bulan Ini', $pendapatanTeks, 'act', false],
            ['Pemesanan Baru', $statistik['pemesanan_baru'], 'cart', true],
        ];
        $periode = ['hari' => 'Hari', 'minggu' => 'Minggu', 'bulan' => 'Bulan', 'tahun' => 'Tahun'];
    @endphp

    <div class="top">
        <button class="burger" id="burger" aria-label="Menu"><svg class="ic">
                <use href="#i-menu" />
            </svg></button>
        <div class="judul">
            <h1>Dashboard</h1>
        </div>
    </div>

    {{-- Ringkasan angka, grafik booking, kalender, daftar booking, dan status lapangan. --}}
    <div class="dashboard-grid">
        <section class="stats dashboard-stats">
            @foreach ($kartu as [$label, $nilai, $ikon, $hitung])
                <div class="box stat">
                    <div class="h">{{ $label }} <span class="ico"><svg class="ic">
                                <use href="#i-{{ $ikon }}" />
                            </svg></span></div>
                    <strong @if ($hitung) data-count="{{ $nilai }}" @endif>{{ $nilai }}</strong>
                </div>
            @endforeach
        </section>

        <section class="box dashboard-chart" id="grafik" data-url="{{ route('admin.grafik') }}"
            data-awal="{{ json_encode($grafik) }}">
            <div class="box-h">
                <div>
                    <h2>Grafik Jumlah Booking</h2>
                    <small class="muted" id="grafik-ket"></small>
                </div>
                <div class="tabs" role="tablist">
                    @foreach ($periode as $kode => $nama)
                        <button type="button" data-periode="{{ $kode }}" @class(['on' => $kode === 'hari'])>
                        {{ $nama }}</button>
                    @endforeach
                </div>
            </div>

            <div class="chart" id="grafik-area"></div>
        </section>

        <section class="box dashboard-calendar" id="admin-calendar" aria-label="Kalender">
            <div class="calendar-month">
                <button type="button" data-calendar-prev aria-label="Bulan sebelumnya">‹</button>
                <strong data-calendar-month aria-live="polite"></strong>
                <button type="button" data-calendar-next aria-label="Bulan berikutnya">›</button>
            </div>
            <div class="calendar-weekdays" aria-hidden="true">
                <span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span>
                <span>Jum</span><span>Sab</span><span>Min</span>
            </div>
            <div class="calendar-days" data-calendar-days role="group"></div>
        </section>

        <section class="box dashboard-bookings">
            <div class="box-h">
                <h2>Riwayat Pemesanan Terbaru</h2>
                <a href="#">Lihat Semua</a>
            </div>
            <div class="scroll">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>NAMA</th>
                            <th>LAPANGAN</th>
                            <th>TANGGAL</th>
                            <th>STATUS</th>
                        </tr>
                    </thead>
                    <tbody id="tbody">
                        @forelse ($booking as $b)
                            @php
                                $status = strtolower($b->status_booking);
                                $kelas = match ($status) {
                                    'lunas' => 'ok',
                                    'menunggu' => 'wait',
                                    default => '',
                                };
                            @endphp
                            <tr>
                                <td><b>{{ $b->nama_pemesan ?: ($b->user?->username ?? 'User #' . $b->id_user) }}</b></td>
                                <td>{{ $b->lapangan->nama_lapangan ?? $b->id_lapangan }}</td>
                                <td>
                                    {{ $b->tgl_main->format('d M Y') }}
                                    <small>{{ substr($b->jam_mulai, 0, 5) }}</small>
                                </td>
                                <td><span class="pill {{ $kelas }}">{{ $b->status_booking }}</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4">Belum ada pemesanan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="box dashboard-courts">
            <div class="box-h">
                <h2>Status Lapangan</h2>
            </div>
            <ul class="fl">
                @forelse ($lapangan as $l)
                    <li>
                        <span class="ico"><svg class="ic">
                                <use href="#i-pin" />
                            </svg></span>
                        {{ $l->nama_lapangan }}
                        <span class="pill {{ $l->dipakai ? 'busy' : 'ok' }}">
                        {{ $l->dipakai ?  'Dipakai' : 'Tersedia' }}</span>
                    </li>
                @empty
                    <li>Belum ada data lapangan.</li>
                @endforelse
            </ul>
        </section>
    </div>

    @php
        $showAllFeedback = $tampilkanSemuaSaranKritik ?? false;
    @endphp
    <section class="box feedback-panel" aria-labelledby="dashboard-feedback-panel-title">
        <div class="box-h feedback-panel-heading">
            <div class="feedback-panel-title">
                <h2 id="dashboard-feedback-panel-title">
                    {{ $showAllFeedback ? 'Semua Saran & Kritik' : 'Saran & Kritik Terbaru' }}
                </h2>
            </div>
            <div class="feedback-panel-actions">
                @if ($showAllFeedback)
                    <div class="feedback-count"
                        aria-label="{{ number_format($jumlahSaranKritik, 0, ',', '.') }} masukan diterima">
                        <strong>{{ number_format($jumlahSaranKritik, 0, ',', '.') }}</strong>
                        <span>masukan diterima</span>
                    </div>
                    <a class="btn feedback-view-all" href="{{ route('admin.dashboard') }}">Kembali ke Dashboard</a>
                @else
                    <a class="btn kuning feedback-view-all" href="{{ route('admin.saran-kritik.index') }}">Lihat Semua</a>
                @endif
            </div>
        </div>

        <div class="feedback-grid">
            @forelse ($saranKritik as $saran)
                @php
                    $pengirim = $saran->nama ?: ($saran->user?->username ?? 'Pengguna tidak diketahui');
                    $isiSingkat = \Illuminate\Support\Str::limit($saran->isi, 180);
                    $isiPanjang = \Illuminate\Support\Str::length($saran->isi) > 180;
                @endphp
                <article class="feedback-card">
                    <div class="feedback-card-heading">
                        <span class="feedback-type-icon" aria-hidden="true">
                            <svg class="ic">
                                <use href="#i-message" />
                            </svg>
                        </span>
                        <span>Saran &amp; Kritik</span>
                    </div>
                    <div class="feedback-card-body">
                        <p class="feedback-message">{{ $isiSingkat }}</p>
                        @if ($isiPanjang)
                            <details class="feedback-more">
                                <summary>Lihat selengkapnya</summary>
                                <p class="feedback-message">{{ $saran->isi }}</p>
                            </details>
                        @endif
                    </div>
                    <footer class="feedback-card-footer">
                        <span class="feedback-avatar" aria-hidden="true">
                            {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($pengirim, 0, 1)) }}
                        </span>
                        <span class="feedback-sender">{{ $pengirim }}</span>
                        <time class="feedback-date" datetime="{{ $saran->created_at?->toIso8601String() }}">
                            <svg class="ic" aria-hidden="true">
                                <use href="#i-cal" />
                            </svg>
                            {{ $saran->created_at?->locale('id')->translatedFormat('d M Y, H:i') ?? '—' }}
                        </time>
                    </footer>
                </article>
            @empty
                <div class="feedback-empty">
                    <span class="feedback-empty-icon" aria-hidden="true">
                        <svg class="ic">
                            <use href="#i-message" />
                        </svg>
                    </span>
                    <b>Belum ada masukan</b>
                    <span>Saran atau kritik dari pengguna akan muncul di sini.</span>
                </div>
            @endforelse
        </div>

        @if ($showAllFeedback && $saranKritik->hasPages())
            <div class="feedback-pagination">{{ $saranKritik->links() }}</div>
        @endif
    </section>
@endsection

@push('scripts')
    {{-- Grafik booking, animasi angka, dan kalender hanya digunakan dashboard. --}}
    <script src="{{ asset('js/admin-dashboard.js') }}" data-admin-page-script defer></script>
@endpush