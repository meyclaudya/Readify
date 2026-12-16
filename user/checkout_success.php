<?php
require_once __DIR__ . '/layout.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$callback_status = $_GET['status'] ?? 'pending'; // dari Midtrans (success / pending)
$trx = null;
$error_msg = '';

if ($id > 0) {
    $result = mysqli_query($conn, "SELECT * FROM transactions WHERE id = $id LIMIT 1");
    if ($result && mysqli_num_rows($result) === 1) {
        $trx = mysqli_fetch_assoc($result);
    }
}

// HANYA jika Midtrans mengembalikan status "success" dan transaksi belum dibayar,
// maka stok dikurangi dan status diubah menjadi "paid" (menyesuaikan enum di database).
if ($trx && $callback_status === 'success' && !in_array(strtolower($trx['status']), ['paid'])) {
    mysqli_begin_transaction($conn);
    try {
        $items_res = mysqli_query($conn, "SELECT * FROM transaction_items WHERE transaction_id = $id");
        if (!$items_res) {
            throw new Exception('Gagal mengambil data item transaksi.');
        }
        while ($item = mysqli_fetch_assoc($items_res)) {
            $book_id = (int)$item['book_id'];
            $qty = (int)$item['jumlah'];
            $sqlStock = "UPDATE books SET stock = stock - $qty WHERE id = $book_id AND stock >= $qty";
            if (!mysqli_query($conn, $sqlStock) || mysqli_affected_rows($conn) === 0) {
                throw new Exception('Gagal mengurangi stok untuk buku ID ' . $book_id);
            }
        }
        $update_trx = mysqli_query($conn, "UPDATE transactions SET status = 'paid' WHERE id = $id");
        if (!$update_trx) {
            throw new Exception('Gagal mengubah status transaksi.');
        }
        mysqli_commit($conn);
        $trx['status'] = 'paid';
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $error_msg = $e->getMessage();
    }
}
?>

    <div class="page-title">
        <div>
            <h2>Status Checkout</h2>
            <p>Ini adalah halaman ringkasan setelah simulasi pembayaran Midtrans Sandbox.</p>
        </div>
    </div>

    <?php if ($error_msg): ?>
        <div class="alert alert-error">
            <i data-feather="alert-circle"></i>
            <span><?php echo htmlspecialchars($error_msg); ?></span>
        </div>
    <?php endif; ?>

    <?php if ($trx): ?>
        <?php if (in_array(strtolower($trx['status']), ['paid'])): ?>
            <div class="alert alert-success">
                <i data-feather="check-circle"></i>
                <div>
                    <div>Terima kasih, <strong><?php echo htmlspecialchars($trx['nama_pembeli']); ?></strong>.</div>
                    <div>Pembayaran kamu berhasil.</div>
                    <div>ID Transaksi: <strong>#<?php echo $trx['id']; ?></strong> • Status: <strong><?php echo htmlspecialchars($trx['status']); ?></strong></div>
                </div>
            </div>
        <?php else: ?>
            <div class="alert alert-error">
                <i data-feather="alert-circle"></i>
                <div>
                    <div>Maaf, <strong><?php echo htmlspecialchars($trx['nama_pembeli']); ?></strong>.</div>
                    <div>Pembayaran gagal, silahkan checkout kembali.</div>
                    <div>Status saat ini: <strong><?php echo htmlspecialchars($trx['status']); ?></strong></div>
                </div>
            </div>
        <?php endif; ?>

        <div style="background:white;border-radius:16px;padding:18px 20px;border:1px solid #e5e7eb;margin-bottom:14px;">
            <div style="font-size:13px;color:#6b7280;">Total yang dibayar</div>
            <div style="font-size:20px;font-weight:700;color:#16a34a;"><?php echo format_rupiah($trx['total_harga']); ?></div>
            <div style="font-size:12px;color:#9ca3af;margin-top:4px;">Total item: <?php echo (int)$trx['total_item']; ?> • <?php echo htmlspecialchars($trx['created_at']); ?></div>
        </div>
    <?php else: ?>
        <div class="alert alert-error">
            <i data-feather="alert-circle"></i>
            <span>Data transaksi tidak ditemukan.</span>
        </div>
    <?php endif; ?>

    <a href="index.php" class="btn btn-primary">
        <i data-feather="home"></i>
        <span>Kembali ke Beranda</span>
    </a>

    <footer>
        <span class="footer-left">
            <span>&copy; <?php echo date('Y'); ?> Readify</span>
            <span>•</span>
            <span>Toko buku digital anda.</span>
        </span>
        <span class="footer-right">
        </span>
    </footer>

    <script>
        feather.replace();
    </script>
</body>
</html>

