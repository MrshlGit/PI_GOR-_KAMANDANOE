@php
    $isEditing = $item !== null;
    $useOldInput = $isEditing
        ? (string) old('item_id', '') === (string) $item->getKey()
        : old('item_id') === null;
@endphp
@if ($isEditing)
    <input type="hidden" name="item_id" value="{{ $item->getKey() }}">
@endif
<label>
    <span>Nama</span>
    <input type="text" name="nama" maxlength="150" value="{{ $useOldInput ? old('nama', $item?->nama ?? '') : ($item?->nama ?? '') }}" required>
</label>
<label>
    <span>Deskripsi</span>
    <textarea name="deskripsi" rows="3">{{ $useOldInput ? old('deskripsi', $item?->deskripsi ?? '') : ($item?->deskripsi ?? '') }}</textarea>
</label>
<div class="catalog-form-row">
    <label>
        <span>Harga sewa (Rp)</span>
        <input type="number" name="harga_sewa" min="0" step="0.01" value="{{ $useOldInput ? old('harga_sewa', $item?->harga_sewa ?? '') : ($item?->harga_sewa ?? '') }}" required>
    </label>
    <label>
        <span>Stok awal</span>
        <input type="number" name="stok" min="0" max="1000000" value="{{ $useOldInput ? old('stok', $item?->stok ?? 0) : ($item?->stok ?? 0) }}" required>
    </label>
</div>
<label>
    <span>Satuan</span>
    <input type="text" name="satuan" maxlength="50" value="{{ $useOldInput ? old('satuan', $item?->satuan ?? 'sesi') : ($item?->satuan ?? 'sesi') }}" required>
</label>
<label class="catalog-file">
    <span>{{ $isEditing ? 'Ganti gambar (opsional)' : 'Gambar (opsional)' }}</span>
    <input type="file" name="gambar" accept="image/jpeg,image/png,image/webp">
    <small>JPG, PNG, atau WEBP; maksimum 2 MB.</small>
</label>
