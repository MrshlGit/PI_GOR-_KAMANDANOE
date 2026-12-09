@extends('layouts.dashboard')
@section('title', 'Dashboard')

@section('content')

@php
    $fotoSlide = ['lapangan.jpeg', 'images.jpg'];
@endphp

<section class="welcome fade-up">
    <h1>Selamat Datang, {{ auth()->user()->username }}....</h1>
    <p>Jl. Kadisoka, Banjeng, Maguwoharjo, Kec. Depok, Kabupaten Sleman, Daerah Istimewa Yogyakarta 55281</p>
</section>

<section class="carousel fade-up">
    <div class="track" id="track">
        @forelse ($turnamens as $i => $t)
            @php
                $sisa = $t->sisaHari();
                $tag = $sisa === 0 ? 'Hari ini' : ($sisa === 1 ? 'Besok' : 'H-' . $sisa);
            @endphp
            <a href="{{ route('turnamen.index') }}" class="slide"
               style="--img:url('{{ asset('img/' . $fotoSlide[$i % count($fotoSlide)]) }}');text-decoration:none">
                <span class="tag">{{ $tag }}</span>
                <div>
                    <b>{{ \Illuminate\Support\Str::limit($t->nama_turnamen, 34) }}</b>
                    <small>{{ $t->tgl_pelaksanaan->locale('id')->translatedFormat('j M Y') }} &middot; {{ $t->lokasi ?: 'GOR Kamandanoe' }}</small>
                </div>
            </a>
        @empty
            <a href="{{ route('turnamen.index') }}" class="slide"
               style="--img:url('{{ asset('img/lapangan.jpeg') }}');text-decoration:none">
                <div>
                    <b>Belum ada turnamen mendatang</b>
                    <small>Ajukan turnamenmu di menu Info Turnamen</small>
                </div>
            </a>
        @endforelse
    </div>
    <div class="dots" id="dots"></div>
</section>

<section class="fade-up">
    <div class="sec-title">
        <h2>Lapangan &amp; Harga</h2>
        <p>Berikut lapangan yang disediakan oleh Gor Kamandanoe</p>
    </div>

    <div class="cards">
        @foreach ($lapangans as $lapangan)
            @php($gambar = strtolower($lapangan->tipe_lantai) === 'kayu' ? 'lapangankayu.jpg' : 'lapangankarpet.jpg')
            <article class="lap" data-nama="{{ $lapangan->nama_lapangan }}">
                <div class="pic" style="--img:url('{{ asset('img/'.$gambar) }}')"></div>
                <div class="body">
                    <h3>{{ $lapangan->nama_lapangan }}</h3>
                    <p>Lapangan dengan lantai {{ strtolower($lapangan->tipe_lantai) }}.</p>
                    <div class="lap-foot">
                        <div class="price">Rp. {{ number_format((float) $lapangan->harga_per_jam, 0, ',', '.') }} <small>/ jam</small></div>
                        <a href="{{ route('booking.create') }}" class="book">Booking &gt;</a>
                    </div>
                </div>
            </article>
        @endforeach
    </div>
</section>

<section class="map fade-up">
    <h2>
        <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="#f98a2e" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s7-6.2 7-11.5A7 7 0 0 0 5 9.5C5 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
        Temukan Tempat Kami.
    </h2>
    <p>Jl. Kadisoka, Banjeng, Maguwoharjo, Kec. Depok, Kabupaten Sleman, Daerah Istimewa Yogyakarta 55281</p>
    <iframe src="https://www.google.com/maps?q=-7.7533754,110.4410462&z=16&output=embed" loading="lazy" allowfullscreen></iframe>
</section>
@endsection