<?php
require_once __DIR__ . '/layout.php';

// Ambil semua buku yang stoknya masih ada
$search = isset($_GET['q']) ? mysqli_real_escape_string($conn, $_GET['q']) : '';

if ($search) {
    $sql = "SELECT * FROM books 
            WHERE (judul LIKE '%$search%' 
                OR penulis LIKE '%$search%' 
                OR penerbit LIKE '%$search%' 
                OR kategori LIKE '%$search%')
              AND stock > 0
            ORDER BY created_at ASC";
} else {
    $sql = "SELECT * FROM books WHERE stock > 0 ORDER BY created_at ASC";
}

$books = mysqli_query($conn, $sql);

$flash = '';
if (isset($_GET['status'])) {
    if ($_GET['status'] === 'added') {
        $flash = '<div class="alert alert-success"><i data-feather="check-circle"></i><span>Buku berhasil ditambahkan ke keranjang.</span></div>';
    } elseif ($_GET['status'] === 'nostock') {
        $flash = '<div class="alert alert-error"><i data-feather="alert-circle"></i><span>Stok buku tidak mencukupi.</span></div>';
    }
}
?>

    <div class="page-title">
        <div>
            <h2>Jelajahi Koleksi Buku</h2>
            <p>Pilih buku favoritmu lalu checkout dengan mudah.</p>
        </div>
        <form id="searchForm" method="get" style="display:flex;align-items:center;gap:8px;">
            <input id="searchInput" type="text" name="q" placeholder="Cari judul / penulis / kategori" value="<?php echo htmlspecialchars($search); ?>" style="padding:8px 10px;border-radius:8px;border:1px solid #e5e7eb;font-size:13px;min-width:220px;">
            <button type="submit" class="btn btn-outline"><i data-feather="search"></i><span>Cari</span></button>
        </form>
    </div>

    <?php echo $flash; ?>

    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:18px;">
        <?php if (mysqli_num_rows($books) > 0): ?>
            <?php while ($row = mysqli_fetch_assoc($books)): ?>
                <?php
                $coverPath = trim($row['cover_image'] ?? '');
                // Di admin, cover disimpan sebagai path relatif "images/xxx.jpg" (folder admin/images)
                if ($coverPath !== '' && strpos($coverPath, 'http') !== 0 && strpos($coverPath, '/') !== 0 && strpos($coverPath, 'admin/') !== 0) {
                    $coverPath = '../admin/' . $coverPath;
                }
                ?>
                <div style="background:white;border-radius:16px;padding:16px;border:1px solid #e5e7eb;display:flex;flex-direction:column;gap:10px;box-shadow:0 10px 25px rgba(15,23,42,0.06);">
                    <?php if (!empty($coverPath)): ?>
                        <div style="width:100%;height:280px;border-radius:12px;overflow:hidden;background:#e5e7eb;display:flex;align-items:center;justify-content:center;">
                            <img src="<?php echo htmlspecialchars($coverPath); ?>" alt="<?php echo htmlspecialchars($row['judul']); ?>" style="width:100%;height:100%;object-fit:contain;">
                        </div>
                    <?php endif; ?>
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px;">
                        <div>
                            <h3 style="font-size:16px;font-weight:600;color:#111827;"><?php echo htmlspecialchars($row['judul']); ?></h3>
                            <p style="font-size:12px;color:#6b7280;">oleh <?php echo htmlspecialchars($row['penulis']); ?></p>
                        </div>
                        <span style="font-size:11px;padding:4px 8px;border-radius:999px;background:#eef2ff;color:#4f46e5;"><?php echo htmlspecialchars($row['kategori']); ?></span>
                    </div>
                    <p style="font-size:13px;color:#4b5563;">Penerbit: <?php echo htmlspecialchars($row['penerbit']); ?> • Tahun <?php echo htmlspecialchars($row['tahun_terbit']); ?></p>
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:4px;">
                        <div>
                            <div style="font-size:14px;font-weight:700;color:#16a34a;"><?php echo format_rupiah($row['harga']); ?></div>
                            <div style="font-size:12px;color:#6b7280;">Stok: <?php echo (int)$row['stock']; ?></div>
                        </div>
                        <form action="cart.php" method="post" style="display:flex;align-items:center;gap:6px;">
                            <input type="hidden" name="action" value="add">
                            <input type="hidden" name="book_id" value="<?php echo $row['id']; ?>">
                            <input type="number" name="qty" min="1" max="<?php echo (int)$row['stock']; ?>" value="1" style="width:60px;padding:6px 8px;border-radius:8px;border:1px solid #e5e7eb;font-size:13px;">
                            <button type="submit" class="btn btn-primary"><i data-feather="shopping-bag"></i><span>Tambah</span></button>
                        </form>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p style="font-size:14px;color:#6b7280;">Belum ada buku tersedia.</p>
        <?php endif; ?>
    </div>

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

        // Pencarian realtime (auto-submit dengan delay)
        const searchInput = document.getElementById('searchInput');
        const searchForm = document.getElementById('searchForm');
        let searchTimeout;

        if (searchInput && searchForm) {
            searchInput.addEventListener('input', function () {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(function () {
                    searchForm.submit();
                }, 500);
            });
        }
    </script>
</body>
</html>
