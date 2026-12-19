<?php
declare(strict_types=1);

require_once __DIR__ . '/koneksi.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) {
    set_flash('error', 'Error', 'ID pengguna tidak valid atau tidak ditemukan.');
    header('Location: index.php');
    exit;
}

$penggunaModel = new Pengguna($conn);

try {
    $pengguna = $penggunaModel->cariId((int) $id);
} catch (Throwable $e) {
    error_log('[SIMASET ubah_pengguna.php] ' . $e->getMessage());
    set_flash('error', 'Kesalahan Sistem', 'Gagal memuat data pengguna.');
    header('Location: index.php');
    exit;
}

if (!$pengguna) {
    set_flash('error', 'Data Tidak Ditemukan', 'Data pengguna dengan ID tersebut tidak ditemukan.');
    header('Location: index.php');
    exit;
}

$errors = [];
$nama   = (string) $pengguna['nama'];
$email  = (string) $pengguna['email'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama  = clean_text((string) ($_POST['nama'] ?? ''));
    $email = clean_text((string) ($_POST['email'] ?? ''));

    if ($nama === '') {
        $errors[] = 'Nama wajib diisi.';
    } elseif (mb_strlen($nama) > 100) {
        $errors[] = 'Nama maksimal 100 karakter.';
    }

    if ($email === '') {
        $errors[] = 'Email wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Format email tidak valid.';
    } elseif (mb_strlen($email) > 100) {
        $errors[] = 'Email maksimal 100 karakter.';
    }

    if (empty($errors)) {
        try {
            if ($penggunaModel->emailTerdaftar($email, (int) $id)) {
                $errors[] = 'Email sudah digunakan pengguna lain.';
            } elseif ($penggunaModel->ubah((int) $id, $nama, $email)) {
                set_flash('success', 'Berhasil', 'Data pengguna berhasil diperbarui.');
                header('Location: index.php');
                exit;
            } else {
                $errors[] = 'Gagal memperbarui data pengguna.';
            }
        } catch (Throwable $e) {
            error_log('[SIMASET ubah_pengguna.php] ' . $e->getMessage());
            $errors[] = 'Terjadi kesalahan saat memperbarui data.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ubah Pengguna - SIMASET</title>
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
                    <h5 class="mb-0 fw-semibold">Ubah Pengguna #<?= (int) $id ?></h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="" novalidate>
                        <div class="mb-3">
                            <label for="nama" class="form-label">Nama <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="nama" name="nama"
                                   maxlength="100" value="<?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="email" name="email"
                                   maxlength="100" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" required>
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