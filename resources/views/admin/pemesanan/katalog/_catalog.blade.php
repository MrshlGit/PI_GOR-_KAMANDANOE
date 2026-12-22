    <div class="top">
        <button class="burger" id="burger" aria-label="Menu"><svg class="ic"><use href="#i-menu"/></svg></button>
        <div class="judul">
            <h1>Pemesanan {{ $judulKategori }}</h1>
        </div>
    </div>

    @if ($errors->any())
        <div class="catalog-errors" role="alert">
            <strong>Data belum dapat disimpan.</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="box catalog-create">
        <div class="box-h">
            <div>
                <h2>Tambah {{ $judulKategori }}</h2>
            </div>
        </div>
        <form method="POST" action="{{ route('admin.pemesanan.katalog.store', $kategori) }}
        " enctype="multipart/form-data" class="catalog-form">
            @csrf
            @include('admin.pemesanan.katalog._fields', ['item' => null])
            <label class="catalog-active">
                <input type="hidden" name="aktif" value="0">
                <input type="checkbox" name="aktif" value="1" @checked(old('aktif', '1'))>
                Tampilkan untuk pemesanan user
            </label>
            <button type="submit" class="btn kuning">Tambah {{ $judulKategori }}</button>
        </form>
    </section>

    <section class="box catalog-list">
        <div class="box-h catalog-list-heading">
            <div>
                <h2>Daftar {{ $judulKategori }}</h2>
                <p>{{ $items->total() }} item terdaftar</p>
            </div>
            <form method="GET" action="{{ route('admin.pemesanan.katalog.index', $kategori) }}" class="catalog-search">
                <label for="catalog-search">Cari nama</label>
                <input id="catalog-search" type="search" name="q" value="{{ $search }}" placeholder="Nama item...">
                <button class="btn" type="submit">Cari</button>
            </form>
        </div>

        <div class="catalog-grid">
            @forelse ($items as $item)
                <article class="catalog-card">
                    <div class="catalog-card-top">
                        @if ($item->gambar)
                            <img class="catalog-image" src="{{ asset($item->gambar) }
                            }" alt="Foto {{ $item->nama }}" loading="lazy">
                        @else
                            <div class="catalog-image catalog-image-empty" aria-label="Belum ada gambar">Belum ada gambar</div>
                        @endif
                        <div class="catalog-card-title">
                            <h3>{{ $item->nama }}</h3>
                            <span class="catalog-state {{ $item->aktif ? 'is-active' : '' }}">
                                {{ $item->aktif ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('admin.pemesanan.katalog.update', [$kategori, $item->getKey()]) }
                    }" enctype="multipart/form-data" class="catalog-form catalog-edit-form">
                        @csrf
                        @method('PATCH')
                        @include('admin.pemesanan.katalog._fields', ['item' => $item])
                        <label class="catalog-active">
                            <input type="hidden" name="aktif" value="0">
                            <input type="checkbox" name="aktif" value="1" @checked((string) old('item_id', '') === (string)
                             $item->getKey() ? old('aktif', $item->aktif) : $item->aktif)>
                            Tampilkan untuk pemesanan user
                        </label>
                        <button type="submit" class="btn kuning">Simpan perubahan</button>
                    </form>

                    <div class="catalog-stock">
                        <div>
                            <span>Stok saat ini</span>
                            <strong>{{ number_format((int) $item->stok, 0, ',', '.') }} {{ $kategori === 'makanan' && strtolower((string) $item->satuan) === 'sesi'
                             ? 'porsi' : 
                            $item->satuan }}</strong>
                        </div>
                        <form method="POST" action="{{ route('admin.pemesanan.katalog.stock', [$kategori, $item->getKey()]) }}" class="catalog-stock-form">
                            @csrf
                            @method('PATCH')
                            <label>
                                <span>Penyesuaian stok</span>
                                <select name="aksi" required>
                                    <option value="tambah">Tambah</option>
                                    <option value="kurangi">Kurangi</option>
                                </select>
                            </label>
                            <label>
                                <span>Jumlah</span>
                                <input type="number" name="jumlah" min="1" max="1000000" required>
                            </label>
                            <button type="submit" class="btn">Perbarui stok</button>
                        </form>
                    </div>

                    <form method="POST" action="{{ route('admin.pemesanan.katalog.destroy', [$kategori, $item->getKey()]) }}" class="catalog-delete-form" onsubmit="
                    return confirm('Hapus {{ $item->nama }} dari katalog?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn bahaya">Hapus item</button>
                    </form>
                </article>
            @empty
                <div class="catalog-empty">Belum ada {{ strtolower($judulKategori) }}.</div>
            @endforelse
        </div>

        @if ($items->hasPages())
            <div class="catalog-pagination">{{ $items->links() }}</div>
        @endif
    </section>

    <section class="box order-log-list">
        <div class="box-h">
            <div>
                <h2>Daftar Pesanan {{ $judulKategori }}</h2>
                <p>Pesanan user yang tercatat dari katalog {{ strtolower($judulKategori) }}.</p>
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
                            <td>
                                <span class="booking-code">#{{ $order->id_pesanan }}</span>
                                <small>{{ $order->created_at ? \Carbon\Carbon::parse($order->created_at)->format('d M Y H:i') : '-' }}</small>
                            </td>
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
                                    <a class="order-proof-link" href="{{ route('admin.laporan-keuangan.bukti', $payment->id_pembayaran) }}
                                    " target="_blank" rel="noopener">Lihat bukti</a>
                                @endif
                            </td>
                            
                            <td class="order-log-actions">
                                @if ($kategori === 'alat' && $status === 'menunggu')
                                    <form method="POST" action="{{ route('admin.pemesanan.order-status', $order->id_pesanan) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="kembali_ke_katalog" value="{{ $kategori }}">
                                        <input type="hidden" name="status" value="dikonfirmasi">
                                        <button class="btn kuning" type="submit">Konfirmasi</button>
                                    </form>
                                @elseif ($kategori === 'makanan' && $payment?->id_pembayaran && $paymentStatus === 'pending')
                                    <form method="POST" action="{{ route('admin.pemesanan.order-payment', $payment->id_pembayaran) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="kembali_ke_katalog" value="{{ $kategori }}">
                                        <button class="btn kuning" type="submit">Verifikasi pembayaran</button>
                                    </form>
                                @else
                                    <span class="muted">—</span>
                                @endif
                            </td>

                        </tr>
                    @empty
                        <tr><td class="empty-bookings" colspan="7">Belum ada pesanan {{ strtolower($judulKategori) }} dari user.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($orders->hasPages())
            <div class="booking-pagination">{{ $orders->links() }}</div>
        @endif
    </section>
