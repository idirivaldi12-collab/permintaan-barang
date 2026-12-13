<?php
/** Fungsi bantu yang dipakai bersama oleh halaman admin. */

date_default_timezone_set('Asia/Jakarta');

if (!function_exists('e')) {
    function e($teks): string
    {
        return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
    }
}

function mulaiSesi(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

/* ---------- Pesan sekali tampil (flash) ---------- */
function flash(string $tipe, string $pesan): void
{
    mulaiSesi();
    $_SESSION['flash'] = ['tipe' => $tipe, 'pesan' => $pesan];
}

function ambilFlash(): ?array
{
    mulaiSesi();
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

/* ---------- Perlindungan CSRF untuk form POST ---------- */
function csrfToken(): string
{
    mulaiSesi();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrfToken()) . '">';
}

function cekCsrf(): bool
{
    mulaiSesi();
    return isset($_POST['csrf'], $_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], (string) $_POST['csrf']);
}

/* ---------- Tampilan ---------- */
function formatTanggal(?string $t, bool $denganJam = true): string
{
    if (!$t) {
        return '-';
    }
    return date($denganJam ? 'd/m/Y H:i' : 'd/m/Y', strtotime($t));
}

function labelRole(string $role): string
{
    return $role === 'super_admin' ? 'Super Admin' : 'Admin';
}

function badgeStatus(string $status): string
{
    $map = [
        'menunggu'  => ['warning', 'Menunggu'],
        'disetujui' => ['success', 'Disetujui'],
        'ditolak'   => ['danger',  'Ditolak'],
    ];
    [$warna, $teks] = $map[$status] ?? ['secondary', $status];
    return '<span class="badge rounded-pill text-bg-' . $warna . '">' . e($teks) . '</span>';
}

function badgePengambilan(string $status, string $ambil): string
{
    if ($status !== 'disetujui') {
        return '<span class="text-muted">-</span>';
    }
    return $ambil === 'sudah_diambil'
        ? '<span class="badge rounded-pill text-bg-success">Sudah diambil</span>'
        : '<span class="badge rounded-pill text-bg-info">Belum diambil</span>';
}


/* ---------- Tanggal & periode laporan ---------- */
function validTanggal(string $t): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $t);
    return $d && $d->format('Y-m-d') === $t;
}

/** Mengambil ?dari=&sampai= dari URL; bawaan: awal bulan ini sampai hari ini. */
function periodeDariGet(): array
{
    $dari   = (string) ($_GET['dari'] ?? '');
    $sampai = (string) ($_GET['sampai'] ?? '');
    if (!validTanggal($dari)) {
        $dari = date('Y-m-01');
    }
    if (!validTanggal($sampai)) {
        $sampai = date('Y-m-d');
    }
    if ($dari > $sampai) {
        [$dari, $sampai] = [$sampai, $dari];
    }
    return [$dari, $sampai];
}

function tanggalIndo(string $ymd): string
{
    $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
              'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $t = strtotime($ymd);
    return date('j', $t) . ' ' . $bulan[(int) date('n', $t)] . ' ' . date('Y', $t);
}

function teksPeriode(string $dari, string $sampai): string
{
    return tanggalIndo($dari) . ' s.d. ' . tanggalIndo($sampai);
}

/* ---------- Kop & tanda tangan untuk cetak laporan ---------- */
function kopLaporan(string $judul, string $periode = ''): string
{
    $html  = '<div class="print-only kop">';
    $html .= '<img src="../assets/img/logo-dukcapil.png" class="kop-logo" alt="">';
    $html .= '<div class="kop-teks"><div>PEMERINTAH KABUPATEN KARAWANG</div>';
    $html .= '<div class="kop-dinas">DINAS KEPENDUDUKAN DAN PENCATATAN SIPIL</div>';
    $html .= '<div>Bidang Administrasi Kependudukan</div></div></div>';
    $html .= '<div class="print-only judul-laporan"><h5>' . e($judul) . '</h5>';
    if ($periode !== '') {
        $html .= '<div>Periode: ' . e($periode) . '</div>';
    }
    $html .= '</div>';
    return $html;
}

function ttdLaporan(): string
{
    return '<div class="print-only ttd"><div>Karawang, ' . e(tanggalIndo(date('Y-m-d'))) . '</div>'
         . '<div>Petugas Gudang</div><div class="ttd-spasi"></div>'
         . '<div class="fw-bold">' . e($_SESSION['nama'] ?? '') . '</div></div>';
}
