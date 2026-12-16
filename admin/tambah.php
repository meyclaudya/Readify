<?php
/**
 * Readify - Tambah Buku
 * Form untuk menambah buku baru
 */

include 'koneksi.php';

// Cek apakah sudah login
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$error = '';
$form_data = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $judul = mysqli_real_escape_string($conn, $_POST['judul']);
    $penulis = mysqli_real_escape_string($conn, $_POST['penulis']);
    $penerbit = mysqli_real_escape_string($conn, $_POST['penerbit']);
    $tahun_terbit = mysqli_real_escape_string($conn, $_POST['tahun_terbit']);
    $isbn = mysqli_real_escape_string($conn, $_POST['isbn']);
    $kategori = mysqli_real_escape_string($conn, $_POST['kategori']);
    $halaman = mysqli_real_escape_string($conn, $_POST['halaman']);
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    $harga = mysqli_real_escape_string($conn, $_POST['harga']);
    $stock = mysqli_real_escape_string($conn, $_POST['stock']);
    $cover_image = mysqli_real_escape_string($conn, $_POST['cover_image']);
    
    // Simpan data form untuk menampilkan kembali jika ada error
    $form_data = compact('judul', 'penulis', 'penerbit', 'tahun_terbit', 'isbn', 'kategori', 'halaman', 'deskripsi', 'harga', 'stock', 'cover_image');
    
    // Cek ISBN duplikat
    if (!empty($isbn)) {
        $check_isbn = "SELECT id FROM books WHERE isbn = '$isbn'";
        $result_check = mysqli_query($conn, $check_isbn);
        
        if (mysqli_num_rows($result_check) > 0) {
            $error = '<div class="alert error"><i data-feather="alert-circle"></i><span>Gagal! ISBN <strong>' . htmlspecialchars($isbn) . '</strong> sudah terdaftar. Gunakan ISBN yang berbeda.</span></div>';
        }
    }
    
    // Jika tidak ada error, lakukan INSERT
    if (empty($error)) {
        $query = "INSERT INTO books (judul, penulis, penerbit, tahun_terbit, isbn, kategori, halaman, deskripsi, harga, stock, cover_image) 
                  VALUES ('$judul', '$penulis', '$penerbit', '$tahun_terbit', '$isbn', '$kategori', '$halaman', '$deskripsi', '$harga', '$stock', '$cover_image')";
        
        if (mysqli_query($conn, $query)) {
            header("Location: index.php?pesan=sukses_tambah");
            exit();
        } else {
            $error = '<div class="alert error"><i data-feather="alert-circle"></i><span>Operasi gagal! Silakan coba lagi.</span></div>';
        }
    }
}

// Query untuk stat sidebar
$total_books_query = "SELECT COUNT(*) as total FROM books";
$total_books_result = mysqli_query($conn, $total_books_query);
$total_books_data = mysqli_fetch_assoc($total_books_result);
$total_books = $total_books_data['total'];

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
    <title>Tambah Buku - Readify</title>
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
            max-width: 800px;
            margin: 0 auto;
            background-color: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.1);
        }
        
        .header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .header i {
            color: #667eea;
        }
        
        .header h1 {
            color: #1a202c;
            font-size: 28px;
            font-weight: 700;
        }
        
        .form-group {
            margin-bottom: 24px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: #374151;
            font-weight: 600;
            font-size: 14px;
        }
        
        .required {
            color: #ef4444;
        }
        
        input[type="text"],
        input[type="number"],
        textarea,
        select {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s ease;
        }
        
        input:focus,
        textarea:focus,
        select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        textarea {
            resize: vertical;
            min-height: 120px;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 28px;
            text-decoration: none;
            border-radius: 10px;
            margin: 10px 8px 0 0;
            cursor: pointer;
            border: none;
            font-size: 14px;
            font-weight: 600;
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
        
        .btn-secondary {
            background-color: #6b7280;
            color: white;
        }
        
        .btn-secondary:hover {
            background-color: #4b5563;
            transform: translateY(-2px);
        }
        
        .form-actions {
            margin-top: 32px;
            padding-top: 24px;
            border-top: 2px solid #f0f0f0;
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
            flex-shrink: 0;
        }
        
        .alert.error {
            background-color: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }
        
        .alert.error strong {
            font-weight: 600;
        }
        
        /* Responsiveness */
        @media (max-width: 1024px) {
            .container {
                max-width: 720px;
                padding: 28px;
                border-radius: 16px;
            }
            
            .header h1 {
                font-size: 24px;
            }
        }
        
        @media (max-width: 768px) {
            body {
                display: block;
            }
            
            .sidebar {
                width: 230px;
                padding: 20px 14px;
            }
            
            .main-content,
            .main-content.expanded {
                margin-left: 230px;
                padding: 24px 12px;
            }
            
            .container {
                padding: 22px 16px;
                box-shadow: 0 12px 30px rgba(0,0,0,0.08);
            }
            
            .header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
            
            .form-actions {
                display: flex;
                flex-direction: column;
                gap: 10px;
            }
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
                <a href="index.php">
                    <i data-feather="home"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li>
                <a href="tambah.php" style="background: rgba(255,255,255,0.2); color: white;">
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
                <i data-feather="plus-circle" width="32" height="32"></i>
                <h1>Tambah Buku Baru</h1>
            </div>
            
            <?php echo $error; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label>Judul Buku <span class="required">*</span></label>
                    <input type="text" name="judul" required placeholder="Contoh: Laskar Pelangi" value="<?php echo isset($form_data['judul']) ? htmlspecialchars($form_data['judul']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label>Penulis <span class="required">*</span></label>
                    <input type="text" name="penulis" required placeholder="Contoh: Andrea Hirata" value="<?php echo isset($form_data['penulis']) ? htmlspecialchars($form_data['penulis']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label>Penerbit <span class="required">*</span></label>
                    <input type="text" name="penerbit" required placeholder="Contoh: Bentang Pustaka" value="<?php echo isset($form_data['penerbit']) ? htmlspecialchars($form_data['penerbit']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label>Tahun Terbit <span class="required">*</span></label>
                    <input type="number" name="tahun_terbit" required placeholder="2024" min="1900" max="2100" value="<?php echo isset($form_data['tahun_terbit']) ? htmlspecialchars($form_data['tahun_terbit']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label>ISBN</label>
                    <input type="text" name="isbn" placeholder="978-xxx-xxx-xxx-x" value="<?php echo isset($form_data['isbn']) ? htmlspecialchars($form_data['isbn']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label>Kategori <span class="required">*</span></label>
                    <select name="kategori" required>
                        <option value="">-- Pilih Kategori --</option>
                        <option value="Fiksi" <?php echo (isset($form_data['kategori']) && $form_data['kategori'] == 'Fiksi') ? 'selected' : ''; ?>>Fiksi</option>
                        <option value="Non-Fiksi" <?php echo (isset($form_data['kategori']) && $form_data['kategori'] == 'Non-Fiksi') ? 'selected' : ''; ?>>Non-Fiksi</option>
                        <option value="Sejarah" <?php echo (isset($form_data['kategori']) && $form_data['kategori'] == 'Sejarah') ? 'selected' : ''; ?>>Sejarah</option>
                        <option value="Biografi" <?php echo (isset($form_data['kategori']) && $form_data['kategori'] == 'Biografi') ? 'selected' : ''; ?>>Biografi</option>
                        <option value="Self-Help" <?php echo (isset($form_data['kategori']) && $form_data['kategori'] == 'Self-Help') ? 'selected' : ''; ?>>Self-Help</option>
                        <option value="Teknologi" <?php echo (isset($form_data['kategori']) && $form_data['kategori'] == 'Teknologi') ? 'selected' : ''; ?>>Teknologi</option>
                        <option value="Agama" <?php echo (isset($form_data['kategori']) && $form_data['kategori'] == 'Agama') ? 'selected' : ''; ?>>Agama</option>
                        <option value="Pendidikan" <?php echo (isset($form_data['kategori']) && $form_data['kategori'] == 'Pendidikan') ? 'selected' : ''; ?>>Pendidikan</option>
                        <option value="Lainnya" <?php echo (isset($form_data['kategori']) && $form_data['kategori'] == 'Lainnya') ? 'selected' : ''; ?>>Lainnya</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Jumlah Halaman <span class="required">*</span></label>
                    <input type="number" name="halaman" required placeholder="300" min="1" value="<?php echo isset($form_data['halaman']) ? htmlspecialchars($form_data['halaman']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label>Deskripsi</label>
                    <textarea name="deskripsi" placeholder="Tulis deskripsi singkat tentang buku ini..."><?php echo isset($form_data['deskripsi']) ? htmlspecialchars($form_data['deskripsi']) : ''; ?></textarea>
                </div>
                
                <div class="form-group">
                    <label>Harga (Rp) <span class="required">*</span></label>
                    <input type="number" name="harga" required placeholder="50000" min="0" step="1000" value="<?php echo isset($form_data['harga']) ? htmlspecialchars($form_data['harga']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label>Stock <span class="required">*</span></label>
                    <input type="number" name="stock" required placeholder="10" min="0" value="<?php echo isset($form_data['stock']) ? htmlspecialchars($form_data['stock']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label>Cover Image (Upload File)</label>
                    <input type="text" name="cover_image" placeholder="images/laskar_pelangi.jpg" value="<?php echo isset($form_data['cover_image']) ? htmlspecialchars($form_data['cover_image']) : ''; ?>">
                    <small style="color: #9ca3af; margin-top: 5px; display: block;">Masukkan path file relatif (contoh: images/laskar_pelangi.jpg). File disimpan di folder admin/images/</small>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i data-feather="save"></i>
                        Simpan Buku
                    </button>
                    <a href="index.php" class="btn btn-secondary">
                        <i data-feather="arrow-left"></i>
                        Kembali
                    </a>
                </div>
            </form>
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
    </script>
</body>
</html>

<?php
mysqli_close($conn);
?>