<?php
require_once __DIR__ . '/Database.php';

/**
 * Class Barang
 * Data barang di gudang beserta kategorinya.
 */
class Barang
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /** Semua barang, dikelompokkan per kategori: ['Alat Tulis' => [barang, ...], ...] */
    public function semuaPerKategori(): array
    {
        $rows = $this->db->query(
            "SELECT b.*, k.nama_kategori
             FROM barang b
             JOIN kategori_barang k ON k.id_kategori = b.id_kategori
             ORDER BY k.nama_kategori, b.nama_barang"
        )->fetchAll();

        $hasil = [];
        foreach ($rows as $r) {
            $hasil[$r['nama_kategori']][] = $r;
        }
        return $hasil;
    }

    /** Mengecek id barang mana saja yang benar-benar ada. */
    public function idYangAda(array $ids): array
    {
        if (!$ids) {
            return [];
        }
        $in = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare("SELECT id_barang FROM barang WHERE id_barang IN ($in)");
        $stmt->execute(array_values($ids));
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /* ================= Untuk halaman admin ================= */

    /** Stok <= nilai ini dianggap menipis. */
    public const BATAS_MENIPIS = 10;

    public function daftarKategori(): array
    {
        return $this->db->query("SELECT * FROM kategori_barang ORDER BY nama_kategori")->fetchAll();
    }

    /**
     * Daftar barang beserta stok, dengan filter pencarian, kategori, dan status stok.
     * $status: '' (semua) | 'habis' | 'menipis' | 'aman'
     */
    public function daftarStok(string $cari = '', int $idKategori = 0, string $status = ''): array
    {
        $kondisi = ['1=1'];
        $param   = [];
        if ($cari !== '') {
            $kondisi[] = 'b.nama_barang LIKE :cari';
            $param[':cari'] = '%' . $cari . '%';
        }
        if ($idKategori > 0) {
            $kondisi[] = 'b.id_kategori = :kat';
            $param[':kat'] = $idKategori;
        }
        $batas = (int) self::BATAS_MENIPIS;
        if ($status === 'habis') {
            $kondisi[] = 'b.stok = 0';
        } elseif ($status === 'menipis') {
            $kondisi[] = "b.stok BETWEEN 1 AND $batas";
        } elseif ($status === 'aman') {
            $kondisi[] = "b.stok > $batas";
        }

        $sql = "SELECT b.*, k.nama_kategori
                FROM barang b
                JOIN kategori_barang k ON k.id_kategori = b.id_kategori
                WHERE " . implode(' AND ', $kondisi) . "
                ORDER BY k.nama_kategori, b.nama_barang";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($param);
        return $stmt->fetchAll();
    }

    /** Jumlah barang: total, habis, menipis. */
    public function ringkasanStok(): array
    {
        $batas = (int) self::BATAS_MENIPIS;
        $row = $this->db->query(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(stok = 0), 0) AS habis,
                    COALESCE(SUM(stok BETWEEN 1 AND $batas), 0) AS menipis
             FROM barang"
        )->fetch();
        return array_map('intval', $row);
    }

    /** Barang dengan stok paling sedikit (untuk dashboard). */
    public function stokRendah(int $limit = 8): array
    {
        $batas = (int) self::BATAS_MENIPIS;
        $limit = max(1, $limit);
        return $this->db->query(
            "SELECT nama_barang, stok, satuan FROM barang
             WHERE stok <= $batas ORDER BY stok ASC, nama_barang LIMIT $limit"
        )->fetchAll();
    }

    /** Mengubah stok langsung ke angka tertentu (khusus super admin). */
    public function perbaruiStok(int $idBarang, int $stokBaru): bool
    {
        $stmt = $this->db->prepare("UPDATE barang SET stok = :s WHERE id_barang = :id");
        $stmt->execute([':s' => $stokBaru, ':id' => $idBarang]);
        return $stmt->rowCount() > 0;
    }
}
