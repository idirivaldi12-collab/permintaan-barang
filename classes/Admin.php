<?php
require_once __DIR__ . '/Database.php';

/**
 * Class Admin
 * Mengelola akun petugas gudang: login, logout, cek hak akses (role),
 * dan penambahan admin baru (khusus super admin).
 */
class Admin
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    /* ---------- Autentikasi ---------- */

    public function login(string $username, string $password): bool
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM admin WHERE username = :u AND status_aktif = 'aktif' LIMIT 1"
        );
        $stmt->execute([':u' => $username]);
        $akun = $stmt->fetch();

        if ($akun && password_verify($password, $akun['password'])) {
            session_regenerate_id(true);
            $_SESSION['id_admin'] = $akun['id_admin'];
            $_SESSION['nama']     = $akun['nama'];
            $_SESSION['username'] = $akun['username'];
            $_SESSION['role']     = $akun['role'];
            return true;
        }
        return false;
    }

    public function logout(): void
    {
        $_SESSION = [];
        session_destroy();
    }

    /* ---------- Pengecekan akses (dipanggil di awal tiap halaman admin) ---------- */

    public static function sudahLogin(): bool
    {
        return isset($_SESSION['id_admin']);
    }

    public static function isSuperAdmin(): bool
    {
        return ($_SESSION['role'] ?? '') === 'super_admin';
    }

    /** Wajib login, jika tidak diarahkan ke halaman login. */
    public static function wajibLogin(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (!self::sudahLogin()) {
            header('Location: login.php');
            exit;
        }
    }

    /** Wajib super admin, jika bukan diarahkan ke dashboard. */
    public static function wajibSuperAdmin(): void
    {
        self::wajibLogin();
        if (!self::isSuperAdmin()) {
            header('Location: dashboard.php?pesan=akses_ditolak');
            exit;
        }
    }

    /* ---------- Kelola akun ---------- */

    public function tambah(string $nama, string $username, string $password, string $role = 'admin'): bool
    {
        $cek = $this->db->prepare("SELECT COUNT(*) FROM admin WHERE username = :u");
        $cek->execute([':u' => $username]);
        if ($cek->fetchColumn() > 0) {
            return false; // username sudah dipakai
        }

        $stmt = $this->db->prepare(
            "INSERT INTO admin (nama, username, password, role)
             VALUES (:nama, :u, :p, :role)"
        );
        return $stmt->execute([
            ':nama' => $nama,
            ':u'    => $username,
            ':p'    => password_hash($password, PASSWORD_DEFAULT),
            ':role' => $role,
        ]);
    }

    public function semua(): array
    {
        return $this->db->query(
            "SELECT id_admin, nama, username, role, status_aktif, created_at
             FROM admin ORDER BY role, id_admin"
        )->fetchAll();
    }

    /* ---------- Kelola akun lanjutan (khusus super admin) ---------- */

    public function cari(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT id_admin, nama, username, role, status_aktif FROM admin WHERE id_admin = :id"
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function usernameDipakai(string $username, int $kecualiId = 0): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM admin WHERE username = :u AND id_admin <> :id"
        );
        $stmt->execute([':u' => $username, ':id' => $kecualiId]);
        return $stmt->fetchColumn() > 0;
    }

    public function ubahProfil(int $id, string $nama, string $username): array
    {
        if (!$this->cari($id)) {
            return ['ok' => false, 'pesan' => 'Akun tidak ditemukan.'];
        }
        if ($this->usernameDipakai($username, $id)) {
            return ['ok' => false, 'pesan' => 'Username sudah dipakai akun lain.'];
        }
        $stmt = $this->db->prepare(
            "UPDATE admin SET nama = :n, username = :u WHERE id_admin = :id"
        );
        $stmt->execute([':n' => $nama, ':u' => $username, ':id' => $id]);

        // Jika yang diubah adalah akun yang sedang login, perbarui sesinya
        if (isset($_SESSION['id_admin']) && (int) $_SESSION['id_admin'] === $id) {
            $_SESSION['nama']     = $nama;
            $_SESSION['username'] = $username;
        }
        return ['ok' => true, 'pesan' => 'Data akun berhasil diperbarui.'];
    }

    public function ubahPassword(int $id, string $passwordBaru): bool
    {
        $stmt = $this->db->prepare("UPDATE admin SET password = :p WHERE id_admin = :id");
        $stmt->execute([':p' => password_hash($passwordBaru, PASSWORD_DEFAULT), ':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    /** Mengaktifkan / menonaktifkan akun. Akun super admin dan akun sendiri tidak bisa dinonaktifkan. */
    public function ubahStatus(int $id, string $status, int $idPelaku): array
    {
        $akun = $this->cari($id);
        if (!$akun) {
            return ['ok' => false, 'pesan' => 'Akun tidak ditemukan.'];
        }
        if ($status === 'nonaktif') {
            if ($id === $idPelaku) {
                return ['ok' => false, 'pesan' => 'Anda tidak bisa menonaktifkan akun Anda sendiri.'];
            }
            if ($akun['role'] === 'super_admin') {
                return ['ok' => false, 'pesan' => 'Akun super admin tidak bisa dinonaktifkan.'];
            }
        }
        $stmt = $this->db->prepare("UPDATE admin SET status_aktif = :s WHERE id_admin = :id");
        $stmt->execute([':s' => $status, ':id' => $id]);
        return ['ok' => true, 'pesan' => 'Akun ' . $akun['username'] . ($status === 'aktif' ? ' diaktifkan.' : ' dinonaktifkan.')];
    }
}
