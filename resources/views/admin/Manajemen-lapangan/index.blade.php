@extends('layouts.admin')
@section('title', 'Manajemen Lapangan')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-lapangan.css') }}">
@endpush

@section('content')
    <div class="top">
        <button class="burger" id="burger" aria-label="Menu"><svg class="ic"><use href="#i-menu"/></svg></button>
        <div class="judul">
            <h1>Manajemen Lapangan</h1>
            <p class="muted">Pantau jadwal dan kelola fasilitas lapangan.</p>
        </div>
    </div>

    <section class="box schedule-box">
        <div class="box-h">
            <div class="section-heading">
                <div class="schedule-heading">
                    <h2>Jadwal Lapangan</h2>
                    <span class="matrix-badge">Jadwal harian</span>
                </div>
                <p>Pilih slot untuk melihat detail atau menindaklanjuti pemesanan.</p>
            </div>
            <form method="GET" action="{{ route('admin.lapangan.index') }}" class="date-filter">
                <label for="tanggal-jadwal">Tanggal</label>
                <input id="tanggal-jadwal" type="date" name="tanggal" value="{{ $tanggal }}">
                <button class="btn" type="submit">Lihat</button>
            </form>
        </div>

        <div class="schedule-meta">
            <p class="schedule-hint">Jam operasional: <strong>07.00–23.00 WIB</strong></p>
            <div class="schedule-legend" aria-label="Keterangan status jadwal">
                <span><i class="legend-dot available"></i>Tersedia</span>
                <span><i class="legend-dot pending"></i>Menunggu konfirmasi</span>
                <span><i class="legend-dot booked"></i>Dipesan / terisi</span>
            </div>
        </div>

        <div class="schedule-scroll">
            <table class="schedule-table">
                <thead>
                    <tr>
                        <th class="court-heading">Lapangan</th>
                        @foreach ($jam as $hour)
                            <th><span class="hour-pill">{{ sprintf('%02d:00', $hour) }}</span></th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($lapangans as $lapangan)
                        <tr>
                            <th class="court-name">
                                <b>{{ $lapangan->nama_lapangan }}</b>
                                <span class="court-floor">{{ $lapangan->tipe_lantai ?: 'Tipe lantai belum diatur' }}</span>
                                <small class="court-rate">Rp {{ number_format((float) $lapangan->harga_per_jam, 0, ',', '.') }} / jam</small>
                            </th>
                            @foreach ($slotRows[$lapangan->getKey()] ?? [] as $slot)
                                @php
                                    $booking = $slot['booking'];
                                @endphp
                                <td @if ($slot['span'] > 1) colspan="{{ $slot['span'] }}" @endif>
                                    <button
                                        type="button"
                                        class="slot slot-{{ $slot['status'] }} {{ $booking ? 'slot-booking' : '' }}"
                                        data-modal="m-jadwal"
                                        data-status="{{ $slot['status'] }}"
                                        data-pesan="{{ $slot['pesan'] }}"
                                        data-pemesan="{{ $slot['namaPemesan'] }}"
                                        data-lapangan="{{ $lapangan->nama_lapangan }}"
                                        data-jam="{{ $slot['jamSlot'] }}"
                                        @if ($slot['status'] === 'pending')
                                            data-action="{{ route('admin.lapangan.booking-status', $booking) }}"
                                        @endif
                                        aria-label="{{ $lapangan->nama_lapangan }}, {{ $slot['jamSlot'] }}: {{ $slot['pesan'] }} {{ $slot['namaPemesan'] }}"
                                    >
                                        @if ($booking)
                                            <span class="slot-booking-main">
                                                <span class="slot-booking-name">{{ $slot['namaPemesan'] }}</span>
                                                <small>{{ $slot['span'] }} jam</small>
                                            </span>
                                            <span class="slot-booking-time">{{ $slot['jamSlot'] }}</span>
                                        @else
                                            <span class="slot-available-label">Tersedia</span>
                                            <span class="slot-available-time">{{ sprintf('%02d:00', $slot['hour']) }}</span>
                                        @endif
                                    </button>
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td class="empty-schedule" colspan="{{ count($jam) + 1 }}">Belum ada data lapangan. Tambahkan lapangan untuk mulai mengatur jadwal.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="box courts-box">
        <div class="box-h">
            <div class="section-heading">
                <h2>Status &amp; Konfigurasi Lapangan</h2>
                <p>Informasi fasilitas dan status pemesanan untuk {{ \Carbon\Carbon::parse($tanggal)->locale('id')->translatedFormat('j F Y') }}.</p>
            </div>
            <button type="button" class="btn kuning court-add-button" data-modal="m-tambah">+ Tambah Lapangan</button>
        </div>

        <div class="court-grid">
            @forelse ($lapangans as $lapangan)
                @php
                    $aktif = strtolower((string) $lapangan->status_lapangan) !== 'nonaktif';
                    $tipeLantai = strtolower(trim((string) $lapangan->tipe_lantai));
                    $gambarLapangan = $tipeLantai === 'kayu' ? 'lapangankayu.jpg' : ($tipeLantai === 'karpet' ? 'lapangankarpet.jpg' : 'images.jpg');
                    $bookingsLapangan = collect($jadwal[$lapangan->getKey()] ?? [])
                        ->flatten(1)
                        ->unique('id_booking')
                        ->sortBy('jam_mulai')
                        ->values();
                    $bookingRingkas = $bookingsLapangan->first();
                    $menunggu = $bookingRingkas && strtolower((string) $bookingRingkas->status_booking) === 'menunggu';
                    $statusKetersediaan = ! $aktif ? 'inactive' : ($menunggu ? 'pending' : ($bookingRingkas ? 'booked' : 'available'));
                    $namaBooking = $bookingRingkas
                        ? ($bookingRingkas->nama_pemesan ?: ($bookingRingkas->user?->username ?? 'Pengguna'))
                        : '';
                @endphp
                <article class="court-card">
                    <div class="court-card-media">
                        <img src="{{ asset('img/'.$gambarLapangan) }}" alt="Lapangan {{ $lapangan->nama_lapangan }} dengan lantai {{ $lapangan->tipe_lantai ?: 'belum ditentukan' }}" loading="lazy">
                        <span class="court-status {{ $aktif ? 'is-active' : 'is-inactive' }}">{{ $aktif ? 'Aktif' : 'Nonaktif' }}</span>
                        <span class="court-surface">{{ $lapangan->tipe_lantai ?: 'Lantai belum diatur' }}</span>
                        <span class="court-label">Court #{{ $lapangan->getKey() }}</span>
                    </div>
                    <div class="court-card-body">
                        <div class="court-card-title">
                            <div>
                                <h3>{{ $lapangan->nama_lapangan }}</h3>
                                <p>{{ $lapangan->tipe_lantai ?: 'Tipe lantai belum diatur' }}</p>
                            </div>
                            <div class="court-price">
                                <strong>Rp {{ number_format((float) $lapangan->harga_per_jam, 0, ',', '.') }}</strong>
                                <small>per jam</small>
                            </div>
                        </div>
                        <div class="court-availability {{ $statusKetersediaan }}">
                            @if (! $aktif)
                                <strong>Nonaktif</strong>
                                <span>Tidak menerima pemesanan</span>
                            @elseif ($bookingRingkas)
                                @php
                                    $waktuMulai = \Carbon\Carbon::parse($bookingRingkas->jam_mulai);
                                    $waktuSelesai = $waktuMulai->copy()->addHours(max(1, (int) $bookingRingkas->durasi));
                                @endphp
                                <strong>{{ $menunggu ? 'Menunggu: '.$namaBooking : 'Dipakai: '.$namaBooking }}</strong>
                                <span>{{ $waktuMulai->format('H:i') }}–{{ $waktuSelesai->format('H:i') }} WIB</span>
                            @else
                                <strong>Kosong</strong>
                                <span>Siap pakai</span>
                            @endif
                        </div>
                        <ul class="court-facilities" aria-label="Fasilitas lapangan">
                            <li>
                                <svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="10" cy="7" r="4"/><path d="M20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                                <span>Maks. {{ $lapangan->kapasitas }} orang</span>
                            </li>
                            <li>
                                <svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 18h6M10 22h4M8 14.5A7 7 0 1 1 16 14.5c-.9.7-1 1.5-1 1.5H9s-.1-.8-1-1.5Z"/></svg>
                                <span>LED 500 Lux</span>
                            </li>
                            <li>
                                <svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 12a4 4 0 1 0 4 4"/><path d="M12 2v3M4.93 4.93l2.12 2.12M2 12h3M4.93 19.07l2.12-2.12M12 22v-3M19.07 19.07l-2.12-2.12M22 12h-3M19.07 4.93l-2.12 2.12"/></svg>
                                <span>AC</span>
                            </li>
                            <li>
                                <svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 5h18M3 19h18M5 5v14M19 5v14M5 8h14M5 12h14M5 16h14"/></svg>
                                <span>Net standar BWF</span>
                            </li>
                        </ul>
                        <p class="court-booking-count">{{ $bookingsLapangan->count() }} jadwal pada tanggal ini</p>
                        <div class="court-actions">
                            <button
                                type="button"
                                class="btn manage-button"
                                data-modal="m-ubah"
                                data-action="{{ route('admin.lapangan.update', $lapangan) }}"
                                data-id="{{ $lapangan->getKey() }}"
                                data-nama="{{ $lapangan->nama_lapangan }}"
                                data-tipe="{{ $lapangan->tipe_lantai }}"
                                data-harga="{{ $lapangan->harga_per_jam }}"
                                data-kapasitas="{{ $lapangan->kapasitas }}"
                                data-status="{{ $aktif ? 'Aktif' : 'Nonaktif' }}"
                            >Kelola Lapangan</button>
                            <button
                                type="button"
                                class="btn bahaya"
                                data-modal="m-hapus"
                                data-action="{{ route('admin.lapangan.destroy', $lapangan) }}"
                                data-nama="{{ $lapangan->nama_lapangan }}"
                                aria-label="Hapus {{ $lapangan->nama_lapangan }}"
                            ><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v5M14 11v5"/></svg><span>Hapus</span></button>
                        </div>
                    </div>
                </article>
            @empty
                <p class="empty-courts">Belum ada lapangan untuk ditampilkan.</p>
            @endforelse
        </div>
    </section>

    <div @class(['modal', 'open' => $errors->tambah->any()]) id="m-tambah">
        <div class="modal-box">
            <h3>Tambah Lapangan</h3>
            <form method="POST" action="{{ route('admin.lapangan.store') }}">
                @csrf
                <label class="fld">ID Lapangan
                    <input type="text" name="id_lapangan" maxlength="11" value="{{ $errors->tambah->any() ? old('id_lapangan') : '' }}" required>
                    @error('id_lapangan', 'tambah') <span class="err">{{ $message }}</span> @enderror
                </label>
                <label class="fld">Nama Lapangan
                    <input type="text" name="nama_lapangan" maxlength="20" value="{{ $errors->tambah->any() ? old('nama_lapangan') : '' }}" required>
                    @error('nama_lapangan', 'tambah') <span class="err">{{ $message }}</span> @enderror
                </label>
                <label class="fld">Tipe Lantai
                    <input type="text" name="tipe_lantai" maxlength="100" value="{{ $errors->tambah->any() ? old('tipe_lantai') : '' }}" required>
                    @error('tipe_lantai', 'tambah') <span class="err">{{ $message }}</span> @enderror
                </label>
                <label class="fld">Harga per Jam (Rp)
                    <input type="number" name="harga_per_jam" min="0" step="1000" value="{{ $errors->tambah->any() ? old('harga_per_jam') : '' }}" required>
                    @error('harga_per_jam', 'tambah') <span class="err">{{ $message }}</span> @enderror
                </label>
                <label class="fld">Kapasitas (orang)
                    <input type="number" name="kapasitas" min="1" max="32" value="{{ $errors->tambah->any() ? old('kapasitas', 4) : 4 }}" required>
                    @error('kapasitas', 'tambah') <span class="err">{{ $message }}</span> @enderror
                </label>
                <label class="fld">Status
                    <select name="status_lapangan" required>
                        <option value="Aktif" @selected(! $errors->tambah->any() || old('status_lapangan') === 'Aktif')>Aktif</option>
                        <option value="Nonaktif" @selected($errors->tambah->any() && old('status_lapangan') === 'Nonaktif')>Nonaktif</option>
                    </select>
                    @error('status_lapangan', 'tambah') <span class="err">{{ $message }}</span> @enderror
                </label>
                <div class="modal-aksi">
                    <button type="button" class="btn" data-tutup>Batal</button>
                    <button type="submit" class="btn oren">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <div @class(['modal', 'open' => $errors->ubah->any()]) id="m-ubah">
        <div class="modal-box">
            <h3>Edit Lapangan</h3>
            <form method="POST" action="{{ $errors->ubah->any() ? route('admin.lapangan.update', old('_lapangan')) : '' }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="_lapangan" data-isi="id" value="{{ $errors->ubah->any() ? old('_lapangan') : '' }}">
                <label class="fld">Nama Lapangan
                    <input type="text" name="nama_lapangan" maxlength="20" data-isi="nama" value="{{ $errors->ubah->any() ? old('nama_lapangan') : '' }}" required>
                    @error('nama_lapangan', 'ubah') <span class="err">{{ $message }}</span> @enderror
                </label>
                <label class="fld">Tipe Lantai
                    <input type="text" name="tipe_lantai" maxlength="100" data-isi="tipe" value="{{ $errors->ubah->any() ? old('tipe_lantai') : '' }}" required>
                    @error('tipe_lantai', 'ubah') <span class="err">{{ $message }}</span> @enderror
                </label>
                <label class="fld">Harga per Jam (Rp)
                    <input type="number" name="harga_per_jam" min="0" step="1000" data-isi="harga" value="{{ $errors->ubah->any() ? old('harga_per_jam') : '' }}" required>
                    @error('harga_per_jam', 'ubah') <span class="err">{{ $message }}</span> @enderror
                </label>
                <label class="fld">Kapasitas (orang)
                    <input type="number" name="kapasitas" min="1" max="32" data-isi="kapasitas" value="{{ $errors->ubah->any() ? old('kapasitas') : '' }}" required>
                    @error('kapasitas', 'ubah') <span class="err">{{ $message }}</span> @enderror
                </label>
                <label class="fld">Status
                    <select name="status_lapangan" data-isi="status" required>
                        <option value="Aktif">Aktif</option>
                        <option value="Nonaktif">Nonaktif</option>
                    </select>
                    @error('status_lapangan', 'ubah') <span class="err">{{ $message }}</span> @enderror
                </label>
                <div class="modal-aksi">
                    <button type="button" class="btn" data-tutup>Batal</button>
                    <button type="submit" class="btn oren">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal hapus" id="m-hapus">
        <div class="modal-box">
            <span class="warn"><svg class="ic"><use href="#i-warn"/></svg></span>
            <h3>Hapus Lapangan?</h3>
            <p class="muted">Lapangan yang memiliki riwayat pemesanan tidak dapat dihapus.</p>
            <div class="target" data-isi="nama"></div>
            <form method="POST" action="">
                @csrf
                @method('DELETE')
                <div class="modal-aksi">
                    <button type="button" class="btn" data-tutup>Batal</button>
                    <button type="submit" class="btn merah">Hapus</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal schedule-modal" id="m-jadwal">
        <div class="modal-box">
            <span class="schedule-alert-icon"><svg class="ic"><use href="#i-warn"/></svg></span>
            <h3 data-isi="lapangan"></h3>
            <p class="muted" data-isi="jam"></p>
            <div class="schedule-message">
                <p class="schedule-booking-copy">
                    <span data-isi="pesan"></span>
                    <strong class="schedule-username" data-isi="pemesan"></strong>
                </p>
                <p class="schedule-confirm-question">Apakah kamu menyetujuinya?</p>
            </div>
            <form method="POST" action="" class="schedule-actions">
                @csrf
                @method('PATCH')
                <input type="hidden" name="tanggal" value="{{ $tanggal }}">
                <div class="modal-aksi">
                    <button type="submit" name="status_booking" value="dikonfirmasi" class="btn confirm-btn">Konfirmasi</button>
                    <button type="submit" name="status_booking" value="batal" class="btn merah">Tolak</button>
                </div>
            </form>
            <div class="modal-aksi">
                <button type="button" class="btn oren" data-tutup>Tutup</button>
            </div>
        </div>
    </div>
@endsection
