<?php
/**
 * Readify - Hapus Admin
 * Script untuk menghapus data admin
 */

include 'koneksi.php';

// Cek apakah sudah login
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Cek apakah ada ID yang dikirim
if (!isset($_GET['id'])) {
    header("Location: daftar_admin.php?pesan=gagal");
    exit();
}

$id = $_GET['id'];

// Cek apakah admin mencoba menghapus dirinya sendiri
if ($id == $_SESSION['admin_id']) {
    header("Location: daftar_admin.php?pesan=tidak_boleh_hapus_diri");
    exit();
}

// Cek total admin
$count_query = "SELECT COUNT(*) as total FROM admin_users";
$count_result = mysqli_query($conn, $count_query);
$count_data = mysqli_fetch_assoc($count_result);
$total_admin = $count_data['total'];

// Jika hanya ada 1 admin, tidak boleh dihapus
if ($total_admin <= 1) {
    header("Location: daftar_admin.php?pesan=admin_terakhir");
    exit();
}

// Cek apakah admin dengan ID tersebut ada
$check_query = "SELECT id FROM admin_users WHERE id = ?";
$check_stmt = mysqli_prepare($conn, $check_query);
mysqli_stmt_bind_param($check_stmt, "i", $id);
mysqli_stmt_execute($check_stmt);
$check_result = mysqli_stmt_get_result($check_stmt);

if (mysqli_num_rows($check_result) == 0) {
    header("Location: daftar_admin.php?pesan=gagal");
    exit();
}

// Hapus admin
$delete_query = "DELETE FROM admin_users WHERE id = ?";
$delete_stmt = mysqli_prepare($conn, $delete_query);
mysqli_stmt_bind_param($delete_stmt, "i", $id);

if (mysqli_stmt_execute($delete_stmt)) {
    header("Location: daftar_admin.php?pesan=sukses_hapus");
} else {
    header("Location: daftar_admin.php?pesan=gagal");
}

mysqli_close($conn);
exit();
?>