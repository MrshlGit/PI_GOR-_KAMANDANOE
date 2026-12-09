@extends('layouts.admin')
@section('title', 'Pemesanan Konsumsi')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-pemesanan.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin-pemesanan-katalog.css') }}">
@endpush

@section('content')
    @include('admin.pemesanan.katalog._catalog')
@endsection
