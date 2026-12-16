<?php

// Konfigurasi Session
session_start();

// Konfigurasi Database
$host = 'localhost';     
$username = 'root';       
$password = '';           
$database = 'ebook_app';  
$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8mb4");

?>