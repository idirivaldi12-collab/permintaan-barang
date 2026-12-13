<?php
// Dipanggil saat pemohon mengklik lingkaran di halaman awal:
// memberi izin membuka form, lalu mengarahkan ke form permohonan.
session_start();
$_SESSION['boleh_ajukan'] = true;
header('Location: ajukan.php');
exit;
