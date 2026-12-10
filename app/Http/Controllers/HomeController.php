<?php

namespace App\Http\Controllers;

use App\Models\Admin\Lapangan;

class HomeController extends Controller
{
    public function index()
    {
        return view('home_view', [
            'lapangans' => Lapangan::orderBy('id_lapangan')->get(),
        ]);
    }
}