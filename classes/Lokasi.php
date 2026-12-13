<?php
require_once __DIR__ . '/Database.php';

/**
 * Class Lokasi
 * Data tempat kerja pemohon (gedung, kecamatan, MPP, RSUD, gerai).
 */
class Lokasi
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public function semua(): array
    {
        return $this->db->query(
            "SELECT * FROM lokasi
             ORDER BY FIELD(jenis_lokasi,'gedung','mpp','rsud','gerai','kecamatan'), id_lokasi"
        )->fetchAll();
    }

    public function cari(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM lokasi WHERE id_lokasi = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Daftar pilihan posisi kerja untuk sebuah lokasi.
     * Mengembalikan null jika posisi tidak ditentukan (diisi bebas, mis. kecamatan).
     */
    public static function daftarPosisi(array $lokasi): ?array
    {
        $jumlah = $lokasi['jumlah_posisi'];
        if ($jumlah === null) {
            return null;
        }

        $daftar = [];
        if ($lokasi['kode_lokasi'] === 'GD-B') {
            for ($i = 1; $i <= $jumlah; $i++) {
                $daftar[] = "Meja $i";
            }
        } elseif ($lokasi['kode_lokasi'] === 'GD-G') {
            for ($i = 1; $i <= 24; $i++) {
                $daftar[] = "Loket $i";
            }
            for ($i = 1; $i <= 4; $i++) {
                $daftar[] = "Loket Verifikasi $i";
            }
        } else {
            for ($i = 1; $i <= $jumlah; $i++) {
                $daftar[] = "Loket $i";
            }
        }
        return $daftar;
    }
}
