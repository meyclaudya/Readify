<?php
include_once __DIR__ . '/../admin/koneksi.php';

function format_rupiah($angka)
{
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

// Inisialisasi keranjang di session
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Readify - Toko Buku</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/feather-icons/dist/feather.min.js"></script>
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
        }
        .navbar {
            position: sticky;
            top: 0;
            z-index: 10;
            background: white;
            box-shadow: 0 4px 12px rgba(15,23,42,0.06);
            padding: 14px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .navbar-left {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .navbar-left h1 {
            font-size: 22px;
            font-weight: 700;
            color: #1f2937;
        }
        .navbar-left span {
            color: #6366f1;
        }
        .navbar-links {
            display: flex;
            align-items: center;
            gap: 18px;
        }
        .navbar-links a {
            text-decoration: none;
            font-size: 14px;
            color: #4b5563;
            font-weight: 500;
        }
        .navbar-links a.active {
            color: #4f46e5;
        }
        .navbar-cart {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 999px;
            border: 1px solid #e5e7eb;
            background: #f9fafb;
            font-size: 13px;
            color: #111827;
            text-decoration: none;
        }
        .navbar-cart i {
            width: 18px;
            height: 18px;
        }
        .badge-pill {
            background: #4f46e5;
            color: white;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 600;
        }
        .container {
            max-width: 1200px;
            margin: 32px auto;
            padding: 0 16px 40px 16px;
        }
        .page-title {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 24px;
        }
        .page-title h2 {
            font-size: 24px;
            font-weight: 700;
            color: #111827;
        }
        .page-title p {
            font-size: 13px;
            color: #6b7280;
        }
        .alert {
            padding: 12px 14px;
            border-radius: 10px;
            margin-bottom: 18px;
            font-size: 13px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .alert-success {
            background: #ecfdf3;
            border: 1px solid #bbf7d0;
            color: #166534;
        }
        .alert-error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #b91c1c;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 10px 18px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 500;
            text-decoration: none;
            border: none;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .btn-primary {
            background: linear-gradient(135deg, #4f46e5, #6366f1);
            color: white;
        }
        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 10px 24px rgba(79,70,229,0.35);
        }
        .btn-outline {
            background: white;
            border: 1px solid #e5e7eb;
            color: #111827;
        }
        .btn-outline:hover {
            background: #f3f4f6;
        }
        footer {
            margin-top: 32px;
            padding: 18px 24px 22px;
            font-size: 12px;
            color: #9ca3af;
            border-top: 1px solid #e5e7eb;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        footer span.footer-left {
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        footer span.footer-right {
            font-size: 11px;
            color: #9ca3af;
        }
        
        /* Responsiveness */
        @media (max-width: 1024px) {
            .navbar {
                padding: 12px 18px;
            }
            .container {
                max-width: 1000px;
                margin: 24px auto;
                padding: 0 14px 32px 14px;
            }
            .page-title h2 {
                font-size: 22px;
            }
        }
        
        @media (max-width: 768px) {
            .navbar {
                padding: 10px 16px;
            }
            .navbar-left h1 {
                font-size: 18px;
            }
            .navbar-links {
                gap: 10px;
            }
            .container {
                margin: 20px auto;
                padding: 0 12px 28px 12px;
            }
            .page-title {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            .page-title form {
                width: 100%;
            }
            .page-title form input[type="text"] {
                width: 100% !important;
                min-width: 0 !important;
            }
            footer {
                flex-direction: column;
                align-items: flex-start;
                gap: 6px;
            }
        }
        
        @media (max-width: 480px) {
            .navbar {
                flex-direction: column;
                align-items: flex-start;
                gap: 8px;
            }
            .navbar-links {
                width: 100%;
                justify-content: space-between;
                gap: 6px;
                flex-wrap: wrap;
            }
            .navbar-cart {
                width: 100%;
                justify-content: space-between;
            }
        }
    </style>
</head>
<body>
    <?php
    $cart_count = 0;
    foreach ($_SESSION['cart'] as $item) {
        $cart_count += $item['qty'];
    }
    $current = basename($_SERVER['PHP_SELF']);
    ?>
    <nav class="navbar">
        <div class="navbar-left">
            <i data-feather="book-open"></i>
            <h1>Readify<span>.</span></h1>
        </div>
        <div class="navbar-links">
            <a href="index.php" class="<?php echo $current === 'index.php' ? 'active' : ''; ?>">Beranda</a>
            <a href="cart.php" class="<?php echo $current === 'cart.php' ? 'active' : ''; ?>">Keranjang</a>
            <a href="cart.php" class="navbar-cart">
                <i data-feather="shopping-cart"></i>
                <span>Keranjang</span>
                <span class="badge-pill"><?php echo $cart_count; ?></span>
            </a>
        </div>
    </nav>

    <div class="container">
