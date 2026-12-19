<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'db_simaset';

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    error_log('[SIMASET koneksi.php] ' . $conn->connect_error);
    die('Koneksi database gagal. Silakan periksa konfigurasi server.');
}

// Fallback charset untuk mengatasi kasus Laragon/MySQL yang tidak mengenali utf8mb4
try {
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    try {
        $conn->set_charset('utf8');
    } catch (mysqli_sql_exception $e2) {
        error_log('[SIMASET koneksi.php] Charset fallback gagal: ' . $e2->getMessage());
    }
}

/**
 * Menyimpan pesan notifikasi sementara (flash message) ke session.
 *
 * @param string $icon  Jenis ikon SweetAlert2 ('success', 'error', 'warning').
 * @param string $title Judul notifikasi.
 * @param string $text  Isi pesan notifikasi.
 * @return void
 */
function set_flash(string $icon, string $title, string $text): void
{
    $_SESSION['flash'] = [
        'icon'  => $icon,
        'title' => $title,
        'text'  => $text,
    ];
}

/**
 * Mengambil dan menghapus flash message dari session agar tidak muncul berulang.
 *
 * @return array{icon: string, title: string, text: string}|null
 */
function get_flash(): ?array
{
    if (!empty($_SESSION['flash']) && is_array($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }

    return null;
}

/**
 * Membersihkan input teks dasar dengan menghapus tag HTML dan spasi berlebih.
 *
 * @param string $value Nilai input mentah.
 * @return string Nilai yang sudah dibersihkan.
 */
function clean_text(string $value): string
{
    return trim(strip_tags($value));
}

/**
 * Kelas dasar entitas basis data yang membungkus koneksi mysqli.
 */
abstract class BaseEntitas
{
    /**
     * Koneksi aktif basis data untuk kelas turunan.
     */
    protected mysqli $conn;

    /**
     * Menginisialisasi repositori/entitas dengan koneksi mysqli.
     *
     * @param mysqli $conn Koneksi aktif ke database SIMASET.
     */
    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    /**
     * Menghapus record berdasarkan primary key.
     *
     * @param int $id Primary key data.
     * @return bool True jika berhasil dihapus.
     * @throws RuntimeException Jika prepared statement atau eksekusi gagal.
     */
    abstract public function hapus(int $id): bool;
}

/**
 * Kelas pengelola operasi CRUD tabel pengguna.
 */
final class Pengguna extends BaseEntitas
{
    /**
     * Mengambil seluruh data pengguna terurut berdasarkan ID.
     *
     * @return array<int, array{id_pengguna: int|string, nama: string, email: string}>
     * @throws RuntimeException Jika query gagal disiapkan atau dijalankan.
     */
    public function semua(): array
    {
        $stmt = $this->conn->prepare('SELECT id_pengguna, nama, email FROM pengguna ORDER BY id_pengguna ASC');
        if (!$stmt) {
            throw new RuntimeException('Gagal menyiapkan query pengguna: ' . $this->conn->error);
        }

        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $rows;
    }

    /**
     * Mencari satu data pengguna berdasarkan ID.
     *
     * @param int $id ID pengguna.
     * @return array{id_pengguna: int|string, nama: string, email: string}|null
     * @throws RuntimeException Jika query gagal disiapkan atau dijalankan.
     */
    public function cariId(int $id): ?array
    {
        $stmt = $this->conn->prepare('SELECT id_pengguna, nama, email FROM pengguna WHERE id_pengguna = ? LIMIT 1');
        if (!$stmt) {
            throw new RuntimeException('Gagal menyiapkan query cari pengguna: ' . $this->conn->error);
        }

        $stmt->bind_param('i', $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $row ?: null;
    }

    /**
     * Mengecek apakah email sudah terdaftar pada tabel pengguna.
     *
     * @param string   $email        Alamat email yang dicek.
     * @param int|null $kecualikanId ID pengguna yang dikecualikan (dipakai saat ubah data).
     * @return bool True jika email sudah dipakai.
     * @throws RuntimeException Jika query gagal disiapkan atau dijalankan.
     */
    public function emailTerdaftar(string $email, ?int $kecualikanId = null): bool
    {
        if ($kecualikanId !== null) {
            $stmt = $this->conn->prepare('SELECT id_pengguna FROM pengguna WHERE email = ? AND id_pengguna != ? LIMIT 1');
            if (!$stmt) {
                throw new RuntimeException('Gagal menyiapkan cek email: ' . $this->conn->error);
            }
            $stmt->bind_param('si', $email, $kecualikanId);
        } else {
            $stmt = $this->conn->prepare('SELECT id_pengguna FROM pengguna WHERE email = ? LIMIT 1');
            if (!$stmt) {
                throw new RuntimeException('Gagal menyiapkan cek email: ' . $this->conn->error);
            }
            $stmt->bind_param('s', $email);
        }

        $stmt->execute();
        $stmt->store_result();
        $ada = $stmt->num_rows > 0;
        $stmt->close();

        return $ada;
    }

    /**
     * Menambahkan data pengguna baru.
     *
     * @param string $nama  Nama pengguna.
     * @param string $email Email unik pengguna.
     * @return bool True jika insert berhasil.
     * @throws RuntimeException Jika query gagal disiapkan atau dijalankan.
     */
    public function tambah(string $nama, string $email): bool
    {
        $stmt = $this->conn->prepare('INSERT INTO pengguna (nama, email) VALUES (?, ?)');
        if (!$stmt) {
            throw new RuntimeException('Gagal menyiapkan insert pengguna: ' . $this->conn->error);
        }

        $stmt->bind_param('ss', $nama, $email);
        $ok = $stmt->execute();
        $stmt->close();

        return $ok;
    }

    /**
     * Memperbarui data pengguna berdasarkan ID.
     *
     * @param int    $id    ID pengguna.
     * @param string $nama  Nama baru.
     * @param string $email Email baru.
     * @return bool True jika update berhasil.
     * @throws RuntimeException Jika query gagal disiapkan atau dijalankan.
     */
    public function ubah(int $id, string $nama, string $email): bool
    {
        $stmt = $this->conn->prepare('UPDATE pengguna SET nama = ?, email = ? WHERE id_pengguna = ?');
        if (!$stmt) {
            throw new RuntimeException('Gagal menyiapkan update pengguna: ' . $this->conn->error);
        }

        $stmt->bind_param('ssi', $nama, $email, $id);
        $ok = $stmt->execute();
        $stmt->close();

        return $ok;
    }

    /**
     * Menghapus data pengguna berdasarkan ID.
     *
     * @param int $id ID pengguna.
     * @return bool True jika delete berhasil.
     * @throws RuntimeException Jika query gagal disiapkan atau dijalankan.
     */
    public function hapus(int $id): bool
    {
        $stmt = $this->conn->prepare('DELETE FROM pengguna WHERE id_pengguna = ?');
        if (!$stmt) {
            throw new RuntimeException('Gagal menyiapkan delete pengguna: ' . $this->conn->error);
        }

        $stmt->bind_param('i', $id);
        $ok = $stmt->execute();
        $stmt->close();

        return $ok;
    }
}

/**
 * Kelas pengelola operasi CRUD tabel produk.
 */
final class Produk extends BaseEntitas
{
    /**
     * Mengambil seluruh data produk terurut berdasarkan ID.
     *
     * @return array<int, array{id_produk: int|string, nama_produk: string, harga: int|string, stok: int|string}>
     * @throws RuntimeException Jika query gagal disiapkan atau dijalankan.
     */
    public function semua(): array
    {
        $stmt = $this->conn->prepare('SELECT id_produk, nama_produk, harga, stok FROM produk ORDER BY id_produk ASC');
        if (!$stmt) {
            throw new RuntimeException('Gagal menyiapkan query produk: ' . $this->conn->error);
        }

        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $rows;
    }

    /**
     * Mencari satu data produk berdasarkan ID.
     *
     * @param int $id ID produk.
     * @return array{id_produk: int|string, nama_produk: string, harga: int|string, stok: int|string}|null
     * @throws RuntimeException Jika query gagal disiapkan atau dijalankan.
     */
    public function cariId(int $id): ?array
    {
        $stmt = $this->conn->prepare('SELECT id_produk, nama_produk, harga, stok FROM produk WHERE id_produk = ? LIMIT 1');
        if (!$stmt) {
            throw new RuntimeException('Gagal menyiapkan query cari produk: ' . $this->conn->error);
        }

        $stmt->bind_param('i', $id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $row ?: null;
    }

    /**
     * Menambahkan data produk baru.
     *
     * @param string $namaProduk Nama produk.
     * @param int    $harga      Harga satuan (>= 0).
     * @param int    $stok       Jumlah stok (>= 0).
     * @return bool True jika insert berhasil.
     * @throws RuntimeException Jika query gagal disiapkan atau dijalankan.
     */
    public function tambah(string $namaProduk, int $harga, int $stok): bool
    {
        $stmt = $this->conn->prepare('INSERT INTO produk (nama_produk, harga, stok) VALUES (?, ?, ?)');
        if (!$stmt) {
            throw new RuntimeException('Gagal menyiapkan insert produk: ' . $this->conn->error);
        }

        $stmt->bind_param('sii', $namaProduk, $harga, $stok);
        $ok = $stmt->execute();
        $stmt->close();

        return $ok;
    }

    /**
     * Memperbarui data produk berdasarkan ID.
     *
     * @param int    $id         ID produk.
     * @param string $namaProduk Nama produk baru.
     * @param int    $harga      Harga baru (>= 0).
     * @param int    $stok       Stok baru (>= 0).
     * @return bool True jika update berhasil.
     * @throws RuntimeException Jika query gagal disiapkan atau dijalankan.
     */
    public function ubah(int $id, string $namaProduk, int $harga, int $stok): bool
    {
        $stmt = $this->conn->prepare('UPDATE produk SET nama_produk = ?, harga = ?, stok = ? WHERE id_produk = ?');
        if (!$stmt) {
            throw new RuntimeException('Gagal menyiapkan update produk: ' . $this->conn->error);
        }

        $stmt->bind_param('siii', $namaProduk, $harga, $stok, $id);
        $ok = $stmt->execute();
        $stmt->close();

        return $ok;
    }

    /**
     * Menghapus data produk berdasarkan ID.
     *
     * @param int $id ID produk.
     * @return bool True jika delete berhasil.
     * @throws RuntimeException Jika query gagal disiapkan atau dijalankan.
     */
    public function hapus(int $id): bool
    {
        $stmt = $this->conn->prepare('DELETE FROM produk WHERE id_produk = ?');
        if (!$stmt) {
            throw new RuntimeException('Gagal menyiapkan delete produk: ' . $this->conn->error);
        }

        $stmt->bind_param('i', $id);
        $ok = $stmt->execute();
        $stmt->close();

        return $ok;
    }
}