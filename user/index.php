<?php
// Halaman awal pemohon: halaman kosong dengan satu lingkaran di tengah.
// Pemohon harus mengklik lingkaran itu dulu untuk membuka form permohonan.
session_start();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Permintaan Barang - Dukcapil Kabupaten Karawang</title>
    <link rel="icon" type="image/png" href="../assets/img/logo-dukcapil.png">
    <style>
        * { box-sizing: border-box; }
        html, body { height: 100%; margin: 0; }
        body {
            display: grid; place-items: center; background: #eef3f6;
            font-family: system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
        }
        .lingkaran {
            --d: min(72vw, 320px);
            width: var(--d); height: var(--d); flex-shrink: 0; padding: 0; border-radius: 50%;
            display: flex; align-items: center; justify-content: center; text-align: center;
            background: #0b3a5c; color: #fff; text-decoration: none;
            transition: transform .2s ease, background .2s ease; -webkit-tap-highlight-color: transparent;
        }
        .lingkaran span {
            display: block; max-width: 72%;
            font-weight: 800; font-size: clamp(1.1rem, 4.6vw, 1.5rem); line-height: 1.3;
        }
        .lingkaran:hover { background: #0d4a73; transform: scale(1.04); }
        .lingkaran:active { transform: scale(.97); }
        .lingkaran:focus-visible { outline: 4px solid #a5c83b; outline-offset: 6px; }
    </style>
</head>
<body>
    <a href="mulai.php" class="lingkaran" aria-label="Klik untuk mengajukan permohonan"><span>Klik untuk mengajukan permohonan</span></a>
</body>
</html>
