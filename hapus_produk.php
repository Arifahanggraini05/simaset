<?php
declare(strict_types=1);

require_once __DIR__ . '/koneksi.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) {
    set_flash('error', 'Error', 'Parameter id tidak valid atau tidak ditemukan.');
    header('Location: index.php');
    exit;
}

$produkModel = new Produk($conn);

try {
    if (!$produkModel->cariId((int) $id)) {
        set_flash('error', 'Data Tidak Ditemukan', 'Data produk tidak ditemukan.');
        header('Location: index.php');
        exit;
    }

    if ($produkModel->hapus((int) $id)) {
        set_flash('success', 'Sukses Hapus', 'Data produk berhasil dihapus.');
    } else {
        set_flash('error', 'Gagal Hapus', 'Terjadi kesalahan saat menghapus data produk.');
    }
} catch (Throwable $e) {
    error_log('[SIMASET hapus_produk.php] ' . $e->getMessage());
    set_flash('error', 'Kesalahan Sistem', 'Gagal menghapus data produk.');
}

header('Location: index.php');
exit;