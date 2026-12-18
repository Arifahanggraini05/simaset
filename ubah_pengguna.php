<?php
require_once __DIR__ . '/koneksi.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) {
    set_flash('error', 'Error', 'ID pengguna tidak valid atau tidak ditemukan.');
    header('Location: index.php');
    exit;
}

$stmtGet = $conn->prepare("SELECT id_pengguna, nama, email FROM pengguna WHERE id_pengguna = ? LIMIT 1");
$stmtGet->bind_param("i", $id);
$stmtGet->execute();
$resGet = $stmtGet->get_result();
$pengguna = $resGet->fetch_assoc();
$stmtGet->close();

if (!$pengguna) {
    set_flash('error', 'Data Tidak Ditemukan', 'Data pengguna dengan ID tersebut tidak ditemukan.');
    header('Location: index.php');
    exit;
}

$errors = [];
$nama   = $pengguna['nama'];
$email  = $pengguna['email'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama  = clean_text($_POST['nama'] ?? '');
    $email = clean_text($_POST['email'] ?? '');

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
        $checkStmt = $conn->prepare("SELECT id_pengguna FROM pengguna WHERE email = ? AND id_pengguna != ? LIMIT 1");
        $checkStmt->bind_param("si", $email, $id);
        $checkStmt->execute();
        $checkStmt->store_result();

        if ($checkStmt->num_rows > 0) {
            $errors[] = 'Email sudah digunakan pengguna lain.';
        }
        $checkStmt->close();
    }

    if (empty($errors)) {
        $stmtUpd = $conn->prepare("UPDATE pengguna SET nama = ?, email = ? WHERE id_pengguna = ?");
        $stmtUpd->bind_param("ssi", $nama, $email, $id);

        if ($stmtUpd->execute()) {
            $stmtUpd->close();
            set_flash('success', 'Berhasil', 'Data pengguna berhasil diperbarui.');
            header('Location: index.php');
            exit;
        } else {
            $errors[] = 'Gagal memperbarui data pengguna.';
            $stmtUpd->close();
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
</head>
<body class="bg-light">
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0 fw-semibold">Ubah Pengguna #<?= (int)$id ?></h5>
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