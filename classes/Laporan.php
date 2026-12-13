<?php
require_once __DIR__ . '/Database.php';

/**
 * Class Laporan
 * Kumpulan query rekapitulasi untuk halaman laporan dan cetak.
 * Semua rekap barang keluar berasal dari permohonan yang sudah DISETUJUI.
 */
class Laporan
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /** Rincian barang keluar (satu baris per barang per permohonan). */
    public function barangKeluar(string $dari, string $sampai, string $ambil = ''): array
    {
        $sql = "SELECT p.kode_permohonan, p.nama_pemohon, p.posisi_kerja, p.tanggal_diproses,
                       p.status_pengambilan, l.nama_lokasi, a.nama AS nama_admin,
                       b.nama_barang, b.satuan, d.jumlah
                FROM permohonan p
                JOIN detail_permohonan d ON d.id_permohonan = p.id_permohonan
                JOIN barang b ON b.id_barang = d.id_barang
                JOIN lokasi l ON l.id_lokasi = p.id_lokasi
                LEFT JOIN admin a ON a.id_admin = p.id_admin
                WHERE p.status = 'disetujui' AND DATE(p.tanggal_diproses) BETWEEN :d AND :s";
        $param = [':d' => $dari, ':s' => $sampai];
        if (in_array($ambil, ['belum_diambil', 'sudah_diambil'], true)) {
            $sql .= " AND p.status_pengambilan = :a";
            $param[':a'] = $ambil;
        }
        $sql .= " ORDER BY p.tanggal_diproses DESC, p.kode_permohonan, b.nama_barang";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($param);
        return $stmt->fetchAll();
    }

    /** Total barang keluar per jenis barang. */
    public function keluarPerBarang(string $dari, string $sampai): array
    {
        $stmt = $this->db->prepare(
            "SELECT b.nama_barang, b.satuan, SUM(d.jumlah) AS total,
                    COUNT(DISTINCT p.id_permohonan) AS jml_permohonan
             FROM permohonan p
             JOIN detail_permohonan d ON d.id_permohonan = p.id_permohonan
             JOIN barang b ON b.id_barang = d.id_barang
             WHERE p.status = 'disetujui' AND DATE(p.tanggal_diproses) BETWEEN :d AND :s
             GROUP BY b.id_barang, b.nama_barang, b.satuan
             ORDER BY total DESC, b.nama_barang"
        );
        $stmt->execute([':d' => $dari, ':s' => $sampai]);
        return $stmt->fetchAll();
    }

    /** Pergerakan tiap barang pada periode: masuk, keluar, dan stok saat ini. */
    public function riwayatBarang(string $dari, string $sampai, string $cari = '', bool $hanyaBergerak = true): array
    {
        $sql = "SELECT b.id_barang, b.nama_barang, b.satuan, b.stok, k.nama_kategori,
                       COALESCE((SELECT SUM(m.jumlah) FROM barang_masuk m
                                 WHERE m.id_barang = b.id_barang
                                   AND m.tanggal_masuk BETWEEN :d1 AND :s1), 0) AS masuk,
                       COALESCE((SELECT SUM(d.jumlah) FROM detail_permohonan d
                                 JOIN permohonan p ON p.id_permohonan = d.id_permohonan
                                 WHERE d.id_barang = b.id_barang AND p.status = 'disetujui'
                                   AND DATE(p.tanggal_diproses) BETWEEN :d2 AND :s2), 0) AS keluar
                FROM barang b
                JOIN kategori_barang k ON k.id_kategori = b.id_kategori
                WHERE 1=1";
        $param = [':d1' => $dari, ':s1' => $sampai, ':d2' => $dari, ':s2' => $sampai];
        if ($cari !== '') {
            $sql .= " AND b.nama_barang LIKE :c";
            $param[':c'] = '%' . $cari . '%';
        }
        if ($hanyaBergerak) {
            $sql .= " HAVING masuk > 0 OR keluar > 0";
        }
        $sql .= " ORDER BY k.nama_kategori, b.nama_barang";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($param);
        return $stmt->fetchAll();
    }

    /** Rekap permohonan pada periode (tanggal pengajuan), beserta daftar barangnya. */
    public function permohonanPeriode(string $dari, string $sampai, string $status = ''): array
    {
        $this->db->exec("SET SESSION group_concat_max_len = 16384");

        $sql = "SELECT p.kode_permohonan, p.nama_pemohon, p.posisi_kerja, p.status, p.status_pengambilan,
                       p.tanggal_pengajuan, p.tanggal_diproses, l.nama_lokasi, a.nama AS nama_admin,
                       (SELECT GROUP_CONCAT(CONCAT(b.nama_barang, ' (', d.jumlah, ' ', b.satuan, ')')
                                            ORDER BY b.nama_barang SEPARATOR '; ')
                        FROM detail_permohonan d
                        JOIN barang b ON b.id_barang = d.id_barang
                        WHERE d.id_permohonan = p.id_permohonan) AS daftar_barang
                FROM permohonan p
                JOIN lokasi l ON l.id_lokasi = p.id_lokasi
                LEFT JOIN admin a ON a.id_admin = p.id_admin
                WHERE DATE(p.tanggal_pengajuan) BETWEEN :d AND :s";
        $param = [':d' => $dari, ':s' => $sampai];
        if (in_array($status, ['menunggu', 'disetujui', 'ditolak'], true)) {
            $sql .= " AND p.status = :st";
            $param[':st'] = $status;
        }
        $sql .= " ORDER BY p.tanggal_pengajuan ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($param);
        return $stmt->fetchAll();
    }
}
