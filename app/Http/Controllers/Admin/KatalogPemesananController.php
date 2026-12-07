<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Alat;
use App\Models\Makanan;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class KatalogPemesananController extends Controller
{
    public function index(Request $request, string $kategori): View
    {
        $model = $this->model($kategori);
        $search = trim((string) $request->query('q', ''));

        $items = $model->newQuery()
            ->when($search !== '', fn ($query) => $query->where('nama', 'like', "%{$search}%"))
            ->orderBy('nama')
            ->paginate(12)
            ->withQueryString();

        return view('admin.pemesanan.katalog.index', [
            'kategori' => $kategori,
            'judulKategori' => $kategori === 'makanan' ? 'Makanan' : 'Alat',
            'items' => $items,
            'search' => $search,
        ]);
    }

    public function store(Request $request, string $kategori): RedirectResponse
    {
        $data = $this->validatedData($request);
        $image = $data['gambar'] ?? null;
        unset($data['gambar']);
        $imagePath = $image ? $this->saveImage($image, $kategori) : null;
        $data['gambar'] = $imagePath;
        $data['aktif'] = $request->boolean('aktif', true);

        try {
            $this->model($kategori)->newQuery()->create($data);
        } catch (QueryException $exception) {
            if ($imagePath) {
                File::delete(public_path($imagePath));
            }

            throw $exception;
        }

        return $this->backToCatalog($kategori)->with('sukses', 'Item berhasil ditambahkan.');
    }

    public function update(Request $request, string $kategori, int $id): RedirectResponse
    {
        $item = $this->model($kategori)->newQuery()->findOrFail($id);
        $data = $this->validatedData($request);
        $image = $data['gambar'] ?? null;
        unset($data['gambar']);
        $data['aktif'] = $request->boolean('aktif');

        $gambarLama = $item->gambar;
        if ($image) {
            $data['gambar'] = $this->saveImage($image, $kategori);
        }

        try {
            $item->update($data);
        } catch (QueryException $exception) {
            if ($image && isset($data['gambar'])) {
                File::delete(public_path($data['gambar']));
            }

            throw $exception;
        }

        if ($image && $gambarLama) {
            $this->deleteImage($gambarLama);
        }

        return $this->backToCatalog($kategori)->with('sukses', 'Item berhasil diperbarui.');
    }

    public function updateStock(Request $request, string $kategori, int $id): RedirectResponse
    {
        $data = $request->validate([
            'aksi' => ['required', 'in:tambah,kurangi'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:1000000'],
        ]);

        DB::transaction(function () use ($kategori, $id, $data): void {
            $item = $this->model($kategori)->newQuery()->lockForUpdate()->findOrFail($id);
            $stok = (int) $item->stok;
            $jumlah = (int) $data['jumlah'];

            if ($data['aksi'] === 'kurangi' && $jumlah > $stok) {
                throw ValidationException::withMessages([
                    'jumlah' => "Stok {$item->nama} hanya {$stok}; jumlah pengurangan melebihi stok.",
                ]);
            }

            $item->stok = $data['aksi'] === 'tambah' ? $stok + $jumlah : $stok - $jumlah;
            $item->save();
        });

        return $this->backToCatalog($kategori)->with('sukses', 'Stok berhasil diperbarui.');
    }

    public function destroy(string $kategori, int $id): RedirectResponse
    {
        $item = $this->model($kategori)->newQuery()->findOrFail($id);
        $column = $kategori === 'makanan' ? 'id_makanan' : 'id_alat';

        if (DB::table('detail_items')->where($column, $item->getKey())->exists()) {
            return $this->backToCatalog($kategori)->with(
                'galat',
                'Item sudah tercatat dalam riwayat pesanan dan tidak dapat dihapus. Nonaktifkan item jika tidak digunakan lagi.'
            );
        }

        $gambar = $item->gambar;

        try {
            $item->delete();
        } catch (QueryException $exception) {
            if (! DB::table('detail_items')->where($column, $item->getKey())->exists()) {
                throw $exception;
            }

            return $this->backToCatalog($kategori)->with(
                'galat',
                'Item baru saja masuk ke riwayat pesanan dan tidak dapat dihapus.'
            );
        }

        if ($gambar) {
            $this->deleteImage($gambar);
        }

        return $this->backToCatalog($kategori)->with('sukses', 'Item berhasil dihapus.');
    }

    private function validatedData(Request $request): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string'],
            'harga_sewa' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'stok' => ['required', 'integer', 'min:0', 'max:1000000'],
            'satuan' => ['required', 'string', 'max:50'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
    }

    private function saveImage(UploadedFile $image, string $kategori): string
    {
        $directory = public_path("uploads/katalog/{$kategori}");
        File::ensureDirectoryExists($directory);

        $filename = $image->hashName();
        $image->move($directory, $filename);

        return "uploads/katalog/{$kategori}/{$filename}";
    }

    private function deleteImage(?string $path): void
    {
        if (! $path || ! Str::startsWith($path, 'uploads/katalog/')) {
            return;
        }

        $absolutePath = public_path($path);
        if (File::exists($absolutePath) && ! File::delete($absolutePath)) {
            throw new \RuntimeException('Gambar katalog tidak dapat dihapus.');
        }
    }

    private function model(string $kategori): Makanan|Alat
    {
        return match ($kategori) {
            'makanan' => new Makanan(),
            'alat' => new Alat(),
            default => abort(404),
        };
    }

    private function backToCatalog(string $kategori): RedirectResponse
    {
        return redirect()->route('admin.pemesanan.katalog.index', $kategori);
    }
}
