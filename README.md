# Sistem Antrian BAPENDA

Aplikasi web antrian pelayanan BAPENDA Kota Bandung berbasis Laravel. Pengunjung mengambil nomor antrian melalui formulir/QR code dan menerima informasi antrian melalui WhatsApp, petugas loket memanggil antrian dari dashboard loket, sedangkan admin mengelola loket, QR code, tampilan TV, pengaturan reset, serta riwayat dan laporan antrian.

## Fitur utama

- Pendaftaran antrian pengunjung dan halaman nomor antrian berhasil.
- Notifikasi WhatsApp melalui Fonnte, termasuk pemberitahuan saat antrian hampir dipanggil.
- Dashboard petugas loket: panggil berikutnya, mulai pelayanan, panggil ulang, lewati (*skip*), dan selesaikan antrian.
- Dashboard admin untuk pengelolaan loket umum dan loket BPHTB.
- Pengaturan QR code pendaftaran, reset antrian, dan pengaturan antrean.
- Tampilan TV (*TV display*) berisi informasi antrian, video, dan *running text*.
- Riwayat antrian serta unduhan laporan dalam format PDF dan Excel.
- Hak akses berbasis peran (*role*) untuk admin dan petugas loket.

## Teknologi

- PHP 8.3
- Laravel 13
- MySQL
- Vite
- Dompdf untuk laporan PDF
- Endroid QR Code untuk QR code

## Struktur branch

Repository ini hanya memiliki dua branch jangka panjang agar mudah dicari dan tidak membingungkan:

| Branch | Fungsi |
| --- | --- |
| `main` | Versi stabil/siap digunakan. Tidak untuk pengembangan langsung. |
| `develop` | Branch integrasi pengembangan sebelum dirilis ke `main`. |

Pekerjaan baru dibuat pada branch jangka pendek dari `develop`, lalu digabungkan kembali melalui *pull request*:

```text
feature/<area>-<deskripsi>   fitur baru
fix/<area>-<deskripsi>       perbaikan bug
docs/<deskripsi>             dokumentasi
refactor/<area>-<deskripsi>  perapihan kode tanpa mengubah perilaku
test/<area>-<deskripsi>      penambahan/perbaikan pengujian
chore/<deskripsi>            pemeliharaan repository atau konfigurasi
hotfix/<deskripsi>           perbaikan mendesak dari main
release/v<versi>             persiapan rilis, bila diperlukan
```

Contoh:

```text
feature/antrian-qr-whatsapp
feature/admin-tv-display
fix/loket-panggil-ulang
docs/panduan-branch
```

Aturan lengkap penamaan branch, commit, dan *pull request* ada di [CONTRIBUTING.md](CONTRIBUTING.md).

## Peta folder

Gunakan peta ini untuk menemukan file berdasarkan kebutuhan:

| Mau mencari | Buka folder/file |
| --- | --- |
| Route halaman dan endpoint | `routes/web.php` |
| Controller pengunjung, login, dan petugas | `app/Http/Controllers/` |
| Controller khusus admin | `app/Http/Controllers/Admin/` |
| Logika antrian, WhatsApp, dan TV display | `app/Services/` |
| Job pengiriman WhatsApp | `app/Jobs/` |
| Model database | `app/Models/` |
| Struktur tabel database | `database/migrations/` |
| Data awal loket, pengguna, dan pengaturan | `database/seeders/DatabaseSeeder.php` |
| Tampilan halaman | `resources/views/` |
| CSS dan JavaScript | `resources/css/` dan `resources/js/` |
| Logo dan aset publik | `public/` |
| Pengujian fitur | `tests/Feature/` |

Struktur folder aplikasi mengikuti konvensi standar Laravel, sehingga file tidak perlu dipindahkan hanya demi tampilan repository.

## Menjalankan secara lokal

Pastikan PHP, Composer, Node.js, dan MySQL sudah terpasang, lalu jalankan:

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Sesuaikan koneksi database dan token Fonnte pada file `.env`, kemudian:

```bash
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

Notifikasi WhatsApp diproses melalui antrean (*queue*), jadi jalankan worker berikut pada terminal terpisah:

```bash
php artisan queue:work
```

Untuk pengembangan tampilan, gunakan `npm run dev` sebagai pengganti `npm run build`.

Seeder membuat data awal loket dan akun admin/petugas untuk pengembangan lokal. Segera ganti kata sandi bawaan seeder dan jangan menggunakannya pada lingkungan produksi.

## Pengujian

```bash
php artisan test
```

## Keamanan konfigurasi

- Jangan commit file `.env`.
- Isi `FONNTE_TOKEN` dan kredensial database hanya pada `.env` lokal/server.
- File `.env.example` hanya berisi contoh nama variabel dan nilai aman untuk dibagikan.
