@extends('layouts.admin')
@section('title', 'Saran & Kritik')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-saran-kritik.css') }}">
@endpush

@section('content')
    <div class="top feedback-page-top">
        <button class="burger" id="burger" aria-label="Menu"><svg class="ic"><use href="#i-menu"/></svg></button>
        <div class="judul">
            <h1><span class="feedback-title-icon" aria-hidden="true"><svg class="ic"><use href="#i-message"/></svg></span>Saran &amp; Kritik</h1>
        </div>
        <a class="feedback-back" href="{{ route('admin.dashboard') }}">
            <span aria-hidden="true">&larr;</span> Kembali ke Dashboard
        </a>
    </div>
    {{-- Daftar masukan pengguna ditampilkan oleh partial bersama dashboard. --}}
    @include('admin.saran-kritik._panel')
@endsection
