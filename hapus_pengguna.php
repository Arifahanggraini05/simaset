<?php
declare(strict_types=1);

require_once __DIR__ . '/koneksi.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) {
    set_flash('error', 'Error', 'Parameter id tidak valid atau tidak ditemukan.');
    header('Location: index.php');
    exit;
}

$penggunaModel = new Pengguna($conn);

try {
    if (!$penggunaModel->cariId((int) $id)) {
        set_flash('error', 'Data Tidak Ditemukan', 'Data pengguna tidak ditemukan.');
        header('Location: index.php');
        exit;
    }

    if ($penggunaModel->hapus((int) $id)) {
        set_flash('success', 'Sukses Hapus', 'Data pengguna berhasil dihapus.');
    } else {
        set_flash('error', 'Gagal Hapus', 'Terjadi kesalahan saat menghapus data pengguna.');
    }
} catch (Throwable $e) {
    error_log('[SIMASET hapus_pengguna.php] ' . $e->getMessage());
    set_flash('error', 'Kesalahan Sistem', 'Gagal menghapus data pengguna.');
}

header('Location: index.php');
exit;