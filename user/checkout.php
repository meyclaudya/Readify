<?php
require_once __DIR__ . '/layout.php';
require_once __DIR__ . '/midtrans_config.php';

$cart = $_SESSION['cart'];
if (empty($cart)) {
    header('Location: cart.php');
    exit;
}

// Hitung total
$total_item = 0;
$total_harga = 0;
foreach ($cart as $item) {
    $total_item += $item['qty'];
    $total_harga += $item['harga'] * $item['qty'];
}

$errors = [];
$snapToken = null;
$transaction_id = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $nama = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telepon = trim($_POST['telepon'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');

    if ($nama === '') $errors[] = 'Nama wajib diisi.';
    if ($email === '') $errors[] = 'Email wajib diisi.';
    if ($telepon === '') $errors[] = 'Telepon wajib diisi.';
    if ($alamat === '') $errors[] = 'Alamat wajib diisi.';

    // Validasi stok terbaru
    foreach ($cart as $item) {
        $book_id = (int)$item['id'];
        $cek = mysqli_query($conn, "SELECT stock FROM books WHERE id = $book_id LIMIT 1");
        if (!$cek || mysqli_num_rows($cek) === 0) {
            $errors[] = 'Buku dengan ID ' . $book_id . ' tidak ditemukan.';
            continue;
        }
        $b = mysqli_fetch_assoc($cek);
        if ($b['stock'] < $item['qty']) {
            $errors[] = 'Stok untuk "' . htmlspecialchars($item['judul']) . '" tidak mencukupi.';
        }
    }

    if (empty($errors)) {
        mysqli_begin_transaction($conn);
        try {
            // Simpan ke tabel transactions
            $nama_esc = mysqli_real_escape_string($conn, $nama);
            $email_esc = mysqli_real_escape_string($conn, $email);
            $telepon_esc = mysqli_real_escape_string($conn, $telepon);
            $alamat_esc = mysqli_real_escape_string($conn, $alamat);

            $sqlTrx = "INSERT INTO transactions (nama_pembeli, email, telepon, alamat, total_harga, total_item, status, created_at)
                       VALUES ('$nama_esc', '$email_esc', '$telepon_esc', '$alamat_esc', $total_harga, $total_item, 'pending', NOW())";
            if (!mysqli_query($conn, $sqlTrx)) {
                throw new Exception('Gagal menyimpan transaksi: ' . mysqli_error($conn));
            }
            $transaction_id = mysqli_insert_id($conn);

            // Simpan item (stok akan dikurangi saat pembayaran sukses)
            foreach ($cart as $item) {
                $book_id = (int)$item['id'];
                $judul_esc = mysqli_real_escape_string($conn, $item['judul']);
                $harga = (int)$item['harga'];
                $qty = (int)$item['qty'];
                $subtotal = $harga * $qty;

                $sqlItem = "INSERT INTO transaction_items (transaction_id, book_id, judul_buku, harga, jumlah, subtotal)
                            VALUES ($transaction_id, $book_id, '$judul_esc', $harga, $qty, $subtotal)";
                if (!mysqli_query($conn, $sqlItem)) {
                    throw new Exception('Gagal menyimpan item transaksi: ' . mysqli_error($conn));
                }
            }

            mysqli_commit($conn);

            // Setelah transaksi tersimpan dan stok berkurang, buat transaksi Midtrans (sandbox)
            $order_id = 'READIFY-' . $transaction_id . '-' . time();

            $items = [];
            foreach ($cart as $item) {
                $items[] = [
                    'id' => (string)$item['id'],
                    'price' => (int)$item['harga'],
                    'quantity' => (int)$item['qty'],
                    'name' => substr($item['judul'], 0, 50),
                ];
            }

            $payload = [
                'transaction_details' => [
                    'order_id' => $order_id,
                    'gross_amount' => (int)$total_harga,
                ],
                'customer_details' => [
                    'first_name' => $nama,
                    'email' => $email,
                    'phone' => $telepon,
                    'billing_address' => [
                        'first_name' => $nama,
                        'phone' => $telepon,
                        'address' => $alamat,
                    ],
                    'shipping_address' => [
                        'first_name' => $nama,
                        'phone' => $telepon,
                        'address' => $alamat,
                    ],
                ],
                'item_details' => $items,
            ];

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, MIDTRANS_API_URL . '/snap/v1/transactions');
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'Accept: application/json',
                'Authorization: Basic ' . base64_encode(MIDTRANS_SERVER_KEY . ':'),
            ]);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));

            $result = curl_exec($ch);
            if (curl_errno($ch)) {
                $errors[] = 'Gagal menghubungi Midtrans: ' . curl_error($ch);
            } else {
                $response = json_decode($result, true);
                if (isset($response['token'])) {
                    $snapToken = $response['token'];
                } else {
                    $errors[] = 'Respons Midtrans tidak valid: ' . htmlspecialchars($result);
                }
            }
            curl_close($ch);

            // Kosongkan keranjang hanya jika transaksi tersimpan
            $_SESSION['cart'] = [];
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $errors[] = $e->getMessage();
        }
    }
}
?>

    <div class="page-title">
        <div>
            <h2>Checkout</h2>
            <p>Isi data pembeli lalu lanjutkan pembayaran dengan Midtrans.</p>
        </div>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <i data-feather="alert-circle"></i>
            <div>
                <?php foreach ($errors as $e): ?>
                    <div><?php echo $e; ?></div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($snapToken && $transaction_id): ?>
        <div class="alert alert-success">
            <i data-feather="check-circle"></i>
            <span>Transaksi berhasil dibuat. Klik tombol di bawah untuk pembayaran Midtrans.</span>
        </div>

        <div style="margin-bottom:16px;padding:12px 14px;border-radius:12px;background:white;border:1px solid #e5e7eb;">
            <div style="font-size:13px;color:#6b7280;">Total yang dibayar</div>
            <div style="font-size:20px;font-weight:700;color:#16a34a;"><?php echo format_rupiah($total_harga); ?></div>
        </div>

        <button id="pay-button" class="btn btn-primary">
            <i data-feather="credit-card"></i>
            <span>Bayar dengan Midtrans</span>
        </button>

        <a href="index.php" class="btn btn-outline" style="margin-left:8px;">
            <i data-feather="home"></i><span>Kembali ke Beranda</span>
        </a>

        <footer>
            &copy; <?php echo date('Y'); ?> Readify - Toko buku digital anda.
        </footer>

        <script src="https://app.sandbox.midtrans.com/snap/snap.js" data-client-key="<?php echo MIDTRANS_CLIENT_KEY; ?>"></script>
        <script>
            feather.replace();
            var payButton = document.getElementById('pay-button');
            var snapToken = "<?php echo $snapToken; ?>";

            payButton.addEventListener('click', function () {
                window.snap.pay(snapToken, {
                    onSuccess: function (result) {
                        window.location = 'checkout_success.php?id=<?php echo $transaction_id; ?>&status=success';
                    },
                    onPending: function (result) {
                        window.location = 'checkout_success.php?id=<?php echo $transaction_id; ?>&status=pending';
                    },
                    onError: function (result) {
                        alert('Simulasi pembayaran gagal. Detail ada di console.');
                        console.log(result);
                    },
                    onClose: function () {
                        alert('Popup ditutup tanpa menyelesaikan pembayaran (simulasi).');
                    }
                });
            });
        </script>
    </div>
</body>
</html>
    <?php else: ?>
        <div style="display:grid;grid-template-columns:2fr 1.5fr;gap:20px;align-items:flex-start;">
            <form method="post" style="background:white;border-radius:16px;padding:18px 20px;border:1px solid #e5e7eb;">
                <h3 style="font-size:16px;font-weight:600;color:#111827;margin-bottom:12px;">Data Pembeli</h3>
                <div style="display:flex;flex-direction:column;gap:10px;font-size:13px;color:#111827;">
                    <div>
                        <label>Nama Lengkap</label><br>
                        <input type="text" name="nama" value="<?php echo htmlspecialchars($_POST['nama'] ?? ''); ?>" style="width:100%;padding:8px 10px;border-radius:8px;border:1px solid #e5e7eb;margin-top:4px;">
                    </div>
                    <div>
                        <label>Email</label><br>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" style="width:100%;padding:8px 10px;border-radius:8px;border:1px solid #e5e7eb;margin-top:4px;">
                    </div>
                    <div>
                        <label>No. Telepon</label><br>
                        <input type="text" name="telepon" value="<?php echo htmlspecialchars($_POST['telepon'] ?? ''); ?>" style="width:100%;padding:8px 10px;border-radius:8px;border:1px solid #e5e7eb;margin-top:4px;">
                    </div>
                    <div>
                        <label>Alamat Lengkap</label><br>
                        <textarea name="alamat" rows="4" style="width:100%;padding:8px 10px;border-radius:8px;border:1px solid #e5e7eb;margin-top:4px;"><?php echo htmlspecialchars($_POST['alamat'] ?? ''); ?></textarea>
                    </div>
                </div>
                <button type="submit" name="place_order" class="btn btn-primary" style="margin-top:14px;">
                    <i data-feather="arrow-right-circle"></i>
                    <span>Buat Transaksi & Dapatkan Link Midtrans</span>
                </button>
                <a href="cart.php" class="btn btn-outline" style="margin-left:8px;margin-top:14px;">
                    <i data-feather="arrow-left"></i><span>Kembali ke Keranjang</span>
                </a>
            </form>

            <div style="background:white;border-radius:16px;padding:18px 20px;border:1px solid #e5e7eb;">
                <h3 style="font-size:16px;font-weight:600;color:#111827;margin-bottom:12px;">Ringkasan Pesanan</h3>
                <div style="max-height:260px;overflow-y:auto;margin-bottom:10px;">
                    <?php foreach ($cart as $item): ?>
                        <div style="display:flex;justify-content:space-between;align-items:center;padding:6px 0;border-bottom:1px solid #f3f4f6;font-size:13px;">
                            <div>
                                <div style="font-weight:500;"><?php echo htmlspecialchars($item['judul']); ?></div>
                                <div style="font-size:12px;color:#6b7280;">Qty: <?php echo (int)$item['qty']; ?> x <?php echo format_rupiah($item['harga']); ?></div>
                            </div>
                            <div style="font-weight:600;color:#111827;"><?php echo format_rupiah($item['harga'] * $item['qty']); ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div style="display:flex;justify-content:space-between;align-items:center;margin-top:8px;">
                    <div style="font-size:13px;color:#6b7280;">Total Item: <strong><?php echo $total_item; ?></strong></div>
                    <div style="font-size:16px;font-weight:700;color:#16a34a;"><?php echo format_rupiah($total_harga); ?></div>
                </div>
            </div>
        </div>

        <footer>
            &copy; <?php echo date('Y'); ?> Readify - Toko buku digital anda.
        </footer>

        <script>
            feather.replace();
        </script>
    </div>
</body>
</html>
    <?php endif; ?>

