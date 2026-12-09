<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ketentuan Pengguna · GOR Kamandanoe</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Lato:wght@900&display=swap" rel="stylesheet">
    <style>
        :root{--o:#f98a2e;--od:#e97a1d;--ol:#fff1e5;--line:#eadfd5;--mut:#666}
        *{box-sizing:border-box}
        body{margin:0;font-family:'Inter',system-ui,sans-serif;color:#222;background:#fff;line-height:1.7}
        .bar{border-bottom:1px solid var(--line)}
        .bar div{display:flex;justify-content:space-between;align-items:center;max-width:820px;margin:0 auto;padding:16px 20px}
        .brand{font:900 1.1rem 'Lato',sans-serif;color:var(--od);text-decoration:none}
        .back{padding:8px 16px;border:1px solid var(--line);border-radius:10px;color:#222;font-size:.85rem;font-weight:600;text-decoration:none}
        .back:hover{background:var(--ol)}
        main{max-width:820px;margin:0 auto;padding:36px 20px 64px}
        h1{margin:0 0 6px;font-size:1.8rem}
        .sub{margin:0 0 28px;color:var(--mut);font-size:.9rem}
        section{margin-bottom:22px;padding:20px 22px;border:1px solid var(--line);border-radius:14px}
        h2{display:flex;align-items:center;gap:10px;margin:0 0 8px;font-size:1.02rem}
        h2 b{display:grid;place-items:center;width:28px;height:28px;border-radius:50%;background:var(--o);color:#fff;font-size:.8rem;flex:none}
        p,li{font-size:.9rem;color:#444}
        p{margin:0}
        ul{margin:6px 0 0;padding-left:20px}
        .note{margin-top:28px;padding:14px 16px;border-radius:12px;background:var(--ol);font-size:.85rem;color:#7a4a1d}
    </style>
</head>
<body>
<div class="bar"><div>
    <a class="brand" href="{{ route('home') }}">GOR Kamandanoe</a>
    <a class="back" href="javascript:window.close()" onclick="if(history.length>1){history.back();return false;}">Kembali</a>
</div></div>

<main>
    <h1>Ketentuan Pengguna</h1>
    <p class="sub">Harap baca ketentuan berikut sebelum menggunakan layanan pemesanan GOR Kamandanoe.</p>

    <section>
        <h2><b>1</b> Akun dan keamanan</h2>
        <ul>
            <li>Data yang kamu isi saat mendaftar (username, email, nomor HP) harus benar dan milikmu sendiri.</li>
            <li>Jaga kerahasiaan kata sandi. Aktivitas yang terjadi lewat akunmu menjadi tanggung jawabmu.</li>
            <li>Satu orang menggunakan satu akun.</li>
        </ul>
    </section>

    <section>
        <h2><b>2</b> Pemesanan lapangan</h2>
        <ul>
            <li>Pemesanan dilakukan lewat sistem dengan memilih lapangan, tanggal, dan jam yang masih tersedia.</li>
            <li>Cek jadwal di menu Layanan Informasi sebelum memesan agar tidak bentrok dengan pemain lain.</li>
            <li>Pemesanan baru dianggap sah setelah dikonfirmasi oleh pengelola GOR.</li>
        </ul>
    </section>

    <section>
        <h2><b>3</b> Pembayaran</h2>
        <ul>
            <li>Pembayaran dilakukan melalui QRIS, lalu unggah bukti pembayaran pada halaman Pembayaran.</li>
            <li>Status pemesanan berubah menjadi lunas setelah pembayaran diperiksa oleh pengelola.</li>
            <li>Pastikan nominal yang dibayar sesuai dengan total tagihan.</li>
        </ul>
    </section>

    <section>
        <h2><b>4</b> Perubahan dan pembatalan</h2>
        <p>Perubahan jadwal dan pembatalan pemesanan mengikuti kebijakan pengelola GOR. Hubungi pengelola secepatnya bila kamu perlu mengubah atau membatalkan pemesanan.</p>
    </section>

    <section>
        <h2><b>5</b> Tata tertib di lapangan</h2>
        <ul>
            <li>Dilarang merokok dan mengonsumsi minuman keras di area GOR.</li>
            <li>Wajib memakai sepatu non-marking.</li>
            <li>Jaga kebersihan, sportivitas, dan dilarang berkelahi.</li>
            <li>Kerusakan fasilitas akibat kelalaian pengguna menjadi tanggung jawab pengguna.</li>
        </ul>
    </section>

    <section>
        <h2><b>6</b> Privasi data</h2>
        <p>Data pribadimu hanya digunakan untuk keperluan pemesanan dan layanan GOR Kamandanoe, serta tidak dibagikan kepada pihak lain tanpa izinmu.</p>
    </section>

    <section>
        <h2><b>7</b> Perubahan ketentuan</h2>
        <p>Pengelola dapat memperbarui ketentuan ini sewaktu-waktu. Dengan terus menggunakan layanan, kamu dianggap menyetujui ketentuan yang berlaku.</p>
    </section>

    <p class="note">Dengan mencentang kotak persetujuan pada halaman login atau pendaftaran, kamu menyatakan telah membaca dan menyetujui ketentuan di atas.</p>
</main>
</body>
</html>