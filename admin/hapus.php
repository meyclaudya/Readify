<?php
/**
 * Readify - Hapus Buku
 * Proses menghapus buku dari database
 */

include 'koneksi.php';

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$id = mysqli_real_escape_string($conn, $_GET['id']);

$query = "DELETE FROM books WHERE id = '$id'";

if (mysqli_query($conn, $query)) {
    header("Location: index.php?pesan=sukses_hapus");
} else {
    header("Location: index.php?pesan=gagal");
}

mysqli_close($conn);
exit();
?>