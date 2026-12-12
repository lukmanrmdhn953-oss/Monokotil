# SPESIFIKASI SISTEM MONOKOTIL

## 1. Gambaran Umum

Monokotil adalah website e-commerce untuk penjualan produk specialty coffee secara langsung kepada pelanggan (Direct-to-Consumer/D2C).

Website menyediakan katalog produk, keranjang belanja, checkout, pembayaran online, serta pengelolaan toko melalui halaman admin.

Sistem dikembangkan menggunakan Laravel, MySQL, Blade, dan Tailwind CSS.

## 2. Tujuan Sistem

1. Menyediakan platform penjualan produk Monokotil secara online.
2. Memudahkan pelanggan melihat dan membeli produk kopi.
3. Mengelola pesanan, pembayaran, stok, dan pengiriman secara terintegrasi.
4. Memudahkan admin mengelola produk dan transaksi.

## 3. Teknologi

- Backend: Laravel
- Database: MySQL
- Frontend: Blade
- Styling: Tailwind CSS
- Payment Gateway: Midtrans
- Shipping API: Biteship sebagai kandidat integrasi
- Development environment: Laragon

Gunakan versi package yang kompatibel dengan versi Laravel dalam proyek.

## 4. Jenis Pengguna

### 4.1 Customer

Customer dapat:
- Melihat halaman utama.
- Melihat katalog produk.
- Melihat detail produk.
- Mencari dan memfilter produk.
- Menambahkan produk ke keranjang.
- Mengelola wishlist.
- Membuat akun dan login.
- Melakukan checkout sebagai guest maupun pengguna terdaftar.
- Memilih alamat dan layanan pengiriman.
- Melakukan pembayaran.
- Melihat riwayat dan status pesanan.

### 4.2 Admin

Admin dapat:
- Login ke halaman admin.
- Melihat dashboard ringkasan toko.
- Mengelola produk.
- Mengelola kategori produk.
- Mengelola stok.
- Melihat dan mengelola pesanan.
- Melihat status pembayaran.
- Mengelola informasi pengiriman.
- Mengatur alamat asal pengiriman.
- Mengelola data pelanggan.

Halaman admin harus dilindungi oleh autentikasi dan otorisasi.

## 5. Fitur Customer

### 5.1 Home

Menampilkan:
- Navigasi utama.
- Hero section.
- Produk unggulan.
- Kategori produk.
- Informasi singkat tentang Monokotil.
- Footer.

### 5.2 Catalog

Menampilkan seluruh produk yang tersedia.

Fitur:
- Pencarian produk.
- Filter kategori.
- Informasi harga.
- Foto produk.
- Ketersediaan stok.

### 5.3 Product Detail

Menampilkan:
- Foto produk.
- Nama produk.
- Harga.
- Deskripsi.
- Informasi produk seperti jenis kopi, origin, berat, dan tingkat roasting jika tersedia.
- Jumlah stok.
- Tombol tambah ke keranjang.

### 5.4 Cart

Customer dapat:
- Melihat produk yang ditambahkan.
- Mengubah jumlah produk.
- Menghapus produk.
- Melihat subtotal.

Sistem harus memvalidasi ulang harga dan ketersediaan stok dari database sebelum checkout.

### 5.5 Wishlist

Customer dapat menyimpan dan menghapus produk favorit.

### 5.6 Account

Customer terdaftar dapat:
- Melihat dan mengubah profil.
- Mengelola alamat pengiriman.
- Melihat riwayat pesanan.
- Melihat detail pesanan.

### 5.7 Checkout

Alur checkout:

1. Customer mengisi data penerima.
2. Customer mengisi alamat pengiriman.
3. Sistem menghitung ongkos kirim melalui API pengiriman.
4. Customer memilih layanan pengiriman.
5. Sistem menampilkan ringkasan pesanan.
6. Customer memilih metode pembayaran.
7. Customer membuat pesanan dan melanjutkan pembayaran.

Checkout harus mendukung guest maupun customer yang sudah memiliki akun.

Metode pembayaran yang direncanakan:
- Transfer bank.
- E-wallet.

Tidak menyediakan pembayaran COD.

## 6. Pembayaran

Integrasi pembayaran menggunakan Midtrans.

Ketentuan:
- Gunakan Sandbox selama pengembangan.
- Transaksi dibuat melalui backend.
- Total pembayaran dihitung dan divalidasi oleh server.
- Status pembayaran diperbarui melalui webhook Midtrans.
- Verifikasi signature webhook sebelum memproses notifikasi.
- Gunakan mekanisme idempotency agar notifikasi berulang tidak memproses transaksi berkali-kali.
- Jangan menganggap pembayaran berhasil hanya karena customer kembali ke halaman sukses.

Status pembayaran:
- Pending
- Paid
- Failed
- Expired
- Refunded

Stok hanya dikurangi setelah pembayaran berhasil dikonfirmasi.

## 7. Pengiriman

Integrasi ongkos kirim direncanakan menggunakan Biteship.

Ketentuan:
- Kota asal pengiriman: Medan, Sumatera Utara.
- Alamat asal pengiriman dapat diatur melalui halaman admin.
- Ongkos kirim dihitung melalui backend menggunakan API.
- Customer dapat memilih layanan pengiriman yang tersedia.
- Sistem menyimpan layanan, biaya, dan informasi pengiriman pada pesanan.
- Jangan membuat ongkos kirim atau estimasi pengiriman palsu.
- Selama API belum dikonfigurasi, gunakan data simulasi yang diberi label sebagai data pengembangan.

Pastikan fitur pemesanan kurir dan pelacakan hanya dibuat jika didukung oleh layanan dan akun API yang digunakan.

## 8. Pengelolaan Stok

- Stok dikelola melalui halaman admin.
- Customer tidak dapat membeli melebihi stok tersedia.
- Stok divalidasi kembali ketika checkout.
- Stok dikurangi setelah pembayaran berhasil.
- Proses perubahan stok harus menggunakan database transaction.
- Cegah pengurangan stok ganda akibat webhook yang dikirim berulang.

## 9. Halaman Admin

Admin memiliki halaman:
- Dashboard
- Products
- Categories
- Orders
- Customers
- Shipping Settings

Dashboard dapat menampilkan ringkasan jumlah produk, pesanan, pelanggan, dan penjualan.

Pengelolaan produk mencakup tambah, lihat, edit, dan hapus produk.

Pengelolaan pesanan mencakup melihat detail pesanan dan memperbarui status pemrosesan atau pengiriman sesuai alur yang tersedia.

## 10. Rancangan Data Utama

Gunakan migration dan Eloquent relationship untuk mengelola database.

Entitas utama yang dibutuhkan:

- users
- addresses
- categories
- products
- product_images
- carts
- cart_items
- wishlists
- wishlist_items
- orders
- order_items
- payments
- shipping_settings

Struktur akhir dapat disesuaikan dengan kebutuhan implementasi, tetapi hindari duplikasi data yang tidak diperlukan.

Data penting pada order_items harus menyimpan snapshot nama produk, harga, dan jumlah ketika pesanan dibuat. Perubahan produk di kemudian hari tidak boleh mengubah riwayat pesanan.

## 11. Desain Antarmuka

- Ikuti desain Figma Monokotil yang sudah tersedia.
- Jangan membuat desain baru yang berbeda tanpa alasan teknis.
- Gunakan Blade dan Tailwind CSS.
- Tampilan harus responsive untuk desktop, tablet, dan mobile.
- Pertahankan konsistensi warna, tipografi, jarak, tombol, dan komponen.
- Gunakan gambar produk yang sesuai dengan konsep specialty coffee.
- Hindari tampilan dashboard atau komponen yang tidak diperlukan.

## 12. Keamanan

- Gunakan autentikasi Laravel.
- Pisahkan hak akses customer dan admin.
- Validasi seluruh input dari pengguna.
- Lindungi route admin.
- Gunakan CSRF protection.
- Jangan menyimpan API key atau secret secara langsung di source code.
- Simpan kredensial pada file `.env`.
- Validasi webhook pembayaran.
- Gunakan database transaction untuk proses transaksi dan stok.

## 13. Tahapan Pengembangan

Pengembangan dilakukan secara bertahap:

**Tahap 1 — Fondasi**
- Konfigurasi database.
- Struktur layout.
- Sistem autentikasi.
- Role customer dan admin.

**Tahap 2 — Katalog**
- Kategori.
- Produk.
- Detail produk.
- Pencarian dan filter.

**Tahap 3 — Belanja**
- Keranjang.
- Wishlist.
- Alamat pelanggan.

**Tahap 4 — Checkout**
- Ringkasan pesanan.
- Perhitungan ongkir.
- Pembuatan pesanan.

**Tahap 5 — Integrasi**
- Midtrans Sandbox.
- Webhook pembayaran.
- Integrasi API pengiriman.

**Tahap 6 — Admin**
- Dashboard.
- Pengelolaan produk.
- Pengelolaan pesanan.
- Pengaturan pengiriman.

**Tahap 7 — Pengujian dan Deployment**
- Pengujian alur pembelian.
- Pengujian pembayaran.
- Pengujian stok.
- Pengujian keamanan.
- Persiapan deployment.

## 14. Ketentuan untuk Pengembangan

1. Kerjakan proyek secara bertahap sesuai tahapan pengembangan.
2. Periksa struktur proyek sebelum mengubah atau membuat file.
3. Baca AGENTS.md dan dokumen spesifikasi ini sebelum mengerjakan fitur.
4. Jangan membuat fitur tambahan yang tidak tercantum dalam spesifikasi tanpa persetujuan.
5. Jangan mengganti teknologi utama proyek.
6. Gunakan struktur dan konvensi Laravel.
7. Jangan menggunakan data simulasi seolah-olah merupakan data asli.
8. Pastikan setiap fitur yang selesai dapat dijalankan sebelum melanjutkan ke tahap berikutnya.
9. Setelah menyelesaikan setiap tahap, jelaskan file yang dibuat, perubahan database, cara menjalankan, dan cara menguji fitur.
10. Jangan mengerjakan seluruh sistem sekaligus dalam satu perubahan besar.

**Prinsip utama:** Bangun Monokotil sebagai website e-commerce yang benar-benar dapat digunakan, dengan desain mengikuti Figma dan seluruh proses transaksi berjalan secara aman dan konsisten.