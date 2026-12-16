<?php
require_once __DIR__ . '/layout.php';

// Aksi keranjang
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $book_id = (int)($_POST['book_id'] ?? 0);
        $qty = max(1, (int)($_POST['qty'] ?? 1));

        $book = mysqli_query($conn, "SELECT * FROM books WHERE id = $book_id LIMIT 1");
        if ($book && mysqli_num_rows($book) === 1) {
            $b = mysqli_fetch_assoc($book);
            if ($b['stock'] < $qty) {
                echo "<script>window.location='index.php?status=nostock';</script>";
                exit;
            }

            if (isset($_SESSION['cart'][$book_id])) {
                $newQty = $_SESSION['cart'][$book_id]['qty'] + $qty;
                if ($newQty > $b['stock']) {
                    $newQty = $b['stock'];
                }
                $_SESSION['cart'][$book_id]['qty'] = $newQty;
            } else {
                $_SESSION['cart'][$book_id] = [
                    'id' => $b['id'],
                    'judul' => $b['judul'],
                    'harga' => (int)$b['harga'],
                    'qty' => $qty,
                ];
            }
            echo "<script>window.location='index.php?status=added';</script>";
            exit;
        }
    } elseif ($action === 'update') {
        if (isset($_POST['qty']) && is_array($_POST['qty'])) {
            foreach ($_POST['qty'] as $book_id => $qty) {
                $book_id = (int)$book_id;
                $qty = (int)$qty;
                if ($qty <= 0) {
                    unset($_SESSION['cart'][$book_id]);
                } elseif (isset($_SESSION['cart'][$book_id])) {
                    // cek stok
                    $book = mysqli_query($conn, "SELECT stock FROM books WHERE id = $book_id LIMIT 1");
                    if ($book && mysqli_num_rows($book) === 1) {
                        $b = mysqli_fetch_assoc($book);
                        if ($qty > $b['stock']) {
                            $qty = $b['stock'];
                        }
                    }
                    $_SESSION['cart'][$book_id]['qty'] = $qty;
                }
            }
        }
    } elseif ($action === 'clear') {
        $_SESSION['cart'] = [];
    }
}

$cart = $_SESSION['cart'];

$total_item = 0;
$total_harga = 0;
foreach ($cart as $item) {
    $total_item += $item['qty'];
    $total_harga += $item['harga'] * $item['qty'];
}
?>

    <div class="page-title">
        <div>
            <h2>Keranjang Belanja</h2>
            <p>Periksa kembali buku yang akan kamu beli sebelum checkout.</p>
        </div>
    </div>

    <?php if (empty($cart)): ?>
        <div class="alert alert-error">
            <i data-feather="shopping-cart"></i>
            <span>Keranjangmu masih kosong. Yuk pilih buku di halaman beranda.</span>
        </div>
        <a href="index.php" class="btn btn-primary"><i data-feather="arrow-left"></i><span>Kembali ke Beranda</span></a>
    <?php else: ?>
        <form method="post" style="margin-bottom:16px;">
            <input type="hidden" name="action" value="update">
            <div style="background:white;border-radius:16px;border:1px solid #e5e7eb;overflow:hidden;">
                <table style="width:100%;border-collapse:collapse;">
                    <thead style="background:#f9fafb;">
                        <tr>
                            <th style="text-align:left;padding:10px 12px;font-size:12px;color:#6b7280;">Buku</th>
                            <th style="text-align:center;padding:10px 12px;font-size:12px;color:#6b7280;">Harga</th>
                            <th style="text-align:center;padding:10px 12px;font-size:12px;color:#6b7280;">Jumlah</th>
                            <th style="text-align:right;padding:10px 12px;font-size:12px;color:#6b7280;">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cart as $id => $item): ?>
                            <tr style="border-top:1px solid #e5e7eb;">
                                <td style="padding:10px 12px;font-size:13px;color:#111827;">
                                    <strong><?php echo htmlspecialchars($item['judul']); ?></strong>
                                </td>
                                <td style="padding:10px 12px;font-size:13px;color:#16a34a;text-align:center;">
                                    <?php echo format_rupiah($item['harga']); ?>
                                </td>
                                <td style="padding:10px 12px;text-align:center;">
                                    <input type="number" name="qty[<?php echo $id; ?>]" value="<?php echo (int)$item['qty']; ?>" min="0" style="width:70px;padding:6px 8px;border-radius:8px;border:1px solid #e5e7eb;font-size:13px;">
                                </td>
                                <td style="padding:10px 12px;font-size:13px;color:#111827;text-align:right;">
                                    <?php echo format_rupiah($item['harga'] * $item['qty']); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-top:12px;">
                <div style="font-size:13px;color:#6b7280;">
                    Total Item: <strong><?php echo $total_item; ?></strong>
                </div>
                <div style="display:flex;align-items:center;gap:8px;">
                    <button type="submit" class="btn btn-outline"><i data-feather="refresh-ccw"></i><span>Update</span></button>
                </div>
            </div>
        </form>

        <form method="post" style="display:flex;justify-content:space-between;align-items:center;gap:10px;margin-top:8px;">
            <div style="font-size:15px;">
                <span style="color:#6b7280;">Total Pembayaran:</span>
                <strong style="color:#16a34a;"><?php echo format_rupiah($total_harga); ?></strong>
            </div>
            <div style="display:flex;gap:8px;">
                <button type="submit" name="action" value="clear" class="btn btn-outline" onclick="return confirm('Kosongkan keranjang?');">
                    <i data-feather="trash-2"></i><span>Kosongkan</span>
                </button>
                <a href="checkout.php" class="btn btn-primary">
                    <i data-feather="credit-card"></i><span>Lanjut Checkout</span>
                </a>
            </div>
        </form>
    <?php endif; ?>

    <footer>
        &copy; <?php echo date('Y'); ?> Readify - Toko buku digital anda.
    </footer>

    <script>
        feather.replace();
    </script>
</body>
</html>

