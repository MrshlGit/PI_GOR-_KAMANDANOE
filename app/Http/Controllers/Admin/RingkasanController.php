<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin\Ringkasan;
use Illuminate\View\View;

class RingkasanController extends Controller
{
    public function index(): View
    {
        return view('admin.ringkasan.index', [
            'jumlahPemesanan' => Ringkasan::jumlahPemesanan(),
        ]);
    }
}
