<?php
require_once __DIR__ . '/Database.php';

/**
 * Class Permohonan
 * Mengelola pengajuan permintaan barang oleh pemohon.
 */
class Permohonan
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Menyimpan permohonan beserta daftar barangnya dalam satu transaksi.
     *
     * @param array $data  nama_pemohon, email, no_hp, id_lokasi, posisi_kerja
     * @param array $items [id_barang => jumlah]
     * @return string kode permohonan, contoh REQ-20261114-001
     */
    public function buat(array $data, array $items): string
    {
        $this->db->beginTransaction();
        try {
            $sekarang = new DateTime('now', new DateTimeZone('Asia/Jakarta'));
            $prefix   = 'REQ-' . $sekarang->format('Ymd') . '-';

            // Nomor urut hari ini (dikunci agar tidak kembar)
            $stmt = $this->db->prepare(
                "SELECT kode_permohonan FROM permohonan
                 WHERE kode_permohonan LIKE :p
                 ORDER BY kode_permohonan DESC LIMIT 1 FOR UPDATE"
            );
            $stmt->execute([':p' => $prefix . '%']);
            $terakhir = $stmt->fetchColumn();
            $urut     = $terakhir ? ((int) explode('-', $terakhir)[2]) + 1 : 1;
            $kode     = $prefix . str_pad((string) $urut, 3, '0', STR_PAD_LEFT);

            $stmt = $this->db->prepare(
                "INSERT INTO permohonan
                   (kode_permohonan, nama_pemohon, email, no_hp, id_lokasi, posisi_kerja, tanggal_pengajuan)
                 VALUES (:kode, :nama, :email, :hp, :lokasi, :posisi, :tgl)"
            );
            $stmt->execute([
                ':kode'   => $kode,
                ':nama'   => $data['nama_pemohon'],
                ':email'  => $data['email'],
                ':hp'     => $data['no_hp'],
                ':lokasi' => $data['id_lokasi'],
                ':posisi' => $data['posisi_kerja'],
                ':tgl'    => $sekarang->format('Y-m-d H:i:s'),
            ]);
            $idPermohonan = (int) $this->db->lastInsertId();

            $stmtDetail = $this->db->prepare(
                "INSERT INTO detail_permohonan (id_permohonan, id_barang, jumlah)
                 VALUES (:p, :b, :j)"
            );
            foreach ($items as $idBarang => $jumlah) {
                $stmtDetail->execute([':p' => $idPermohonan, ':b' => $idBarang, ':j' => $jumlah]);
            }

            $this->db->commit();
            return $kode;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function cariByKode(string $kode): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT p.*, l.nama_lokasi, a.nama AS nama_admin
             FROM permohonan p
             JOIN lokasi l ON l.id_lokasi = p.id_lokasi
             LEFT JOIN admin a ON a.id_admin = p.id_admin
             WHERE p.kode_permohonan = :k"
        );
        $stmt->execute([':k' => $kode]);
        return $stmt->fetch() ?: null;
    }

    public function detail(int $idPermohonan): array
    {
        $stmt = $this->db->prepare(
            "SELECT d.jumlah, b.nama_barang, b.satuan
             FROM detail_permohonan d
             JOIN barang b ON b.id_barang = d.id_barang
             WHERE d.id_permohonan = :id
             ORDER BY b.nama_barang"
        );
        $stmt->execute([':id' => $idPermohonan]);
        return $stmt->fetchAll();
    }

    /* ================= Untuk halaman admin ================= */

    public function cariById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT p.*, l.nama_lokasi, a.nama AS nama_admin
             FROM permohonan p
             JOIN lokasi l ON l.id_lokasi = p.id_lokasi
             LEFT JOIN admin a ON a.id_admin = p.id_admin
             WHERE p.id_permohonan = :id"
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /** Daftar barang pada permohonan, lengkap dengan stok saat ini. */
    public function detailDenganStok(int $idPermohonan): array
    {
        $stmt = $this->db->prepare(
            "SELECT d.jumlah, b.id_barang, b.nama_barang, b.satuan, b.stok
             FROM detail_permohonan d
             JOIN barang b ON b.id_barang = d.id_barang
             WHERE d.id_permohonan = :id
             ORDER BY b.nama_barang"
        );
        $stmt->execute([':id' => $idPermohonan]);
        return $stmt->fetchAll();
    }

    /**
     * Daftar permohonan untuk admin.
     * $filter: menunggu | belum_diambil | sudah_diambil | ditolak | semua
     */
    public function daftar(string $filter = 'menunggu', string $cari = '', int $limit = 200): array
    {
        $kondisiFilter = [
            'menunggu'      => "p.status = 'menunggu'",
            'belum_diambil' => "p.status = 'disetujui' AND p.status_pengambilan = 'belum_diambil'",
            'sudah_diambil' => "p.status = 'disetujui' AND p.status_pengambilan = 'sudah_diambil'",
            'ditolak'       => "p.status = 'ditolak'",
            'semua'         => '1=1',
        ];
        $kondisi = $kondisiFilter[$filter] ?? $kondisiFilter['menunggu'];
        $urut    = $filter === 'menunggu' ? 'ASC' : 'DESC'; // yang menunggu: terlama dulu

        $param = [];
        if ($cari !== '') {
            $kondisi .= ' AND (p.kode_permohonan LIKE :c1 OR p.nama_pemohon LIKE :c2)';
            $param[':c1'] = '%' . $cari . '%';
            $param[':c2'] = '%' . $cari . '%';
        }
        $limit = max(1, $limit);

        $sql = "SELECT p.id_permohonan, p.kode_permohonan, p.nama_pemohon, p.posisi_kerja,
                       p.status, p.status_pengambilan, p.tanggal_pengajuan, l.nama_lokasi,
                       (SELECT COUNT(*) FROM detail_permohonan d WHERE d.id_permohonan = p.id_permohonan) AS jenis,
                       (SELECT COALESCE(SUM(d.jumlah), 0) FROM detail_permohonan d WHERE d.id_permohonan = p.id_permohonan) AS total_item
                FROM permohonan p
                JOIN lokasi l ON l.id_lokasi = p.id_lokasi
                WHERE $kondisi
                ORDER BY p.tanggal_pengajuan $urut
                LIMIT $limit";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($param);
        return $stmt->fetchAll();
    }

    /** Jumlah permohonan untuk tiap tab filter. */
    public function hitungPerFilter(): array
    {
        $row = $this->db->query(
            "SELECT COUNT(*) AS semua,
                    COALESCE(SUM(status = 'menunggu'), 0) AS menunggu,
                    COALESCE(SUM(status = 'disetujui' AND status_pengambilan = 'belum_diambil'), 0) AS belum_diambil,
                    COALESCE(SUM(status = 'disetujui' AND status_pengambilan = 'sudah_diambil'), 0) AS sudah_diambil,
                    COALESCE(SUM(status = 'ditolak'), 0) AS ditolak
             FROM permohonan"
        )->fetch();
        return array_map('intval', $row);
    }

    /** Angka ringkas untuk dashboard. */
    public function statistik(): array
    {
        $hari = (new DateTime('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d');
        $stmt = $this->db->prepare(
            "SELECT COALESCE(SUM(status = 'disetujui' AND DATE(tanggal_diproses) = :h), 0) AS disetujui_hari_ini,
                    COALESCE(SUM(DATE(tanggal_pengajuan) = :h2), 0) AS masuk_hari_ini
             FROM permohonan"
        );
        $stmt->execute([':h' => $hari, ':h2' => $hari]);
        return array_map('intval', $stmt->fetch()) + $this->hitungPerFilter();
    }

    private function hasil(bool $ok, string $pesan): array
    {
        return ['ok' => $ok, 'pesan' => $pesan];
    }

    private function sekarang(): string
    {
        return (new DateTime('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s');
    }

    /**
     * Menyetujui permohonan: stok dicek dulu, lalu dikurangi (satu transaksi).
     * Jika ada barang yang stoknya kurang, seluruh persetujuan dibatalkan.
     */
    public function setujui(int $id, int $idAdmin): array
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("SELECT status FROM permohonan WHERE id_permohonan = :id FOR UPDATE");
            $stmt->execute([':id' => $id]);
            $status = $stmt->fetchColumn();

            if ($status === false) {
                $this->db->rollBack();
                return $this->hasil(false, 'Permohonan tidak ditemukan.');
            }
            if ($status !== 'menunggu') {
                $this->db->rollBack();
                return $this->hasil(false, 'Permohonan ini sudah diproses sebelumnya.');
            }

            $stmt = $this->db->prepare(
                "SELECT d.id_barang, d.jumlah, b.nama_barang, b.stok
                 FROM detail_permohonan d
                 JOIN barang b ON b.id_barang = d.id_barang
                 WHERE d.id_permohonan = :id
                 FOR UPDATE"
            );
            $stmt->execute([':id' => $id]);
            $items = $stmt->fetchAll();

            $kurang = [];
            foreach ($items as $it) {
                if ((int) $it['stok'] < (int) $it['jumlah']) {
                    $kurang[] = $it['nama_barang'] . ' (tersedia ' . $it['stok'] . ', diminta ' . $it['jumlah'] . ')';
                }
            }
            if ($kurang) {
                $this->db->rollBack();
                return $this->hasil(false, 'Stok tidak mencukupi: ' . implode('; ', $kurang) . '.');
            }

            $kurangi = $this->db->prepare("UPDATE barang SET stok = stok - :j WHERE id_barang = :b");
            foreach ($items as $it) {
                $kurangi->execute([':j' => $it['jumlah'], ':b' => $it['id_barang']]);
            }

            $upd = $this->db->prepare(
                "UPDATE permohonan
                 SET status = 'disetujui', id_admin = :a, tanggal_diproses = :t
                 WHERE id_permohonan = :id"
            );
            $upd->execute([':a' => $idAdmin, ':t' => $this->sekarang(), ':id' => $id]);

            $this->db->commit();
            return $this->hasil(true, 'Permohonan disetujui dan stok barang sudah dikurangi.');
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return $this->hasil(false, 'Terjadi kesalahan saat menyetujui permohonan.');
        }
    }

    public function tolak(int $id, int $idAdmin): array
    {
        $stmt = $this->db->prepare(
            "UPDATE permohonan
             SET status = 'ditolak', id_admin = :a, tanggal_diproses = :t
             WHERE id_permohonan = :id AND status = 'menunggu'"
        );
        $stmt->execute([':a' => $idAdmin, ':t' => $this->sekarang(), ':id' => $id]);
        return $stmt->rowCount() > 0
            ? $this->hasil(true, 'Permohonan ditolak.')
            : $this->hasil(false, 'Permohonan tidak bisa ditolak (sudah diproses atau tidak ditemukan).');
    }

    public function tandaiDiambil(int $id): array
    {
        $stmt = $this->db->prepare(
            "UPDATE permohonan
             SET status_pengambilan = 'sudah_diambil', tanggal_diambil = :t
             WHERE id_permohonan = :id AND status = 'disetujui' AND status_pengambilan = 'belum_diambil'"
        );
        $stmt->execute([':t' => $this->sekarang(), ':id' => $id]);
        return $stmt->rowCount() > 0
            ? $this->hasil(true, 'Barang ditandai sudah diambil.')
            : $this->hasil(false, 'Status pengambilan tidak bisa diubah.');
    }
}
