@extends('layouts.admin')
@section('title', 'Manajemen Pemesanan')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-pemesanan.css') }}">
@endpush

@section('content')
    <div class="top">
        <button class="burger" id="burger" aria-label="Menu"><svg class="ic"><use href="#i-menu"/></svg></button>
        <div class="judul">
            <h1>Manajemen Pemesanan</h1>
        </div>
    </div>

    @if (session('sukses'))
        <p class="order-log-alert success" role="status">{{ session('sukses') }}</p>
    @endif
    @if (session('galat'))
        <p class="order-log-alert error" role="alert">{{ session('galat') }}</p>
    @endif

    <nav class="order-log-tabs" aria-label="Jenis log pemesanan">
        @foreach ([
            'lapangan' => 'Booking Lapangan',
            'turnamen' => 'Pengajuan Turnamen',
            'alat' => 'Sewa Alat',
            'makanan' => 'Pemesanan Makanan',
        ] as $key => $label)
            <a href="{{ route('admin.pemesanan.index', ['tab' => $key]) }}" @class(['is-active' => $tab === $key])>
                {{ $label }} <span>{{ number_format($tabCounts[$key], 0, ',', '.') }}</span>
            </a>
        @endforeach
    </nav>

    @if ($tab === 'lapangan')
    {{-- Form booking loket. --}}
    <div class="booking-overview">
        <section class="box offline-box">
            <div class="box-h">
                <h2>Input Pemesanan Offline</h2>
                <span class="offline-tag">BOOKING LOKET</span>
            </div>
            <form method="POST" action="{{ route('admin.pemesanan.store') }}" class="offline-form" id="offline-booking-form">
                @csrf
                <label>
                    <span>Nama pemesan</span>
                    <input type="text" name="nama_pemesan" value="{{ old('nama_pemesan') }}" maxlength="100" placeholder="Nama lengkap" required>
                    @error('nama_pemesan')<small class="field-error">{{ $message }}</small>@enderror
                </label>
                <label>
                    <span>Nomor HP</span>
                    <input type="tel" name="no_hp_pemesan" value="{{ old('no_hp_pemesan') }}" maxlength="20" placeholder="08xxxxxxxxxx" required>
                    @error('no_hp_pemesan')<small class="field-error">{{ $message }}</small>@enderror
                </label>
                <label>
                    <span>Lapangan</span>
                    <select name="id_lapangan" required>
                        <option value="">Pilih lapangan</option>
                        @foreach ($lapangans as $lapangan)
                            @if (strtolower((string) $lapangan->status_lapangan) !== 'nonaktif')
                                <option value="{{ $lapangan->id_lapangan }}" data-price="{{ (float) $lapangan->harga_per_jam }}" @selected(old('id_lapangan') == $lapangan->id_lapangan)>{{ $lapangan->nama_lapangan }} · Rp {{ number_format((float) $lapangan->harga_per_jam, 0, ',', '.') }}/jam</option>
                            @endif
                        @endforeach
                    </select>
                    @error('id_lapangan')<small class="field-error">{{ $message }}</small>@enderror
                </label>
                <label>
                    <span>Tanggal main</span>
                    <input type="date" name="tgl_main" value="{{ old('tgl_main', today()->toDateString()) }}" required>
                    @error('tgl_main')<small class="field-error">{{ $message }}</small>@enderror
                </label>
                <div class="offline-schedule-fields">
                    <label>
                        <span>Jam mulai</span>
                        <input type="time" name="jam_mulai" value="{{ old('jam_mulai') }}" required>
                        @error('jam_mulai')<small class="field-error">{{ $message }}</small>@enderror
                    </label>
                    <label>
                        <span>Durasi (jam)</span>
                        <input type="number" name="durasi" min="1" max="16" value="{{ old('durasi', 1) }}" required>
                        @error('durasi')<small class="field-error">{{ $message }}</small>@enderror
                    </label>
                </div>
                <div class="offline-estimate" role="status" aria-live="polite">
                    <span>Estimasi total</span>
                    <strong data-offline-estimate>Rp 0</strong>
                </div>
                <button type="submit" class="btn kuning offline-submit">Simpan Pemesanan</button>
            </form>
        </section>

    </div>

    {{-- Pencarian, filter, bukti bayar, dan aksi status booking. --}}
    <section class="box booking-list">
        <div class="box-h">
            <h2>Semua Pemesanan</h2>
        </div>
        <form method="GET" action="{{ route('admin.pemesanan.index') }}" class="booking-filters">
            <input type="hidden" name="tab" value="lapangan">
            <label class="filter-search">
                <span>Cari pemesan / kode booking</span>
                <input type="search" name="q" value="{{ $filter['q'] ?? '' }}" placeholder="Nama, nomor HP, atau kode...">
            </label>
            <label>
                <span>Status</span>
                <select name="status">
                    <option value="">Semua status</option>
                    @foreach ($statusList as $status)
                        <option value="{{ $status }}" @selected(($filter['status'] ?? '') === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                <span>Tanggal main</span>
                <input type="date" name="tanggal" value="{{ $filter['tanggal'] ?? '' }}">
            </label>
            <label>
                <span>Lapangan</span>
                <select name="id_lapangan">
                    <option value="">Semua lapangan</option>
                    @foreach ($lapangans as $lapangan)
                        <option value="{{ $lapangan->id_lapangan }}" @selected(($filter['id_lapangan'] ?? '') == $lapangan->id_lapangan)>{{ $lapangan->nama_lapangan }}</option>
                    @endforeach
                </select>
            </label>
            <div class="filter-actions">
                <button class="btn kuning" type="submit">Terapkan</button>
                <a class="btn" href="{{ route('admin.pemesanan.index', ['tab' => 'lapangan']) }}">Reset</a>
            </div>
        </form>

        <div class="scroll">
            <table class="tbl booking-table">
                <thead>
                    <tr>
                        <th>KODE</th>
                        <th>PEMESAN</th>
                        <th>LAPANGAN</th>
                        <th>JADWAL</th>
                        <th class="kanan">TOTAL</th>
                        <th>STATUS</th>
                        <th>BUKTI BAYAR</th>
                        <th class="kanan">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($bookings as $booking)
                        @php
                            $status = strtolower((string) $booking->status_booking);
                            $kelas = match ($status) {
                                'menunggu', 'menunggu_verifikasi' => 'wait',
                                'dikonfirmasi', 'lunas', 'selesai' => 'ok',
                                'batal', 'dibatalkan', 'cancelled' => 'busy',
                                default => '',
                            };
                            $labelStatus = $status === 'menunggu_verifikasi'
                                ? 'Menunggu Verifikasi'
                                : ucfirst($booking->status_booking);
                            $bukti = $booking->payment_proof;
                            $statusPembayaran = match (strtolower((string) $bukti?->status_pembayaran)) {
                                'pending' => 'Menunggu verifikasi',
                                'terverifikasi', 'approved', 'success', 'berhasil' => 'Terverifikasi',
                                default => $bukti?->status_pembayaran,
                            };
                        @endphp
                        <tr>
                            <td><span class="booking-code">{{ $booking->id_booking }}</span></td>
                            <td class="booking-customer">
                                <b>{{ $booking->nama_pemesan ?: ($booking->user?->username ?? 'User #'.$booking->id_user) }}</b>
                                @if ($booking->no_hp_pemesan)<small>{{ $booking->no_hp_pemesan }}</small>@endif
                            </td>
                            <td>{{ $booking->lapangan?->nama_lapangan ?? $booking->id_lapangan }}</td>
                            <td>
                                {{ \Carbon\Carbon::parse($booking->tgl_main)->format('d M Y') }}
                                <small>{{ substr((string) $booking->jam_mulai, 0, 5) }} · {{ max(1, (int) $booking->durasi) }} jam</small>
                            </td>
                            <td class="kanan">Rp {{ number_format((float) $booking->total_bayar, 0, ',', '.') }}</td>
                            <td class="booking-status">
                                <span class="pill {{ $kelas }}">{{ $labelStatus }}</span>
                                @if ($bukti)
                                    <small>Pembayaran: {{ $statusPembayaran }}</small>
                                @endif
                            </td>
                            <td class="booking-proof">
                                @if ($bukti?->available)
                                    @php
                                        $buktiUrl = route('admin.laporan-keuangan.bukti', $bukti->id_pembayaran);
                                        $ekstensiBukti = strtolower(pathinfo((string) $bukti->bukti_transfer, PATHINFO_EXTENSION));
                                    @endphp
                                    @if (in_array($ekstensiBukti, ['jpg', 'jpeg', 'png'], true))
                                        <a class="booking-proof-image" href="{{ $buktiUrl }}" target="_blank" rel="noopener" aria-label="Lihat foto bukti pembayaran">
                                            <img src="{{ $buktiUrl }}" alt="Bukti pembayaran" loading="lazy">
                                            <span>Lihat foto</span>
                                        </a>
                                    @else
                                        <a class="btn kuning" href="{{ $buktiUrl }}" target="_blank" rel="noopener">Lihat bukti</a>
                                    @endif
                                @elseif ($bukti)
                                    <small class="muted">File tidak tersedia</small>
                                @else
                                    <small class="muted">Belum ada bukti</small>
                                @endif
                            </td>
                            <td class="booking-actions">
                                @if (in_array($status, ['menunggu', 'menunggu_verifikasi'], true))
                                    <form method="POST" action="{{ route('admin.pemesanan.status', $booking) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status_booking" value="dikonfirmasi">
                                        <button class="btn confirm-btn" type="submit">{{ $status === 'menunggu_verifikasi' || strtolower((string) $bukti?->status_pembayaran) === 'pending' ? 'Verifikasi pembayaran' : 'Konfirmasi' }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.pemesanan.status', $booking) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status_booking" value="batal">
                                        <button class="btn bahaya" type="submit">Batalkan</button>
                                    </form>
                                @else
                                    <span class="muted">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td class="empty-bookings" colspan="8">Belum ada pemesanan yang sesuai filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($bookings->hasPages())
            <div class="booking-pagination">{{ $bookings->links() }}</div>
        @endif
    </section>
    @elseif ($tab === 'turnamen')
        <section class="box order-log-list">
            <div class="box-h">
                <div>
                    <h2>Pengajuan Turnamen dari User</h2>
                    <p>Pengajuan baru menunggu persetujuan admin.</p>
                </div>
                <a class="btn" href="{{ route('admin.turnamen.index') }}">Kelola Daftar Event</a>
            </div>
            <div class="scroll">
                <table class="tbl order-log-table">
                    <thead>
                        <tr>
                            <th>TURNAMEN</th>
                            <th>PENYELENGGARA</th>
                            <th>KATEGORI</th>
                            <th>JADWAL</th>
                            <th>STATUS</th>
                            <th class="kanan">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($turnamen as $event)
                            @php
                                $statusClass = match ($event->status) {
                                    'menunggu' => 'wait',
                                    'disetujui' => 'ok',
                                    'ditolak' => 'busy',
                                    default => '',
                                };
                            @endphp
                            <tr>
                                <td>
                                    <strong>{{ $event->nama_turnamen }}</strong>
                                    <small>{{ $event->lokasi ?: 'GOR Kamandanoe' }} · {{ $event->peserta_count }} peserta</small>
                                </td>
                                <td>{{ $event->penyelenggara?->username ?? 'Admin' }}</td>
                                <td>{{ $event->kategori }}</td>
                                <td>{{ $event->tgl_pelaksanaan?->locale('id')->translatedFormat('j F Y') ?? '-' }}</td>
                                <td><span class="pill {{ $statusClass }}">{{ ucfirst($event->status) }}</span></td>
                                <td class="order-log-actions">
                                    @if ($event->status === 'menunggu')
                                        <form method="POST" action="{{ route('admin.turnamen.status', $event->id_turnamen) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="disetujui">
                                            <button class="btn kuning" type="submit">Setujui</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.turnamen.status', $event->id_turnamen) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="ditolak">
                                            <button class="btn bahaya" type="submit">Tolak</button>
                                        </form>
                                    @else
                                        <span class="muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td class="empty-bookings" colspan="6">Belum ada pengajuan turnamen.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($turnamen->hasPages())
                <div class="booking-pagination">{{ $turnamen->links() }}</div>
            @endif
        </section>
    @else
        @php
            $isFoodOrderTab = $tab === 'makanan';
            $orderTitle = $isFoodOrderTab ? 'Log Pemesanan Makanan' : 'Log Penyewaan Alat';
        @endphp
        <section class="box order-log-list">
            <div class="box-h">
                <div>
                    <h2>{{ $orderTitle }}</h2>
                    <p>
                        {{ $isFoodOrderTab
                            ? 'Pesanan otomatis dikonfirmasi setelah admin memverifikasi pembayaran.'
                            : 'Pesanan sewa alat menunggu konfirmasi admin.' }}
                    </p>
                </div>
            </div>
            <div class="scroll">
                <table class="tbl order-log-table">
                    <thead>
                        <tr>
                            <th>KODE</th>
                            <th>PEMESAN</th>
                            <th>ITEM</th>
                            <th>TOTAL</th>
                            <th>STATUS PESANAN</th>
                            <th>PEMBAYARAN</th>
                            <th class="kanan">AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($orders as $order)
                            @php
                                $lines = $orderItems->get($order->id_pesanan, collect());
                                $payment = $lines->first();
                                $status = strtolower((string) $order->status);
                                $statusClass = match ($status) {
                                    'menunggu' => 'wait',
                                    'dikonfirmasi', 'selesai' => 'ok',
                                    'batal', 'dibatalkan', 'cancelled' => 'busy',
                                    default => '',
                                };
                                $paymentStatus = strtolower((string) ($payment?->payment_status ?? $order->status_pembayaran));
                                $hasPaymentProof = (bool) $payment?->id_pembayaran;
                                $paymentVerified = in_array($paymentStatus, ['terverifikasi', 'lunas', 'paid', 'success', 'berhasil'], true);
                            @endphp
                            <tr>
                                <td><span class="booking-code">#{{ $order->id_pesanan }}</span><small>{{ $order->created_at ? \Carbon\Carbon::parse($order->created_at)->format('d M Y H:i') : '-' }}</small></td>
                                <td>{{ $order->nama_pemesan ?? 'User #'.$order->id_user }}</td>
                                <td>
                                    @foreach ($lines as $line)
                                        <div>{{ $line->nama_item }} × {{ $line->jumlah }}</div>
                                        <small>Rp {{ number_format((float) $line->subtotal, 0, ',', '.') }}</small>
                                    @endforeach
                                </td>
                                <td>Rp {{ number_format((float) $order->total, 0, ',', '.') }}</td>
                                <td><span class="pill {{ $statusClass }}">{{ ucfirst($order->status) }}</span></td>
                                <td>
                                    <span class="pill {{ $paymentVerified ? 'ok' : 'wait' }}">
                                        {{ $paymentVerified ? 'Terverifikasi' : ($hasPaymentProof ? 'Menunggu verifikasi' : 'Belum dibayar') }}
                                    </span>
                                    @if ($payment?->bukti_transfer && $payment?->id_pembayaran)
                                        <a class="order-proof-link" href="{{ route('admin.laporan-keuangan.bukti', $payment->id_pembayaran) }}" target="_blank" rel="noopener">Lihat bukti</a>
                                    @endif
                                </td>
                                <td class="order-log-actions">
                                    @if ($tab === 'alat' && $status === 'menunggu')
                                        <form method="POST" action="{{ route('admin.pemesanan.order-status', $order->id_pesanan) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="dikonfirmasi">
                                            <button class="btn kuning" type="submit">Konfirmasi</button>
                                        </form>
                                    @elseif ($isFoodOrderTab && $payment?->id_pembayaran && $paymentStatus === 'pending')
                                        <form method="POST" action="{{ route('admin.pemesanan.order-payment', $payment->id_pembayaran) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button class="btn kuning" type="submit">Verifikasi pembayaran</button>
                                        </form>
                                    @else
                                        <span class="muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td class="empty-bookings" colspan="7">Belum ada log pemesanan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($orders->hasPages())
                <div class="booking-pagination">{{ $orders->links() }}</div>
            @endif
        </section>
    @endif
@endsection

@push('scripts')
    {{-- Hitung estimasi biaya booking loket dari tarif dan durasi. --}}
    <script src="{{ asset('js/admin-pemesanan.js') }}" data-admin-page-script defer></script>
@endpush
