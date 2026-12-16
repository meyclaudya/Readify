<?php
include 'koneksi.php';

// Cek login admin
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Handle Delete Transaction
if (isset($_GET['delete_id'])) {
    $delete_id = (int)$_GET['delete_id'];
    
    // Delete transaction items first
    $delete_items = "DELETE FROM transaction_items WHERE transaction_id = $delete_id";
    mysqli_query($conn, $delete_items);
    
    // Delete transaction
    $delete_trx = "DELETE FROM transactions WHERE id = $delete_id";
    if (mysqli_query($conn, $delete_trx)) {
        header("Location: transactions.php?msg=deleted");
        exit();
    }
}

// Ambil data statistik untuk sidebar (reuse dari index)
$count_query = "SELECT COUNT(*) as total FROM books";
$count_result = mysqli_query($conn, $count_query);
$count_data = mysqli_fetch_assoc($count_result);
$total_books = $count_data['total'] ?? 0;

$total_stock_query = "SELECT SUM(stock) as total_stock FROM books";
$total_stock_result = mysqli_query($conn, $total_stock_query);
$total_stock_data = mysqli_fetch_assoc($total_stock_result);
$total_stock = $total_stock_data['total_stock'] ?? 0;

$low_stock_query = "SELECT COUNT(*) as low_stock FROM books WHERE stock < 5";
$low_stock_result = mysqli_query($conn, $low_stock_query);
$low_stock_data = mysqli_fetch_assoc($low_stock_result);
$low_stock = $low_stock_data['low_stock'] ?? 0;

// Kategori list
$kategori_query = "SELECT kategori, COUNT(*) as jumlah FROM books GROUP BY kategori ORDER BY jumlah DESC";
$kategori_result = mysqli_query($conn, $kategori_query);

// Filter status
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';

// Ambil transaksi dengan detail items
$trx_query = "
    SELECT t.*, 
           GROUP_CONCAT(ti.judul_buku SEPARATOR ', ') as buku_dibeli
    FROM transactions t
    LEFT JOIN transaction_items ti ON t.id = ti.transaction_id
";

if ($status_filter != 'all') {
    $trx_query .= " WHERE t.status = '" . mysqli_real_escape_string($conn, $status_filter) . "'";
}

$trx_query .= " GROUP BY t.id ORDER BY t.created_at DESC";
$trx_result = mysqli_query($conn, $trx_query);

// Hitung total transaksi untuk badge
$total_trx_q = mysqli_query($conn, "SELECT COUNT(*) AS jml FROM transactions");
$total_trx_row = $total_trx_q ? mysqli_fetch_assoc($total_trx_q) : ['jml' => 0];
$total_trx_count = (int)($total_trx_row['jml'] ?? 0);

// Hitung jumlah per status
$status_counts = [
    'all' => $total_trx_count,
    'pending' => 0,
    'paid' => 0
];

$status_query = "SELECT status, COUNT(*) as count FROM transactions GROUP BY status";
$status_result = mysqli_query($conn, $status_query);
while ($row = mysqli_fetch_assoc($status_result)) {
    $status_counts[$row['status']] = (int)$row['count'];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Readify - Transaksi</title>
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
            transition: background-color 0.2s ease;
        }
        
        table tbody tr:hover {
            background-color: #f9fafb;
        }

        table tbody tr a {
            outline: none;
            text-decoration: none;
        }
        
        table tbody tr:last-child td {
            border-bottom: none;
        }
        
        .price {
            font-weight: 600;
            color: #059669;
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
        
        .search-icon {
            color: #667eea;
            width: 24px;
            height: 24px;
            flex-shrink: 0;
            transition: all 0.3s ease;
        }
        
        .search-wrapper {
            flex: 1;
            display: flex;
            align-items: center;
            gap: 0;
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

        /* Filter Status */
        .filter-container {
            margin-bottom: 30px;
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            padding: 20px;
            background: #f8fafc;
            border-radius: 12px;
            border: 2px solid #e5e7eb;
        }

        .filter-label {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            color: #475569;
            font-size: 14px;
        }

        .filter-label i {
            width: 18px;
            height: 18px;
            color: #667eea;
        }

        .filter-btn {
            padding: 8px 16px;
            border: 2px solid #e5e7eb;
            background: white;
            border-radius: 8px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 500;
            transition: all 0.3s ease;
            text-decoration: none;
            color: #475569;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .filter-btn:hover {
            background: #f3f4f6;
            border-color: #d1d5db;
            color: #475569;
        }

        .filter-btn:focus {
            outline: none;
        }

        .filter-btn.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-color: #667eea;
        }

        .filter-btn .badge {
            background: rgba(0,0,0,0.1);
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }

        .filter-btn.active .badge {
            background: rgba(255,255,255,0.2);
        }

        /* Action Buttons */
        .action-btns {
            display: flex;
            gap: 8px;
            justify-content: center;
        }

        .btn-action {
            padding: 8px 12px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            font-size: 12px;
            font-weight: 500;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
        }

        .btn-action i {
            width: 14px;
            height: 14px;
        }

        .btn-edit {
            background-color: #fbbf24;
            color: #78350f;
        }

        .btn-edit:hover {
            background-color: #f59e0b;
        }

        .btn-delete {
            background-color: #ef4444;
            color: white;
        }

        .btn-delete:hover {
            background-color: #dc2626;
        }

        .btn-action:focus {
            outline: none;
        }

        /* Status Badge */
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-align: center;
            display: inline-block;
        }

        .status-pending {
            background: #fef3c7;
            color: #92400e;
        }

        .status-proses {
            background: #dbeafe;
            color: #1e40af;
        }

        .status-selesai {
            background: #d1fae5;
            color: #065f46;
        }

        .status-paid {
            background: #d1fae5;
            color: #065f46;
        }

        .status-dibatalkan {
            background: #fee2e2;
            color: #991b1b;
        }

        /* Alert Messages */
        .alert {
            padding: 16px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideDown 0.3s ease;
        }

        .alert i {
            width: 20px;
            height: 20px;
        }

        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #6ee7b7;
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
                <a href="tambah.php">
                    <i data-feather="plus-circle"></i>
                    <span>Tambah Buku</span>
                </a>
            </li>
            <li>
                <a href="transactions.php" style="background: rgba(255,255,255,0.2); color: white;">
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
            <?php if (isset($_GET['msg'])): ?>
                <?php if ($_GET['msg'] == 'deleted'): ?>
                    <div class="alert alert-success">
                        <i data-feather="check-circle"></i>
                        <span>Transaksi berhasil dihapus!</span>
                    </div>
                <?php elseif ($_GET['msg'] == 'updated'): ?>
                    <div class="alert alert-success">
                        <i data-feather="check-circle"></i>
                        <span>Transaksi berhasil diperbarui!</span>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <div class="header">
                <div class="header-title">
                    <h1>Transaksi</h1>
                    <div class="header-stat">
                        <i data-feather="credit-card"></i>
                        <span>Total Transaksi: <strong><?php echo $total_trx_count; ?></strong></span>
                    </div>
                </div>
            </div>

            <!-- Filter Status -->
            <div class="filter-container">
                <div class="filter-label">
                    <i data-feather="filter"></i>
                    <span>Filter Status:</span>
                </div>
                <a href="?status=all" class="filter-btn <?php echo $status_filter == 'all' ? 'active' : ''; ?>">
                    all
                    <span class="badge"><?php echo $status_counts['all']; ?></span>
                </a>
                <a href="?status=pending" class="filter-btn <?php echo $status_filter == 'pending' ? 'active' : ''; ?>">
                    pending
                    <span class="badge"><?php echo $status_counts['pending']; ?></span>
                </a>
                <a href="?status=paid" class="filter-btn <?php echo $status_filter == 'paid' ? 'active' : ''; ?>">
                    paid
                    <span class="badge"><?php echo $status_counts['paid']; ?></span>
                </a>
            </div>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nama Pembeli</th>
                            <th>Email</th>
                            <th>Alamat</th>
                            <th>Judul Buku</th>
                            <th>Total Item</th>
                            <th>Total Harga</th>
                            <th>Status</th>
                            <th>Tanggal</th>
                            <th style="text-align: center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($trx_result && mysqli_num_rows($trx_result) > 0): ?>
                            <?php while ($row = mysqli_fetch_assoc($trx_result)): ?>
                                <?php
                                // Format buku dibeli
                                $buku_list = '';
                                if (!empty($row['buku_dibeli'])) {
                                    $judul_array = explode(', ', $row['buku_dibeli']);
                                    $buku_items = array_map('htmlspecialchars', $judul_array);
                                    $buku_list = implode('<br>', $buku_items);
                                }
                                
                                // Status badge class
                                $status_class = '';
                                switch ($row['status']) {
                                    case 'pending':
                                        $status_class = 'status-pending';
                                        break;
                                    case 'paid':
                                        $status_class = 'status-paid';
                                        break;
                                }
                                ?>
                                <tr>
                                    <td><?php echo $row['id']; ?></td>
                                    <td><?php echo htmlspecialchars($row['nama_pembeli']); ?></td>
                                    <td><?php echo htmlspecialchars($row['email']); ?></td>
                                    <td style="max-width: 250px; font-size: 13px; line-height: 1.5;">
                                        <?php echo !empty($row['alamat']) ? htmlspecialchars($row['alamat']) : '<span style="color: #9ca3af;">-</span>'; ?>
                                    </td>
                                    <td style="max-width: 300px; font-size: 13px; line-height: 1.6;">
                                        <?php echo $buku_list ?: '<span style="color: #9ca3af;">Tidak ada item</span>'; ?>
                                    </td>
                                    <td><?php echo (int)$row['total_item']; ?></td>
                                    <td class="price">Rp <?php echo number_format($row['total_harga'], 0, ',', '.'); ?></td>
                                    <td>
                                        <span class="status-badge <?php echo $status_class; ?>">
                                            <?php echo htmlspecialchars($row['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($row['created_at']); ?></td>
                                    <td>
                                        <div class="action-btns">
                                            <a href="edit_transaction.php?id=<?php echo $row['id']; ?>" class="btn-action btn-edit" title="Edit">
                                                <i data-feather="edit-2"></i>
                                                <span>Edit</span>
                                            </a>
                                            <a href="?delete_id=<?php echo $row['id']; ?>" 
                                               class="btn-action btn-delete" 
                                               title="Hapus"
                                               onclick="return confirm('Apakah Anda yakin ingin menghapus transaksi ini?');">
                                                <i data-feather="trash-2"></i>
                                                <span>Hapus</span>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="10" class="no-data">
                                    <i data-feather="inbox"></i><br>
                                    <?php 
                                    if ($status_filter != 'all') {
                                        echo "Tidak ada transaksi dengan status <strong>" . htmlspecialchars($status_filter) . "</strong>.";
                                    } else {
                                        echo "Belum ada transaksi.";
                                    }
                                    ?>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        feather.replace();

        // Sidebar Toggle (reuse dari index)
        const sidebar = document.getElementById('sidebar');
        const sidebarToggle = document.getElementById('sidebarToggle');
        const mainContent = document.querySelector('.main-content');
        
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

        // Auto hide alert after 3 seconds
        setTimeout(function() {
            const alert = document.querySelector('.alert');
            if (alert) {
                alert.style.opacity = '0';
                alert.style.transform = 'translateY(-10px)';
                setTimeout(() => alert.remove(), 300);
            }
        }, 3000);
    </script>
</body>
</html>