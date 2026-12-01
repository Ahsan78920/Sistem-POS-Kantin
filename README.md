# Sistem POS Kantin Digital

Aplikasi kasir (Point of Sale) kantin berbasis PHP native + MySQL/MariaDB, dijalankan di XAMPP.
Mengikuti SRS, flowchart, dan ERD proyek (Owner & Kasir, keranjang belanja, stok otomatis, stok rendah, struk, laporan, stock opname).

## Instalasi (XAMPP)
1. Jalankan **Apache** dan **MySQL** di XAMPP Control Panel.
2. Salin folder `pos_kantin` ke `C:\xampp\htdocs\`.
3. Buka `http://localhost/phpmyadmin` > tab **Import** > pilih `database/pos_kantin.sql` > **Go**. (Database `pos_kantin` dibuat otomatis.)
4. Jika MySQL memakai password, ubah `config/database.php`.
5. Buka `http://localhost/pos_kantin/`.

## Akun demo
| Role  | Username | Password   |
|-------|----------|------------|
| Owner | owner    | owner123   |
| Kasir | kasir    | kasir123   |

Ganti password: klik nama pengguna di pojok kanan atas > **Ganti Password**. Owner juga dapat membuat/mengubah akun di menu **Akun Pengguna**.

## Fitur
- Login/logout, session, redirect sesuai role, halaman Owner terlindungi dari Kasir (403).
- **Owner**: dashboard (omzet, transaksi, produk, stok rendah, terlaris, grafik dari database, filter periode), CRUD barang (cari, filter kategori/stok rendah, konfirmasi hapus), stock opname, laporan + filter tanggal + CSV + cetak/PDF, akun pengguna, pengaturan nama kantin & diskon.
- **Kasir**: POS dengan pencarian/kategori, keranjang interaktif, cegah qty melebihi stok, diskon (Rp/%), Cash/Cashless, kembalian otomatis, simpan transaksi, struk (thermal/PDF), riwayat transaksi sendiri.
- Server menghitung ulang harga, stok, diskon, dan kembalian; penyimpanan memakai database transaction; token mencegah transaksi ganda.
- Keamanan: `password_hash/verify`, prepared statements, CSRF, escape output, session ID diregenerasi saat login, logout via POST.

## Aturan penting
- `total_bayar` = subtotal - diskon (jumlah yang harus dibayar); `uang_diterima` = uang dari pelanggan; `kembalian` = uang_diterima - total_bayar.
- Omzet = jumlah `total_bayar`. **Bukan laba** (data modal tidak tersedia).
- Diskon bawaan: kasir boleh memberi diskon (Rp atau %) sampai maksimum 20% dari subtotal; Owner dapat menonaktifkan atau mengubah batas di menu Pengaturan.
- Stok rendah: `stok < stok_minimum`. Status: Aman (hijau), Menipis (kuning, stok di antara 1-2x minimum), Kritis/Habis (merah).
- Barang yang pernah terjual tidak bisa dihapus (menjaga riwayat); atur stok ke 0 bila tidak dijual lagi.
- Grafik memakai Chart.js dari CDN; bila offline otomatis memakai grafik canvas bawaan.

## Penyesuaian terhadap ERD (alasan)
| Perubahan | Alasan |
|---|---|
| `user.password` VARCHAR(255) (ERD: 50) | Hash bcrypt panjangnya 60 karakter |
| `transaction.tanggal_transaksi` DATETIME (ERD: DATE) | Struk dan laporan butuh jam |
| + `transaction.uang_diterima`, `metode_bayar`, `token` | Nominal bayar, Cash/Cashless (SRS), anti transaksi ganda |
| + `product.stok_minimum` | Flowchart "Stok < Limit Minimum?" |
| + `detail_transaction.harga_satuan` | Menyimpan harga saat transaksi |
| `detail_transaction.id_produksi` -> `id_produk` | Typo pada gambar ERD |
| + tabel `stok_opname` | Menu Stock Opname pada flowchart |
| + tabel `pengaturan` | Diskon dan nama kantin dapat dikonfigurasi Owner |

Relasi: `user 1-N transaction`, `transaction 1-N detail_transaction`, `product 1-N detail_transaction`, `user 1-N stok_opname`, `product 1-N stok_opname`. FK memakai RESTRICT agar riwayat tidak rusak.

## Checklist pengujian (jalankan manual di browser)
- [ ] Login owner > dashboard; login kasir > halaman POS.
- [ ] Login password salah > pesan error; field kosong > pesan validasi.
- [ ] Kasir membuka `/owner/dashboard.php` > 403; tanpa login > diarahkan ke login.
- [ ] Owner tambah, edit, hapus barang; hapus barang yang pernah terjual > ditolak.
- [ ] Kasir cari barang, tambah ke keranjang; qty dan subtotal berubah; melebihi stok > ditolak.
- [ ] Bayar kurang > ditolak; bayar cukup > kembalian benar; transaksi tersimpan, stok berkurang.
- [ ] Klik Proses berkali-kali cepat > hanya satu transaksi.
- [ ] Stok turun di bawah minimum > notifikasi; muncul di dashboard Owner.
- [ ] Struk benar; cetak thermal/PDF tidak memuat sidebar; buka ulang struk tidak membuat transaksi baru.
- [ ] Laporan: filter tanggal, CSV, grafik; stock opname menyesuaikan stok.
- [ ] Logout mengakhiri sesi (tombol Back tidak membuka halaman terlindungi).
- [ ] Tampilan desktop dan ponsel (sidebar menjadi menu geser).
