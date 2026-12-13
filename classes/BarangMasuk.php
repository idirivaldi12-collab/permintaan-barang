<?php
require_once __DIR__ . '/Database.php';

/**
 * Class BarangMasuk
 * Mencatat suplai barang ke gudang. Setiap pencatatan menambah stok barang.
 */
class BarangMasuk
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /** Mencatat barang masuk dan menambah stok dalam satu transaksi. */
    public function tambah(int $idBarang, int $idAdmin, int $jumlah, string $tanggal, string $keterangan): array
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("SELECT nama_barang FROM barang WHERE id_barang = :id FOR UPDATE");
            $stmt->execute([':id' => $idBarang]);
            $nama = $stmt->fetchColumn();
            if ($nama === false) {
                $this->db->rollBack();
                return ['ok' => false, 'pesan' => 'Barang tidak ditemukan.'];
            }

            $stmt = $this->db->prepare(
                "INSERT INTO barang_masuk (id_barang, id_admin, jumlah, tanggal_masuk, keterangan)
                 VALUES (:b, :a, :j, :t, :k)"
            );
            $stmt->execute([
                ':b' => $idBarang, ':a' => $idAdmin, ':j' => $jumlah, ':t' => $tanggal,
                ':k' => $keterangan !== '' ? $keterangan : null,
            ]);

            $stmt = $this->db->prepare("UPDATE barang SET stok = stok + :j WHERE id_barang = :b");
            $stmt->execute([':j' => $jumlah, ':b' => $idBarang]);

            $this->db->commit();
            return ['ok' => true, 'pesan' => "Barang masuk dicatat: $nama +$jumlah. Stok sudah bertambah."];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return ['ok' => false, 'pesan' => 'Terjadi kesalahan saat menyimpan barang masuk.'];
        }
    }

    public function daftar(string $dari, string $sampai, int $idBarang = 0): array
    {
        $sql = "SELECT m.*, b.nama_barang, b.satuan, a.nama AS nama_admin
                FROM barang_masuk m
                JOIN barang b ON b.id_barang = m.id_barang
                JOIN admin a ON a.id_admin = m.id_admin
                WHERE m.tanggal_masuk BETWEEN :d AND :s";
        $param = [':d' => $dari, ':s' => $sampai];
        if ($idBarang > 0) {
            $sql .= " AND m.id_barang = :b";
            $param[':b'] = $idBarang;
        }
        $sql .= " ORDER BY m.tanggal_masuk DESC, m.id_masuk DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($param);
        return $stmt->fetchAll();
    }
}
