@extends('layouts.admin')
@section('title', 'Pemesanan '.$judulKategori)

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-pemesanan-katalog.css') }}">
@endpush

@section('content')
    <div class="top">
        <button class="burger" id="burger" aria-label="Menu"><svg class="ic"><use href="#i-menu"/></svg></button>
        <div class="judul">
            <h1>Pemesanan {{ $judulKategori }}</h1>
            <p>Kelola katalog, harga, dan stok {{ strtolower($judulKategori) }}.</p>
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
                <p>Data akan tersimpan di tabel <code>{{ $kategori === 'makanan' ? 'makanans' : 'alats' }}</code>.</p>
            </div>
        </div>
        <form method="POST" action="{{ route('admin.pemesanan.katalog.store', $kategori) }}" enctype="multipart/form-data" class="catalog-form">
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
                            <img class="catalog-image" src="{{ asset($item->gambar) }}" alt="Foto {{ $item->nama }}" loading="lazy">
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

                    <form method="POST" action="{{ route('admin.pemesanan.katalog.update', [$kategori, $item->getKey()]) }}" enctype="multipart/form-data" class="catalog-form catalog-edit-form">
                        @csrf
                        @method('PATCH')
                        @include('admin.pemesanan.katalog._fields', ['item' => $item])
                        <label class="catalog-active">
                            <input type="hidden" name="aktif" value="0">
                            <input type="checkbox" name="aktif" value="1" @checked((string) old('item_id', '') === (string) $item->getKey() ? old('aktif', $item->aktif) : $item->aktif)>
                            Tampilkan untuk pemesanan user
                        </label>
                        <button type="submit" class="btn kuning">Simpan perubahan</button>
                    </form>

                    <div class="catalog-stock">
                        <div>
                            <span>Stok saat ini</span>
                            <strong>{{ number_format((int) $item->stok, 0, ',', '.') }} {{ $item->satuan }}</strong>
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

                    <form method="POST" action="{{ route('admin.pemesanan.katalog.destroy', [$kategori, $item->getKey()]) }}" class="catalog-delete-form" onsubmit="return confirm('Hapus {{ $item->nama }} dari katalog?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn bahaya">Hapus item</button>
                        <small>Item yang sudah memiliki riwayat pesanan harus dinonaktifkan, bukan dihapus.</small>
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
@endsection
