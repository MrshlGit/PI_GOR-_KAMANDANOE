@php
    $isEditing = $item !== null;
    $useOldInput = $isEditing
        ? (string) old('item_id', '') === (string) $item->getKey()
        : old('item_id') === null;
    $defaultUnit = $kategori === 'makanan' ? 'porsi' : 'sesi';
    $savedUnit = $item?->satuan;
    if ($kategori === 'makanan' && strtolower((string) $savedUnit) === 'sesi') {
        $savedUnit = 'porsi';
    }
@endphp
@if ($isEditing)
    <input type="hidden" name="item_id" value="{{ $item->getKey() }}">
@endif
<label class="catalog-field-name">
    <span>Nama</span>
    <input type="text" name="nama" maxlength="150" value="{{ $useOldInput ? old('nama', $item?->nama ?? '') : ($item?->nama ?? '') }}" required>
</label>
<label class="catalog-field-description">
    <span>Deskripsi</span>
    <textarea name="deskripsi" rows="2">{{ $useOldInput ? old('deskripsi', $item?->deskripsi ?? '') : ($item?->deskripsi ?? '') }}</textarea>
</label>
<div class="catalog-form-row">
    <label>
        <span>Harga sewa (Rp)</span>
        <input type="number" name="harga_sewa" min="0" step="0.01" value="{
        { $useOldInput ? old('harga_sewa', $item?->harga_sewa ?? '') : ($item?->harga_sewa ?? '') }}" required>
    </label>
    <label>
        <span>Stok awal</span>
        <input type="number" name="stok" min="0" max="1000000" value="{{ $useOldInput ? old('stok', $item?->stok ?? 0) : ($item?->stok ?? 0) }}" required>
    </label>
</div>
<label class="catalog-field-unit">
    <span>Satuan</span>
    <input type="text" name="satuan" maxlength="50" value="{{ $useOldInput ? old('satuan', $savedUnit ?? $defaultUnit) : ($savedUnit ?? $defaultUnit) }}" required>
</label>
<label class="catalog-file catalog-file-drop">
    <span>{{ $isEditing ? 'Ganti gambar (opsional)' : 'Gambar (opsional)' }}</span>
    <span class="catalog-file-dropzone">
        <input type="file" name="gambar" accept="image/jpeg,image/png,image/webp">
        <strong data-file-name>Klik atau seret foto ke sini</strong>
        <small>JPG, PNG, atau WEBP · Maksimum 2 MB</small>
    </span>
</label>
