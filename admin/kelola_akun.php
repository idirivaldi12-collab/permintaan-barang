<?php
require_once __DIR__ . '/../includes/admin_init.php';
Admin::wajibSuperAdmin();

$daftar  = (new Admin())->semua();
$idSaya  = (int) $_SESSION['id_admin'];

$judul     = 'Kelola Akun';
$menuAktif = 'akun';
require __DIR__ . '/../includes/admin_header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-3">
    <div>
        <h2 class="page-title">Kelola Akun</h2>
        <p class="page-sub">Tambah admin baru, ubah username, atur ulang password, dan nonaktifkan akun.</p>
    </div>
    <button type="button" class="btn btn-green px-4 py-2" data-bs-toggle="modal" data-bs-target="#modalTambah">+ Tambah admin</button>
</div>

<div class="table-card">
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr><th>Nama</th><th>Username</th><th>Role</th><th>Status</th><th>Dibuat</th><th class="text-end">Aksi</th></tr>
            </thead>
            <tbody>
            <?php foreach ($daftar as $a): $aktif = $a['status_aktif'] === 'aktif'; ?>
                <tr>
                    <td class="fw-semibold">
                        <?= e($a['nama']) ?>
                        <?php if ((int) $a['id_admin'] === $idSaya): ?><span class="badge text-bg-light border">Anda</span><?php endif; ?>
                    </td>
                    <td class="font-monospace small"><?= e($a['username']) ?></td>
                    <td><span class="badge rounded-pill text-bg-<?= $a['role'] === 'super_admin' ? 'primary' : 'secondary' ?>"><?= e(labelRole($a['role'])) ?></span></td>
                    <td><span class="badge rounded-pill text-bg-<?= $aktif ? 'success' : 'danger' ?>"><?= $aktif ? 'Aktif' : 'Nonaktif' ?></span></td>
                    <td class="small text-nowrap"><?= e(formatTanggal($a['created_at'], false)) ?></td>
                    <td class="text-end text-nowrap">
                        <button type="button" class="btn btn-sm btn-soft py-1 btn-edit"
                                data-id="<?= (int) $a['id_admin'] ?>"
                                data-nama="<?= e($a['nama']) ?>"
                                data-username="<?= e($a['username']) ?>">Edit</button>
                        <button type="button" class="btn btn-sm btn-soft py-1 btn-pass"
                                data-id="<?= (int) $a['id_admin'] ?>"
                                data-nama="<?= e($a['nama']) ?>">Password</button>
                        <?php if ($a['role'] !== 'super_admin'): ?>
                            <form method="post" action="proses_akun.php" class="d-inline"
                                  onsubmit="return confirm('<?= $aktif ? 'Nonaktifkan' : 'Aktifkan' ?> akun <?= e($a['username']) ?>?')">
                                <?= csrfField() ?>
                                <input type="hidden" name="aksi" value="status">
                                <input type="hidden" name="id" value="<?= (int) $a['id_admin'] ?>">
                                <input type="hidden" name="status" value="<?= $aktif ? 'nonaktif' : 'aktif' ?>">
                                <button class="btn btn-sm py-1 <?= $aktif ? 'btn-outline-danger' : 'btn-outline-success' ?>" style="border-radius:10px">
                                    <?= $aktif ? 'Nonaktifkan' : 'Aktifkan' ?>
                                </button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal tambah -->
<div class="modal fade" id="modalTambah" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="post" action="proses_akun.php" style="border-radius:16px" autocomplete="off">
            <?= csrfField() ?>
            <input type="hidden" name="aksi" value="tambah">
            <div class="modal-header"><h5 class="modal-title">Tambah Admin Baru</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label">Nama</label><input type="text" name="nama" class="form-control" maxlength="100" required></div>
                <div class="mb-3"><label class="form-label">Username</label><input type="text" name="username" class="form-control" maxlength="30" pattern="[A-Za-z0-9_]{4,30}" required>
                    <div class="form-text">4-30 karakter: huruf, angka, atau garis bawah.</div></div>
                <div class="mb-3"><label class="form-label">Password</label><input type="password" name="password" class="form-control" minlength="8" required>
                    <div class="form-text">Minimal 8 karakter.</div></div>
                <div class="mb-1"><label class="form-label">Ulangi password</label><input type="password" name="konfirmasi" class="form-control" minlength="8" required></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-soft" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-navy px-4">Simpan</button></div>
        </form>
    </div>
</div>

<!-- Modal edit -->
<div class="modal fade" id="modalEdit" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="post" action="proses_akun.php" style="border-radius:16px" autocomplete="off">
            <?= csrfField() ?>
            <input type="hidden" name="aksi" value="ubah">
            <input type="hidden" name="id" id="eId">
            <div class="modal-header"><h5 class="modal-title">Edit Akun</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label">Nama</label><input type="text" name="nama" id="eNama" class="form-control" maxlength="100" required></div>
                <div class="mb-1"><label class="form-label">Username</label><input type="text" name="username" id="eUsername" class="form-control" maxlength="30" pattern="[A-Za-z0-9_]{4,30}" required></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-soft" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-navy px-4">Simpan</button></div>
        </form>
    </div>
</div>

<!-- Modal password -->
<div class="modal fade" id="modalPass" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="post" action="proses_akun.php" style="border-radius:16px" autocomplete="off">
            <?= csrfField() ?>
            <input type="hidden" name="aksi" value="password">
            <input type="hidden" name="id" id="pId">
            <div class="modal-header"><h5 class="modal-title">Atur Ulang Password</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body">
                <p class="fw-semibold mb-3" id="pNama"></p>
                <div class="mb-3"><label class="form-label">Password baru</label><input type="password" name="password" class="form-control" minlength="8" required><div class="form-text">Minimal 8 karakter.</div></div>
                <div class="mb-1"><label class="form-label">Ulangi password baru</label><input type="password" name="konfirmasi" class="form-control" minlength="8" required></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-soft" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-navy px-4">Simpan</button></div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
<script>
document.addEventListener('click', function (ev) {
    const edit = ev.target.closest('.btn-edit');
    if (edit) {
        document.getElementById('eId').value = edit.dataset.id;
        document.getElementById('eNama').value = edit.dataset.nama;
        document.getElementById('eUsername').value = edit.dataset.username;
        new bootstrap.Modal(document.getElementById('modalEdit')).show();
        return;
    }
    const pass = ev.target.closest('.btn-pass');
    if (pass) {
        document.getElementById('pId').value = pass.dataset.id;
        document.getElementById('pNama').textContent = pass.dataset.nama;
        new bootstrap.Modal(document.getElementById('modalPass')).show();
    }
});
</script>
