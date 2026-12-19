<?php
declare(strict_types=1);

require_once __DIR__ . '/koneksi.php';

$flash = get_flash();
$penggunaList = [];
$produkList   = [];

try {
    $penggunaModel = new Pengguna($conn);
    $produkModel   = new Produk($conn);

    $penggunaList = $penggunaModel->semua();
    $produkList   = $produkModel->semua();
} catch (Throwable $e) {
    error_log('[SIMASET index.php] ' . $e->getMessage());
    if (!$flash) {
        $flash = [
            'icon'  => 'error',
            'title' => 'Kesalahan Sistem',
            'text'  => 'Gagal memuat data dari basis data.',
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIMASET - Manajemen Pengguna &amp; Produk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body {
            background-color: #F7F4D5;
        }
        .navbar-simaset {
            background-color: #0A3323 !important;
        }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark navbar-simaset mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">SIMASET</a>
        <span class="navbar-text text-light small"></span>
    </div>
</nav>

<div class="container pb-5">
    <!-- Tabel Pengguna -->
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
            <h5 class="mb-0 fw-semibold">Data Pengguna</h5>
            <a href="tambah_pengguna.php" class="btn btn-primary btn-sm">+ Tambah Pengguna</a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 80px;">ID</th>
                            <th>Nama</th>
                            <th>Email</th>
                            <th style="width: 170px;" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($penggunaList)): ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">Tidak ada data...</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($penggunaList as $u): ?>
                                <tr>
                                    <td><?= (int) $u['id_pengguna'] ?></td>
                                    <td><?= htmlspecialchars((string) $u['nama'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars((string) $u['email'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center gap-1">
                                            <a href="ubah_pengguna.php?id=<?= (int) $u['id_pengguna'] ?>" class="btn btn-warning btn-sm">Edit</a>
                                            <button type="button"
                                                    class="btn btn-danger btn-sm btn-hapus"
                                                    data-url="hapus_pengguna.php?id=<?= (int) $u['id_pengguna'] ?>"
                                                    data-label="<?= htmlspecialchars((string) $u['nama'], ENT_QUOTES, 'UTF-8') ?>">
                                                Hapus
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Tabel Produk -->
     
                        <?php else: ?>
                            <?php foreach ($produkList as $p): ?>
                                <tr>
                                    <td><?= (int) $p['id_produk'] ?></td>
                                    <td><?= htmlspecialchars((string) $p['nama_produk'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>Rp <?= number_format((int) $p['harga'], 0, ',', '.') ?></td>
                                    <td><?= (int) $p['stok'] ?></td>
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center gap-1">
                                            <a href="ubah_produk.php?id=<?= (int) $p['id_produk'] ?>" class="btn btn-warning btn-sm">Edit</a>
                                            <button type="button"
                                                    class="btn btn-danger btn-sm btn-hapus"
                                                    data-url="hapus_produk.php?id=<?= (int) $p['id_produk'] ?>"
                                                    data-label="<?= htmlspecialchars((string) $p['nama_produk'], ENT_QUOTES, 'UTF-8') ?>">
                                                Hapus
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
<?php if ($flash): ?>
Swal.fire({
    icon: <?= json_encode($flash['icon']) ?>,
    title: <?= json_encode($flash['title']) ?>,
    text: <?= json_encode($flash['text']) ?>,
    confirmButtonColor: '#0d6efd'
});
<?php endif; ?>

document.querySelectorAll('.btn-hapus').forEach((button) => {
    button.addEventListener('click', function () {
        const url = this.dataset.url;
        const label = this.dataset.label;

        Swal.fire({
            title: 'Konfirmasi Hapus',
            text: `Apakah Anda yakin ingin menghapus "${label}"?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = url;
            }
        });
    });
});
</script>
</body>
</html>