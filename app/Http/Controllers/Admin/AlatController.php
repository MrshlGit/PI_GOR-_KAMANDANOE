<?php

namespace App\Http\Controllers\Admin;

class AlatController extends KatalogItemController
{
    protected function kategori(): string
    {
        return 'alat';
    }
}
