<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KatalogController extends Controller
{
    public function index(Request $request, string $kategori): View
    {
        return $this->controllerFor($kategori)->index($request);
    }

    public function store(Request $request, string $kategori): RedirectResponse
    {
        return $this->controllerFor($kategori)->store($request);
    }

    public function update(Request $request, string $kategori, int $id): RedirectResponse
    {
        return $this->controllerFor($kategori)->update($request, $id);
    }

    public function updateStock(Request $request, string $kategori, int $id): RedirectResponse
    {
        return $this->controllerFor($kategori)->updateStock($request, $id);
    }

    public function destroy(string $kategori, int $id): RedirectResponse
    {
        return $this->controllerFor($kategori)->destroy($id);
    }

    private function controllerFor(string $kategori): KatalogItemController
    {
        return match ($kategori) {
            'makanan' => app(KonsumsiController::class),
            'alat' => app(AlatController::class),
            default => abort(404),
        };
    }
}
