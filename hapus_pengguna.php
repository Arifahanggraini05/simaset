<?php
require_once __DIR__ . '/koneksi.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) {
    set_flash('error', 'Error', 'Parameter id tidak valid atau tidak ditemukan.');
    header('Location: index.php');
    exit;
}

$stmtCheck = $conn->prepare("SELECT id_pengguna FROM pengguna WHERE id_pengguna = ? LIMIT 1");
$stmtCheck->bind_param("i", $id);
$stmtCheck->execute();
$stmtCheck->store_result();

if ($stmtCheck->num_rows === 0) {
    $stmtCheck->close();
    set_flash('error', 'Data Tidak Ditemukan', 'Data pengguna tidak ditemukan.');
    header('Location: index.php');
    exit;
}
$stmtCheck->close();

$stmtDel = $conn->prepare("DELETE FROM pengguna WHERE id_pengguna = ?");
$stmtDel->bind_param("i", $id);

if ($stmtDel->execute()) {
    $stmtDel->close();
    set_flash('success', 'Sukses Hapus', 'Data pengguna berhasil dihapus.');
} else {
    $stmtDel->close();
    set_flash('error', 'Gagal Hapus', 'Terjadi kesalahan saat menghapus data pengguna.');
}

header('Location: index.php');
exit;