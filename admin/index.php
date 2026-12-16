<?php

include 'koneksi.php';

// Cek apakah sudah login
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Tangkap input pencarian
$search = '';
if (isset($_GET['search'])) {
    $search = mysqli_real_escape_string($conn, $_GET['search']);
}

// Buat query dengan kondisi pencarian
if ($search) {
    $query = "SELECT * FROM books WHERE 
              judul LIKE '%$search%' OR 
              penulis LIKE '%$search%' OR 
              penerbit LIKE '%$search%' OR 
              isbn LIKE '%$search%' OR 
              kategori LIKE '%$search%'
              ORDER BY created_at ASC";
} else {
    $query = "SELECT * FROM books ORDER BY created_at ASC";
}

$result = mysqli_query($conn, $query);

// Hitung total buku
$count_query = "SELECT COUNT(*) as total FROM books";
$count_result = mysqli_query($conn, $count_query);
$count_data = mysqli_fetch_assoc($count_result);
$total_books = $count_data['total'];

$pesan = '';
if (isset($_GET['pesan'])) {
    if ($_GET['pesan'] == 'sukses_tambah') {
        $pesan = '<div class="alert success"><i data-feather="check-circle"></i><span>Data buku berhasil ditambahkan!</span></div>';
    } elseif ($_GET['pesan'] == 'sukses_edit') {
        $pesan = '<div class="alert success"><i data-feather="check-circle"></i><span>Data buku berhasil diupdate!</span></div>';
    } elseif ($_GET['pesan'] == 'sukses_hapus') {
        $pesan = '<div class="alert success"><i data-feather="check-circle"></i><span>Data buku berhasil dihapus!</span></div>';
    } elseif ($_GET['pesan'] == 'gagal') {
        $pesan = '<div class="alert error"><i data-feather="alert-circle"></i><span>Operasi gagal! Silakan coba lagi.</span></div>';
    }
}

// Cek ISBN duplikat
$duplikat_warning = '';
$isbn_count_query = "SELECT isbn, COUNT(*) as jumlah FROM books GROUP BY isbn HAVING jumlah > 1";
$isbn_count_result = mysqli_query($conn, $isbn_count_query);

if (mysqli_num_rows($isbn_count_result) > 0) {
    $duplikat_isbn = [];
    while ($row = mysqli_fetch_assoc($isbn_count_result)) {
        $duplikat_isbn[] = $row['isbn'];
    }
    $duplikat_warning = '<div class="alert warning"><i data-feather="alert-triangle"></i><span>Peringatan: Ditemukan ISBN yang sama pada buku-buku berikut: ' . implode(', ', $duplikat_isbn) . '</span></div>';
}

// Query untuk stat sidebar
$total_stock_query = "SELECT SUM(stock) as total_stock FROM books";
$total_stock_result = mysqli_query($conn, $total_stock_query);
$total_stock_data = mysqli_fetch_assoc($total_stock_result);
$total_stock = $total_stock_data['total_stock'] ?? 0;

$low_stock_query = "SELECT COUNT(*) as low_stock FROM books WHERE stock < 5";
$low_stock_result = mysqli_query($conn, $low_stock_query);
$low_stock_data = mysqli_fetch_assoc($low_stock_result);
$low_stock = $low_stock_data['low_stock'] ?? 0;

// Query untuk kategori list
$kategori_query = "SELECT kategori, COUNT(*) as jumlah FROM books GROUP BY kategori ORDER BY jumlah DESC";
$kategori_result = mysqli_query($conn, $kategori_query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Readify - Kelola Koleksi Bukumu</title>
    <script src="https://cdn.jsdelivr.net/npm/feather-icons/dist/feather.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background: #f8fafc;
            min-height: 100vh;
            padding: 0;
            display: flex;
        }
        
        .sidebar {
            width: 280px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px 20px;
            height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            overflow-y: auto;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            transition: all 0.3s ease;
            z-index: 100;
        }
        
        .sidebar.collapsed {
            width: 80px;
            padding: 30px 10px;
        }
        
        .sidebar.collapsed .sidebar-logo {
            display: none;
        }
        
        .sidebar.collapsed .sidebar-logo h2 {
            display: none;
        }
        
        .sidebar.collapsed .sidebar-menu a span {
            display: none;
        }
        
        .sidebar.collapsed .sidebar-user,
        .sidebar.collapsed .sidebar-footer {
            display: none;
        }
        
        .sidebar-toggle {
            position: absolute;
            top: 20px;
            right: 20px;
            background: rgba(255,255,255,0.2);
            border: 1px solid rgba(255,255,255,0.3);
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 8px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            z-index: 101;
        }
        
        .sidebar-toggle:hover {
            background: rgba(255,255,255,0.3);
        }
        
        .sidebar-toggle i {
            width: 18px;
            height: 18px;
        }
        
        .sidebar-footer {
            margin-bottom: 24px;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.2);
        }
        
        .sidebar-logo {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.2);
        }
        
        .sidebar-logo i {
            width: 32px;
            height: 32px;
            flex-shrink: 0;
        }
        
        .sidebar-logo h2 {
            font-size: 22px;
            font-weight: 700;
            transition: opacity 0.3s ease;
        }
        
        .sidebar-menu {
            list-style: none;
            margin-bottom: 40px;
            margin-top: 60px;
        }
        
        .sidebar-menu li {
            margin-bottom: 12px;
        }
        
        .sidebar-menu a {
            display: flex;
            align-items: center;
            gap: 12px;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            padding: 12px 16px;
            border-radius: 10px;
            transition: all 0.3s ease;
            font-weight: 500;
        }
        
        .sidebar-menu a span {
            transition: opacity 0.3s ease;
        }
        
        .sidebar-menu a:hover {
            background: rgba(255,255,255,0.1);
            color: white;
            transform: translateX(4px);
        }
        
        .sidebar-menu a i {
            width: 20px;
            height: 20px;
            flex-shrink: 0;
        }
        
        .sidebar-user {
            padding: 16px;
            background: rgba(255,255,255,0.1);
            border-radius: 10px;
            margin-bottom: 12px;
            border: 1px solid rgba(255,255,255,0.2);
        }
        
        .sidebar-user p {
            font-size: 12px;
            color: rgba(255,255,255,0.7);
            margin-bottom: 4px;
        }
        
        .sidebar-user strong {
            display: block;
            color: white;
            font-size: 14px;
        }
        
        .btn-logout {
            width: 100%;
            padding: 10px;
            background: rgba(255,255,255,0.2);
            color: white;
            border: 1px solid rgba(255,255,255,0.3);
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-decoration: none;
        }
        
        .btn-logout:hover {
            background: rgba(255,0,0,0.3);
            border-color: rgba(255,100,100,0.5);
        }
        
        .btn-logout i {
            width: 16px;
            height: 16px;
        }
        
        .main-content {
            margin-left: 280px;
            flex: 1;
            padding: 40px 20px;
            transition: all 0.3s ease;
        }
        
        .main-content.expanded {
            margin-left: 80px;
        }
        
        .container {
            max-width: 1300px;
            margin: 0 auto;
            background-color: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.1);
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .header-title {
            display: flex;
            align-items: center;
            gap: 16px;
        }
        
        .header-title h1 {
            color: #1a202c;
            font-size: 28px;
            font-weight: 700;
        }
        
        .header-stat {
            display: flex;
            gap: 12px;
            align-items: center;
            padding: 8px 16px;
            background: #f3f4f6;
            border-radius: 10px;
            font-size: 14px;
        }
        
        .header-stat strong {
            color: #667eea;
            font-size: 18px;
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .logo i {
            color: #667eea;
        }
        
        .logo h1 {
            color: #1a202c;
            font-size: 32px;
            font-weight: 700;
        }
        
        .logo span {
            color: #667eea;
        }
        
        .subtitle {
            color: #718096;
            font-size: 14px;
            margin-top: 5px;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            text-decoration: none;
            border-radius: 10px;
            margin: 10px 5px 10px 0;
            cursor: pointer;
            border: none;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn i {
            width: 18px;
            height: 18px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.4);
        }
        
        .btn-warning {
            background-color: #fbbf24;
            color: #78350f;
        }
        
        .btn-warning:hover {
            background-color: #f59e0b;
            transform: translateY(-2px);
        }
        
        .btn-danger {
            background-color: #ef4444;
            color: white;
        }
        
        .btn-danger:hover {
            background-color: #dc2626;
            transform: translateY(-2px);
        }
        
        .table-container {
            overflow-x: auto;
            border-radius: 12px;
            border: 1px solid #e5e7eb;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        table thead {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        table th {
            padding: 16px;
            text-align: left;
            font-weight: 600;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        table td {
            padding: 16px;
            border-bottom: 1px solid #f3f4f6;
            font-size: 14px;
        }
        
        table tbody tr {
            transition: all 0.2s ease;
        }
        
        table tbody tr:hover {
            background-color: #f9fafb;
        }
        
        table tbody tr:last-child td {
            border-bottom: none;
        }
        
        .alert {
            padding: 16px 20px;
            margin-bottom: 24px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideDown 0.3s ease;
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .alert i {
            width: 20px;
            height: 20px;
        }
        
        .alert.success {
            background-color: #d1fae5;
            color: #065f46;
            border: 1px solid #6ee7b7;
        }
        
        .alert.error {
            background-color: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }
        
        .alert.warning {
            background-color: #fef3c7;
            color: #92400e;
            border: 1px solid #fcd34d;
        }
        
        .aksi {
            white-space: nowrap;
            display: flex;
            gap: 8px;
            align-items: center;
        }
        
        .aksi .btn {
            margin: 0;
            padding: 10px 16px;
            flex: 1;
            min-width: 90px;
            max-width: 100px;
            justify-content: center;
            text-align: center;
        }
        
        .aksi .btn i {
            width: 16px;
            height: 16px;
        }
        
        .no-data {
            text-align: center;
            padding: 60px 20px;
            color: #9ca3af;
        }
        
        .no-data i {
            width: 64px;
            height: 64px;
            color: #d1d5db;
            margin-bottom: 16px;
        }
        
        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .badge-fiksi { background-color: #dbeafe; color: #1e40af; }
        .badge-sejarah { background-color: #fef3c7; color: #92400e; }
        .badge-self-help { background-color: #dcfce7; color: #166534; }
        .badge-teknologi { background-color: #e0e7ff; color: #3730a3; }
        .badge-biografi { background-color: #fce7f3; color: #831843; }
        .badge-agama { background-color: #fef3c7; color: #78350f; }
        .badge-default { background-color: #f3f4f6; color: #374151; }
        
        /* Styling untuk kolom harga, stock, dan cover */
        .price {
            font-weight: 600;
            color: #059669;
        }
        
        .stock {
            text-align: center;
        }
        
        .stock-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .stock-badge.in-stock {
            background-color: #d1fae5;
            color: #065f46;
        }
        
        .stock-badge.out-stock {
            background-color: #fee2e2;
            color: #991b1b;
        }
        
        .cover {
            text-align: center;
        }
        
        .btn-cover {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 12px;
            background-color: #e0e7ff;
            color: #3730a3;
            text-decoration: none;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 500;
            transition: all 0.2s ease;
        }
        
        .btn-cover:hover {
            background-color: #c7d2fe;
            transform: translateY(-1px);
        }
        
        .btn-cover i {
            width: 14px;
            height: 14px;
        }
        
        .text-muted {
            color: #9ca3af;
            font-style: italic;
        }
        
        .search-container {
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 16px;
            background: white;
            padding: 16px 20px;
            border-radius: 12px;
            border: 2px solid #e5e7eb;
            transition: all 0.3s ease;
        }
        
        .search-container:hover {
            border-color: #667eea;
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.1);
        }
        
        .search-container:has(input:focus) {
            border-color: #667eea;
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.2);
        }
        
        .search-icon {
            color: #667eea;
            width: 24px;
            height: 24px;
            flex-shrink: 0;
            transition: all 0.3s ease;
        }
        
        .search-container:has(input:focus) .search-icon {
            color: #764ba2;
            transform: scale(1.1);
        }
        
        .search-wrapper {
            flex: 1;
            display: flex;
            align-items: center;
            gap: 0;
        }
        
        .search-wrapper input {
            flex: 1;
            padding: 10px 14px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s ease;
            background: #f9fafb;
        }
        
        .search-wrapper input:focus {
            outline: none;
            background: #f3f4f6;
        }
        
        .search-wrapper input::placeholder {
            color: #d1d5db;
        }
        
        .btn-reset {
            background-color: #f3f4f6;
            color: #6b7280;
            padding: 8px 12px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            flex-shrink: 0;
        }
        
        .btn-reset:hover {
            background-color: #ef4444;
            color: white;
            transform: rotate(90deg);
        }
        
        .btn-reset i {
            width: 16px;
            height: 16px;
        }
        
        /* Sidebar Stats */
        .sidebar-stats {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.2);
        }
        
        .stat-card {
            background: rgba(255,255,255,0.1);
            padding: 16px;
            border-radius: 12px;
            border: 1px solid rgba(255,255,255,0.15);
            text-align: center;
            transition: all 0.3s ease;
        }
        
        .stat-card:hover {
            background: rgba(255,255,255,0.15);
            transform: translateY(-2px);
        }
        
        .stat-card i {
            width: 24px;
            height: 24px;
            margin-bottom: 8px;
            opacity: 0.9;
        }
        
        .stat-card .stat-label {
            font-size: 11px;
            color: rgba(255,255,255,0.7);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 6px;
            font-weight: 500;
        }
        
        .stat-card .stat-value {
            font-size: 24px;
            font-weight: 700;
            color: white;
        }
        
        .stat-card.low-stock {
            background: rgba(239,68,68,0.2);
            border-color: rgba(239,68,68,0.4);
        }
        
        .stat-card.low-stock .stat-value {
            color: #fecaca;
        }
        
        .sidebar.collapsed .sidebar-stats {
            display: none;
        }
        
        /* Sidebar Kategori List */
        .sidebar-kategori {
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.2);
        }
        
        .sidebar-kategori .kategori-title {
            font-size: 12px;
            color: rgba(255,255,255,0.7);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
            margin-bottom: 12px;
        }
        
        .kategori-list {
            list-style: none;
            max-height: 200px;
            overflow-y: auto;
        }
        
        .kategori-list::-webkit-scrollbar {
            width: 4px;
        }
        
        .kategori-list::-webkit-scrollbar-track {
            background: rgba(255,255,255,0.05);
            border-radius: 4px;
        }
        
        .kategori-list::-webkit-scrollbar-thumb {
            background: rgba(255,255,255,0.2);
            border-radius: 4px;
        }
        
        .kategori-list::-webkit-scrollbar-thumb:hover {
            background: rgba(255,255,255,0.3);
        }
        
        .kategori-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 12px;
            margin-bottom: 6px;
            background: rgba(255,255,255,0.05);
            border-radius: 8px;
            font-size: 13px;
            color: rgba(255,255,255,0.8);
            transition: all 0.3s ease;
            border: 1px solid rgba(255,255,255,0.1);
        }
        
        .kategori-item:hover {
            background: rgba(255,255,255,0.1);
            border-color: rgba(255,255,255,0.2);
            transform: translateX(4px);
        }
        
        .kategori-name {
            flex: 1;
            font-weight: 500;
        }
        
        .kategori-count {
            background: rgba(255,255,255,0.2);
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            min-width: 24px;
            text-align: center;
            color: white;
        }
        
        .sidebar.collapsed .sidebar-kategori {
            display: none;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <button class="sidebar-toggle" id="sidebarToggle" title="Toggle Sidebar">
            <i data-feather="chevrons-left"></i>
        </button>
        
        <div class="sidebar-logo">
            <i data-feather="book-open"></i>
            <h2>Readify</h2>
        </div>

        <!-- Sidebar Footer -->
        <div class="sidebar-footer">
            <div class="sidebar-user">
                <p>Admin Terdaftar</p>
                <strong><?php echo htmlspecialchars($_SESSION['admin_nama']); ?></strong>
            </div>
            <a href="logout.php" class="btn-logout">
                <i data-feather="log-out"></i>
                Logout
            </a>
        </div>
        
        <ul class="sidebar-menu">
            <li>
                <a href="index.php" style="background: rgba(255,255,255,0.2); color: white;">
                    <i data-feather="home"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li>
                <a href="tambah.php">
                    <i data-feather="plus-circle"></i>
                    <span>Tambah Buku</span>
                </a>
            </li>
            <li>
                <a href="transactions.php">
                    <i data-feather="credit-card"></i>
                    <span>Transaksi</span>
                </a>
            </li>
            <li>
                <a href="daftar_admin.php">
                    <i data-feather="users"></i>
                    <span>Daftar Admin</span>
                </a>
            </li>
        </ul>
        
        
        
        <!-- Sidebar Stats -->
        <div class="sidebar-stats">
            <div class="stat-card">
                <i data-feather="book"></i>
                <div class="stat-label">Total Buku</div>
                <div class="stat-value"><?php echo $total_books; ?></div>
            </div>
            <div class="stat-card">
                <i data-feather="package"></i>
                <div class="stat-label">Total Stock</div>
                <div class="stat-value"><?php echo $total_stock; ?></div>
            </div>
            <div class="stat-card low-stock">
                <i data-feather="alert-circle"></i>
                <div class="stat-label">Low Stock</div>
                <div class="stat-value"><?php echo $low_stock; ?></div>
            </div>
        </div>
        
        <!-- Sidebar Kategori -->
        <?php if (mysqli_num_rows($kategori_result) > 0) { ?>
        <div class="sidebar-kategori">
            <div class="kategori-title">Kategori</div>
            <ul class="kategori-list">
                <?php while ($kat = mysqli_fetch_assoc($kategori_result)) { ?>
                <li class="kategori-item">
                    <span class="kategori-name"><?php echo htmlspecialchars($kat['kategori']); ?></span>
                    <span class="kategori-count"><?php echo $kat['jumlah']; ?></span>
                </li>
                <?php } ?>
            </ul>
        </div>
        <?php } ?>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="container">
            <div class="header">
                <div class="header-title">
                    <h1>Dashboard</h1>
                    <div class="header-stat">
                        <i data-feather="book"></i>
                        <span>Total Buku: <strong><?php echo $total_books; ?></strong></span>
                    </div>
                </div>
            </div>
            
            <?php echo $pesan; ?>
            <?php echo $duplikat_warning; ?>
            
            <div class="search-container">
                <i data-feather="search" class="search-icon"></i>
                <div class="search-wrapper">
                <form method="GET" action="" style="flex: 1; display: flex; align-items: center; gap: 10px; width: 100%;">
                    <input type="text" name="search" placeholder="Cari judul, penulis, penerbit, ISBN, atau kategori..." value="<?php echo htmlspecialchars($search); ?>" autocomplete="off">
                    <?php if ($search): ?>
                        <a href="index.php" class="btn-reset" title="Hapus pencarian">
                            <i data-feather="x"></i>
                        </a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
        
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Judul</th>
                        <th>Penulis</th>
                        <th>Penerbit</th>
                        <th>Tahun</th>
                        <th>ISBN</th>
                        <th>Kategori</th>
                        <th>Harga</th>
                        <th>Stock</th>
                        <th>Cover</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if (mysqli_num_rows($result) > 0) {
                        $no = 1;
                        while ($row = mysqli_fetch_assoc($result)) {
                            $kategori = strtolower(str_replace('-', '', $row['kategori']));
                            $badgeClass = "badge-default";
                            if (in_array($kategori, ['fiksi', 'sejarah', 'selfhelp', 'teknologi', 'biografi', 'agama'])) {
                                $badgeClass = "badge-" . $kategori;
                            }
                            
                            echo "<tr>";
                            echo "<td>" . $no++ . "</td>";
                            echo "<td><strong>" . htmlspecialchars($row['judul']) . "</strong></td>";
                            echo "<td>" . htmlspecialchars($row['penulis']) . "</td>";
                            echo "<td>" . htmlspecialchars($row['penerbit']) . "</td>";
                            echo "<td>" . htmlspecialchars($row['tahun_terbit']) . "</td>";
                            echo "<td>" . htmlspecialchars($row['isbn']) . "</td>";
                            echo "<td><span class='badge " . $badgeClass . "'>" . htmlspecialchars($row['kategori']) . "</span></td>";
                            echo "<td class='price'>Rp " . number_format($row['harga'], 0, ',', '.') . "</td>";
                            echo "<td class='stock'><span class='stock-badge " . ($row['stock'] > 0 ? 'in-stock' : 'out-stock') . "'>" . $row['stock'] . "</span></td>";
                            echo "<td class='cover'>";
                            if (!empty($row['cover_image'])) {
                                echo "<a href='" . htmlspecialchars($row['cover_image']) . "' target='_blank' class='btn-cover'><i data-feather='image'></i>Lihat</a>";
                            } else {
                                echo "<span class='text-muted'>-</span>";
                            }
                            echo "</td>";
                            echo "<td class='aksi'>";
                            echo "<a href='edit.php?id=" . $row['id'] . "' class='btn btn-warning'><i data-feather='edit-2'></i>Edit</a>";
                            echo "<a href='hapus.php?id=" . $row['id'] . "' class='btn btn-danger' onclick='return confirm(\"Yakin ingin menghapus buku ini?\")'><i data-feather='trash-2'></i>Hapus</a>";
                            echo "</td>";
                            echo "</tr>";
                        }
                    } else {
                        echo "<tr><td colspan='10' class='no-data'>";
                        echo "<i data-feather='inbox'></i><br>";
                        echo "Belum ada data buku. Yuk tambahkan buku pertamamu!";
                        echo "</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
        </div>
    </div>
    
    <script>
        feather.replace();
        
        // Sidebar Toggle
        const sidebar = document.getElementById('sidebar');
        const sidebarToggle = document.getElementById('sidebarToggle');
        const mainContent = document.querySelector('.main-content');
        
        // Load sidebar state dari localStorage
        const sidebarState = localStorage.getItem('sidebarCollapsed');
        if (sidebarState === 'true') {
            sidebar.classList.add('collapsed');
            mainContent.classList.add('expanded');
            sidebarToggle.innerHTML = '<i data-feather="chevrons-right"></i>';
            feather.replace();
        }
        
        sidebarToggle.addEventListener('click', function() {
            sidebar.classList.toggle('collapsed');
            mainContent.classList.toggle('expanded');
            
            const isCollapsed = sidebar.classList.contains('collapsed');
            localStorage.setItem('sidebarCollapsed', isCollapsed);
            
            if (isCollapsed) {
                sidebarToggle.innerHTML = '<i data-feather="chevrons-right"></i>';
            } else {
                sidebarToggle.innerHTML = '<i data-feather="chevrons-left"></i>';
            }
            feather.replace();
        });
        
        // Animasi interaktif untuk search input
        const searchInput = document.querySelector('.search-wrapper input');
        const searchContainer = document.querySelector('.search-container');
        
        searchInput.addEventListener('focus', function() {
            searchContainer.style.borderColor = '#667eea';
            searchContainer.style.boxShadow = '0 4px 12px rgba(102, 126, 234, 0.2)';
        });
        
        searchInput.addEventListener('blur', function() {
            if (!searchInput.value) {
                searchContainer.style.borderColor = '#e5e7eb';
                searchContainer.style.boxShadow = 'none';
            }
        });
        
        // Auto-submit ketika user mengetik (dengan delay)
        let searchTimeout;
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                if (this.value.length > 0 || '<?php echo $search; ?>' !== '') {
                    this.closest('form').submit();
                }
            }, 500);
        });
        
        // Smooth transition untuk tabel
        const tableRows = document.querySelectorAll('table tbody tr');
        tableRows.forEach((row, index) => {
            row.style.animation = `slideDown 0.3s ease ${index * 0.05}s both`;
        });
    </script>
</body>
</html>

<?php
mysqli_close($conn);
?>