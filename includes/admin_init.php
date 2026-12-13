<?php
/**
 * Dipanggil PALING AWAL di setiap halaman admin (sebelum ada output HTML):
 * memuat class, fungsi bantu, dan memastikan pengguna sudah login.
 */
require_once __DIR__ . '/../classes/Admin.php';
require_once __DIR__ . '/helpers.php';

Admin::wajibLogin();
