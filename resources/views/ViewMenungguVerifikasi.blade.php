<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Menunggu Verifikasi · GOR Kamandanoe</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/menungguverifikasi.css') }}">
</head>
<body class="verify-page">
    <div class="verify-outer">
        <h1>Menunggu Verifikasi</h1>
        <div class="verify-inner">
            <div class="verify-label">Total Transaksi</div>
            <div class="verify-amount">{{ $totalFormatted }}</div>
            <div class="loader" aria-label="Memuat"></div>
            <a href="{{ route('pembayaran.riwayat') }}" class="btn-cek-status">cek status</a>
        </div>
    </div>

    <script>
    (function () {
        const statusUrl = @json(route('pembayaran.menunggu.status', ['id' => $pembayaran->id_pembayaran]));

        async function cekStatusPembayaran() {
            try {
                const response = await fetch(statusUrl, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    cache: 'no-store'
                });

                if (!response.ok) return;

                const data = await response.json();
                if (data.redirect_url) {
                    window.location.href = data.redirect_url;
                }
            } catch (e) {
                // Abaikan error jaringan sementara; akan dicoba lagi pada interval berikutnya
            }
        }

        // Cek berkala setiap 5 detik selama halaman terbuka
        const intervalId = setInterval(cekStatusPembayaran, 5000);

        // Cek langsung saat user kembali membuka tab ini setelah beraktivitas di tempat lain
        document.addEventListener('visibilitychange', function () {
            if (!document.hidden) {
                cekStatusPembayaran();
            }
        });

        window.addEventListener('beforeunload', function () {
            clearInterval(intervalId);
        });
    })();
    </script>
</body>
</html>