<?php

namespace App\Http\Controllers\Admin;

class KonsumsiController extends KatalogItemController
{
    protected function kategori(): string
    {
        return 'makanan';
    }
}
