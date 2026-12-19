<?php
declare(strict_types=1);

require_once __DIR__ . '/koneksi.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) {
    set_flash('error', 'Error', 'ID produk tidak valid atau tidak ditemukan.');
    header('Location: index.php');
    exit;
}

$produkModel = new Produk($conn);

try {
    $produk = $produkModel->cariId((int) $id);
} catch (Throwable $e) {
    error_log('[SIMASET ubah_produk.php] ' . $e->getMessage());
    set_flash('error', 'Kesalahan Sistem', 'Gagal memuat data produk.');
    header('Location: index.php');
    exit;
}

if (!$produk) {
    set_flash('error', 'Data Tidak Ditemukan', 'Data produk dengan ID tersebut tidak ditemukan.');
    header('Location: index.php');
    exit;
}

$errors     = [];
$namaProduk = (string) $produk['nama_produk'];
$hargaRaw   = (string) $produk['harga'];
$stokRaw    = (string) $produk['stok'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $namaProduk = clean_text((string) ($_POST['nama_produk'] ?? ''));
    $hargaRaw   = trim((string) ($_POST['harga'] ?? ''));
    $stokRaw    = trim((string) ($_POST['stok'] ?? ''));

    if ($namaProduk === '') {
        $errors[] = 'Nama produk wajib diisi.';
    } elseif (mb_strlen($namaProduk) > 100) {
        $errors[] = 'Nama produk maksimal 100 karakter.';
    }

    if ($hargaRaw === '' || filter_var($hargaRaw, FILTER_VALIDATE_INT) === false) {
        $errors[] = 'Harga harus berupa angka bulat yang valid.';
    } elseif ((int) $hargaRaw < 0) {
        $errors[] = 'Harga tidak boleh negatif.';
    }

    if ($stokRaw === '' || filter_var($stokRaw, FILTER_VALIDATE_INT) === false) {
        $errors[] = 'Stok harus berupa angka bulat yang valid.';
    } elseif ((int) $stokRaw < 0) {
        $errors[] = 'Stok harus bernilai 0 atau lebih (>= 0).';
    }

    if (empty($errors)) {
        try {
            if ($produkModel->ubah((int) $id, $namaProduk, (int) $hargaRaw, (int) $stokRaw)) {
                set_flash('success', 'Berhasil', 'Data produk berhasil diperbarui.');
                header('Location: index.php');
                exit;
            }
            $errors[] = 'Gagal memperbarui data produk.';
        } catch (Throwable $e) {
            error_log('[SIMASET ubah_produk.php] ' . $e->getMessage());
            $errors[] = 'Terjadi kesalahan saat memperbarui data produk.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ubah Produk - SIMASET</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>body { background-color: #F7F4D5; }</style>
</head>
<body>
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0 fw-semibold">Ubah Produk #<?= (int) $id ?></h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="" novalidate>
                        <div class="mb-3">
                            <label for="nama_produk" class="form-label">Nama Produk <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="nama_produk" name="nama_produk"
                                   maxlength="100" value="<?= htmlspecialchars($namaProduk, ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="harga" class="form-label">Harga <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="harga" name="harga"
                                   min="0" step="1" value="<?= htmlspecialchars($hargaRaw, ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="stok" class="form-label">Stok <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="stok" name="stok"
                                   min="0" step="1" value="<?= htmlspecialchars($stokRaw, ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                            <a href="index.php" class="btn btn-secondary">Batal</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if (!empty($errors)): ?>
<script>
Swal.fire({
    icon: 'error',
    title: 'Validasi Gagal',
    html: <?= json_encode(implode('<br>', array_map('htmlspecialchars', $errors))) ?>,
    confirmButtonColor: '#dc3545'
});
</script>
<?php endif; ?>
</body>
</html>