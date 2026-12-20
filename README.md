# Stok Gudang ATK

Aplikasi stok gudang untuk toko alat tulis Pak Hendra (Kasus C). Saldo stok selalu bisa dipercaya dan bisa ditelusuri: setiap angka punya riwayat transaksi lengkap dengan nama petugas yang mencatat.

## 1. Cara Menjalankan

- Tech stack dan versi:
  - PHP 8.2 atau lebih baru (dikembangkan dengan 8.3), Laravel 12
  - Database SQLite (bawaan, tanpa instalasi server). MySQL/PostgreSQL juga didukung lewat `.env`
  - Tampilan: Blade + CSS biasa. **Tidak perlu Node.js / npm**, tidak ada proses build
- Prasyarat yang harus terinstall:
  - PHP 8.2+ dengan ekstensi: `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `xml`, `ctype`, `fileinfo`, `tokenizer`, `curl`
  - [Composer](https://getcomposer.org) 2.x
- Cara mengisi konfigurasi (.env):
  ```bash
  cp .env.example .env          # Windows (CMD): copy .env.example .env
  php artisan key:generate
  ```
  Tidak ada yang perlu diubah lagi. Bawaan `.env.example` sudah memakai SQLite, bahasa Indonesia, dan zona waktu Asia/Jakarta.
  (Opsional, untuk MySQL: ubah `DB_CONNECTION=mysql` dan isi `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`.)
- Cara menyiapkan database:
  ```bash
  composer install
  touch database/database.sqlite      # Windows (CMD): type nul > database\database.sqlite
  php artisan migrate --seed
  ```
  `--seed` mengisi akun uji coba, 12 barang contoh, dan transaksi 2 bulan terakhir supaya rekap bulanan langsung berisi.
- Cara menjalankan aplikasi:
  ```bash
  php artisan serve
  ```
  Buka http://localhost:8000 lalu masuk dengan akun di bagian 2.

Perintah tambahan:

```bash
php artisan test        # menjalankan automated test
php artisan stok:cek    # memeriksa saldo tersimpan = jumlah transaksi, dan tidak ada saldo minus
```

## 2. Akun Uji Coba

| Role | Email | Password | Yang bisa dilakukan |
| --- | --- | --- | --- |
| Pemilik | hendra@tokoatk.test | password | Semua fitur petugas, ditambah menambah dan mengubah data barang |
| Petugas | budi@tokoatk.test | password | Lihat stok, catat barang masuk/keluar, koreksi, stock opname, riwayat, rekap bulanan |
| Petugas | sari@tokoatk.test | password | Sama seperti petugas di atas |
| Petugas | agus@tokoatk.test | password | Sama seperti petugas di atas |

## 3. Keputusan dan Asumsi

Kenapa memilih kasus ini: Kasus C paling dekat dengan sistem pencatatan sungguhan. Masalah utamanya (angka selisih, tidak tahu siapa yang mengubah) hanya bisa diselesaikan dengan desain buku besar (ledger) yang benar, bukan sekadar form. Itu juga memaksa saya menangani transaksi dobel dan dua petugas bersamaan dengan serius.

| Hal yang kurang jelas | Keputusan saya | Alasannya |
| --- | --- | --- |
| Bagaimana saldo disimpan? | Semua pergerakan disimpan sebagai baris di tabel `stock_transactions` (nilai `delta`: plus masuk, minus keluar). Kolom `items.balance` hanya salinan saldo berjalan yang diperbarui di dalam transaksi database dengan lock baris. | Sumber kebenaran satu: buku besar. Salinan saldo membuat daftar stok cepat. `php artisan stok:cek` membuktikan keduanya selalu cocok. |
| "Tidak bisa diedit atau dihapus" | Dijaga di dua lapis: model Eloquent melempar error saat update/delete, dan trigger database (SQLite, dan MySQL bila hak aksesnya cukup) menolak UPDATE/DELETE. Salah input dikoreksi lewat transaksi baru berjenis "Koreksi". | Data tetap tidak bisa diubah walau lewat SQL langsung atau kode lain. |
| Cara koreksi | Petugas membuka riwayat barang, klik "Koreksi", lalu mengisi *jumlah yang benar* (0 = batalkan) dan alasan. Sistem membuat transaksi koreksi sebesar selisihnya yang menunjuk ke transaksi asli. | Petugas non-teknis tidak perlu menghitung selisih sendiri. Alasan wajib diisi untuk audit. |
| Tanggal koreksi | Default hari ini (boleh diubah). | Rekap bulan yang sudah dicetak tidak ikut berubah; koreksi terlihat jelas di bulan ia dibuat. |
| Kolom rekap bulanan | Saldo Awal, Masuk, Keluar, **Koreksi/Opname**, Saldo Akhir. Saldo Akhir = Awal + Masuk − Keluar + Koreksi/Opname. | Koreksi dan opname bukan barang masuk/keluar sungguhan, jadi dipisah agar total masuk/keluar tidak menyesatkan. |
| Saldo awal bulan | Dihitung dari jumlah semua transaksi sebelum tanggal 1 bulan itu, bukan disimpan terpisah. | Otomatis selalu sama dengan saldo akhir bulan sebelumnya. |
| Transaksi tanggal mundur | Diperbolehkan (tidak boleh melewati hari ini). Sebelum disimpan, sistem menelusuri urutan waktu dan menolak bila saldo di titik waktu mana pun, termasuk masa lalu, menjadi minus. Pesannya menyebut tanggal yang bermasalah. | Sesuai masalah lanjutan no. 1. Jika transaksi mundur masuk ke bulan yang sudah direkap, angka bulan itu ikut menyesuaikan (dijelaskan di halaman rekap). |
| Stock opname | Petugas mengisi hasil hitung fisik hanya untuk barang yang dihitung (kosong = dilewati). Sistem membuat transaksi jenis "Opname" sebesar selisih terhadap saldo saat disimpan, bertanggal hari ini. | Sesuai masalah lanjutan no. 2. Dibuat hari ini agar saldo akhirnya persis sama dengan hitungan fisik. |
| Mencegah transaksi dobel | Setiap formulir membawa kunci unik (UUID). Kunci disimpan di kolom `idempotency_key` yang unik di database dan dicek di dalam lock. Kirim ulang dengan kunci sama dianggap "sudah tersimpan", bukan error. Tombol juga dinonaktifkan sesaat setelah diklik. | Aman terhadap klik berulang, tombol Back + kirim ulang, dan sinyal putus-sambung (permintaan yang sama diulang). |
| Dua petugas mengeluarkan stok terakhir bersamaan | Di dalam satu transaksi database, baris barang dikunci (`lockForUpdate`), saldo dicek ulang, baru disimpan. Di SQLite, transaksi memakai mode IMMEDIATE sehingga penulisan bergantian. | Hanya satu yang berhasil; yang lain mendapat pesan "stok tidak cukup". |
| Siapa boleh apa | Dua peran: Pemilik dan Petugas. Hanya Pemilik yang menambah/mengubah data barang. Semua orang yang login bisa mencatat transaksi dan melihat riwayat. | Data barang adalah data induk; perubahannya sebaiknya satu pintu. Pencatatan harian harus mudah untuk petugas. |
| Stok awal / pindahan dari Excel | Saat menambah barang, Pemilik bisa mengisi stok awal dan tanggalnya; tercatat sebagai barang masuk "Saldo awal". | Aplikasi langsung bisa dipakai tanpa langkah migrasi khusus. |
| Definisi "di bawah stok minimum" | Saldo **kurang dari** stok minimum. Saldo 0 ditandai "Habis" (merah). | Mengikuti kalimat soal ("di bawah"). Barang habis perlu tanda yang lebih keras. |
| Satuan jumlah | Bilangan bulat (pcs, box, rim, dst). Tidak ada desimal. | Barang ATK dihitung per satuan utuh. |
| Hapus atau nonaktifkan barang | Tidak disediakan. | Barang yang pernah punya riwayat tidak boleh hilang dari buku besar. Kode barang dikunci setelah ada transaksi. |
| Tanggal masa depan | Ditolak. | Mencegah salah ketik tahun/bulan yang merusak rekap. |

## 4. Yang Belum Selesai

Bagian yang belum selesai atau masih bermasalah (kalau ada):

- Saya belum bisa menjalankan uji paralel sungguhan (dua proses bersamaan) pada MySQL. Perlindungan race condition sudah dibuat (lock baris + transaksi + kunci unik), dan diuji lewat skenario berurutan di automated test, tetapi bukan dengan beban paralel nyata.
- Trigger pelindung tabel di MySQL bisa gagal dibuat bila user database tidak punya hak yang cukup (dilaporkan ke log, tidak menggagalkan migrasi). Pada kondisi itu perlindungan tetap ada di level aplikasi (model), tetapi tidak di level SQL langsung. Di SQLite (bawaan) trigger selalu aktif.
- Belum ada fitur pengelolaan akun petugas lewat tampilan (akun dibuat lewat seeder), reset kata sandi, dan penonaktifan barang.
- Tampilan rekap belum bisa dicetak khusus; tersedia unduhan CSV untuk dibuka di Excel.
