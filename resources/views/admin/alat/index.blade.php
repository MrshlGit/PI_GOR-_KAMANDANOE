@extends('layouts.admin')
@section('title', 'Pemesanan Alat')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-pemesanan.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin-pemesanan-katalog.css') }}">
@endpush

@section('content')
    <div class="admin-catalog-page admin-equipment-page">
        @include('admin.pemesanan.katalog._catalog')
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin-catalog.js') }}" defer></script>
@endpush
