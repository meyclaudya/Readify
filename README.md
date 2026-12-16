# Readify – Toko Buku Online

Aplikasi web toko buku digital berbasis PHP & MySQL dengan integrasi pembayaran Midtrans.

---

## Deskripsi Singkat

Readify adalah sistem toko buku yang terbagi menjadi dua bagian:
- **Area Admin** – Manajemen data buku, transaksi, dan admin
- **Area User** – Jelajahi buku, keranjang belanja, dan checkout dengan Midtrans

---

## Screenshot Tampilan

### Dashboard Admin

![alt text](dashboard-1.png)

### Beranda User

![alt text](beranda.png)

---

## Struktur Folder

```
Readify/
├── admin/                    # Panel admin
│   ├── koneksi.php          # Koneksi database & session
│   ├── login.php            # Login admin
│   ├── logout.php           # Logout admin
│   ├── register.php         # Daftar akun admin baru
│   ├── index.php            # Dashboard (daftar buku)
│   ├── tambah.php           # Form tambah buku
│   ├── edit.php             # Form edit buku
│   ├── hapus.php            # Hapus buku
│   ├── transactions.php     # Daftar transaksi
│   ├── edit_transaction.php # Edit transaksi
│   ├── daftar_admin.php     # Daftar admin
│   ├── edit_admin.php       # Edit admin
│   ├── hapus_admin.php      # Hapus admin
│   └── images/              # Cover buku
│
├── user/                     # Area pelanggan
│   ├── layout.php           # Layout & koneksi (include koneksi admin)
│   ├── index.php            # Halaman utama (katalog buku)
│   ├── cart.php             # Keranjang belanja
│   ├── checkout.php         # Form checkout & Midtrans Snap
│   ├── checkout_success.php # Halaman setelah pembayaran
│   └── midtrans_config.php  # Konfigurasi Midtrans
│
└── TENTANG_READIFY.md
```

---

## Alur & Fungsi Per Halaman

### 1. Area Admin (`/admin/`)

| File | Fungsi |
|------|--------|
| **login.php** | Form login admin. Setelah berhasil menyimpan `admin_id` dan `admin_nama` di session. |
| **register.php** | Form pendaftaran akun admin baru. Password di-hash sebelum disimpan. |
| **index.php** | Dashboard: daftar semua buku, pencarian (judul/penulis/penerbit/ISBN/kategori), tombol Edit & Hapus per buku. Menampilkan statistik di sidebar (total buku, stok, low stock, kategori). |
| **tambah.php** | Form tambah buku baru: judul, penulis, penerbit, tahun, ISBN, kategori, halaman, deskripsi, harga, stock, cover. Cek duplikasi ISBN. |
| **edit.php** | Form edit buku berdasarkan ID. Update data ke database. |
| **hapus.php** | Hapus buku berdasarkan ID, redirect ke index dengan pesan sukses. |
| **transactions.php** | Daftar transaksi. Filter status (all, pending, paid). Tombol Edit & Hapus per transaksi. |
| **edit_transaction.php** | Edit data transaksi: nama pembeli, email, telepon, alamat, status (pending/paid). |
| **daftar_admin.php** | Daftar semua admin terdaftar. Tombol Edit & Hapus. |
| **edit_admin.php** | Edit data admin (nama, username, password). |
| **hapus_admin.php** | Hapus admin berdasarkan ID. |

### 2. Area User (`/user/`)

| File | Fungsi |
|------|--------|
| **index.php** | Katalog buku yang stok > 0. Pencarian. Tombol "Tambah" untuk menambah ke keranjang dengan jumlah. |
| **cart.php** | Keranjang belanja (session). Aksi: add, update qty, clear. Redirect ke checkout saat "Lanjut Checkout". |
| **checkout.php** | Form data pembeli (nama, email, telepon, alamat). Simpan transaksi ke DB (status: pending), simpan item ke `transaction_items`, buat Snap token Midtrans, tampilkan Snap modal untuk pembayaran. Setelah bayar, redirect ke `checkout_success.php`. |
| **checkout_success.php** | Diterima dari Midtrans dengan `?id=...&status=success`. Jika status success: kurangi stok buku, update transaksi menjadi `paid`. Tampilkan ringkasan pembayaran. |
| **midtrans_config.php** | Server key, client key, API URL Midtrans (sandbox/production). |

---

## Alur Pembelian (User)

```
1. User buka user/index.php → lihat katalog buku
2. Klik "Tambah" → masuk ke keranjang (session)
3. Buka cart.php → review item, ubah qty jika perlu
4. Klik "Lanjut Checkout" → checkout.php
5. Isi nama, email, telepon, alamat → submit
6. Transaksi tersimpan (status: pending), Midtrans Snap muncul
7. User bayar di Snap dan pilih metode pembayaran (akses link https://simulator.sandbox.midtrans.com/ untuk melakukan simulasi pembayaran)
8. Redirect ke checkout_success.php?id=X&status=success
9. Sistem kurangi stok, update status transaksi → paid
10. Tampil pesan sukses pembayaran
```

---

## Alur Admin

```
1. Login di admin/login.php
2. Dashboard (index.php): kelola buku (tambah/edit/hapus), cari buku
3. Transaksi (transactions.php): lihat transaksi, filter pending/paid, edit/hapus transaksi
4. Daftar Admin: kelola akun admin
5. Logout
```

---

## Database

- **Host:** localhost  
- **Database:** `ebook_app`  
- **Charset:** utf8mb4  

### Tabel Utama

| Tabel | Deskripsi |
|-------|-----------|
| **books** | Data buku: judul, penulis, penerbit, tahun_terbit, isbn, kategori, halaman, deskripsi, harga, stock, cover_image, created_at |
| **admin_users** | Akun admin: nama, username, password (hash) |
| **transactions** | Transaksi: nama_pembeli, email, telepon, alamat, total_harga, total_item, status (pending/paid), created_at |
| **transaction_items** | Detail item per transaksi: transaction_id, book_id, judul_buku, harga, jumlah, subtotal |

---

## Cara Menjalankan

1. **Persyaratan:** XAMPP (Apache + MySQL + PHP)
2. **Import database:** Buat database `ebook_app` dan tabel sesuai struktur di atas
3. **Koneksi:** Edit `admin/koneksi.php` jika perlu (host, user, password, database)
4. **Midtrans:** Edit `user/midtrans_config.php` dengan Server Key & Client Key dari dashboard Midtrans (sandbox/production)
5. **Akses:**
   - Admin: `http://localhost/Readify/admin/login.php`
   - User: `http://localhost/Readify/user/index.php`

---

## Catatan

- Midtrans sandbox: gunakan kartu test untuk simulasi pembayaran
- Cover buku disimpan di `admin/images/` dengan path relatif (misal: `images/laskar_pelangi.jpg`)
- Keranjang menggunakan `$_SESSION['cart']`
- Admin harus login dulu untuk mengakses halaman admin
