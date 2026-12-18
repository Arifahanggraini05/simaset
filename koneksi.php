<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'db_simaset';

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Koneksi database gagal: " . htmlspecialchars($conn->connect_error));
}

try {
    $conn->set_charset("utf8mb4");
} catch (mysqli_sql_exception $e) {
    try {
        $conn->set_charset("utf8");
    } catch (mysqli_sql_exception $e2) {
        // Lewati jika charset ditolak server
    }
}

function set_flash(string $icon, string $title, string $text): void
{
    $_SESSION['flash'] = [
        'icon'  => $icon,
        'title' => $title,
        'text'  => $text,
    ];
}

function get_flash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function clean_text(string $value): string
{
    return trim(strip_tags($value));
}