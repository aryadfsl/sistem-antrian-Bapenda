# Panduan Branch dan Kontribusi

Panduan ini menjaga repository Sistem Antrian BAPENDA tetap rapi, mudah dicari, dan mudah dilacak riwayat perubahannya.

## Branch jangka panjang

| Branch | Aturan |
| --- | --- |
| `main` | Hanya berisi versi stabil/siap digunakan. Perubahan masuk melalui *pull request* dari `develop` atau `hotfix/*`. |
| `develop` | Branch integrasi. Semua fitur dan perbaikan biasa digabungkan ke sini terlebih dahulu. |

Jangan mengembangkan fitur langsung di `main` atau `develop`.

## Branch jangka pendek

Buat branch baru dari `develop` untuk setiap pekerjaan. Gunakan huruf kecil, tanda hubung (`-`) sebagai pemisah kata, dan nama yang menjelaskan isi perubahan.

| Jenis | Pola | Contoh |
| --- | --- | --- |
| Fitur baru | `feature/<area>-<deskripsi>` | `feature/antrian-qr-whatsapp` |
| Perbaikan bug | `fix/<area>-<deskripsi>` | `fix/loket-panggil-ulang` |
| Dokumentasi | `docs/<deskripsi>` | `docs/panduan-instalasi` |
| Perapihan kode | `refactor/<area>-<deskripsi>` | `refactor/admin-controller` |
| Pengujian | `test/<area>-<deskripsi>` | `test/queue-service` |
| Pemeliharaan | `chore/<deskripsi>` | `chore/update-dependencies` |
| Perbaikan mendesak | `hotfix/<deskripsi>` | `hotfix/login-admin` |
| Persiapan rilis | `release/v<versi>` | `release/v1.0.0` |

Area yang disarankan agar branch mudah dicari:

```text
antrian   loket   admin   tv-display   whatsapp
laporan   auth    database   ui
```

Hindari nama branch yang tidak menjelaskan isi, misalnya `update`, `baru`, `fix1`, `test-branch`, atau nama orang saja.

Branch jangka pendek dihapus setelah *pull request*-nya digabungkan. Jangan membuat branch fitur kosong untuk pekerjaan yang belum dimulai karena branch tersebut cepat tertinggal dari `develop`.

## Alur kerja

```bash
git switch develop
git pull origin develop
git switch -c feature/antrian-qr-whatsapp

# kerjakan perubahan, lalu periksa file yang berubah
git status
git add <file-yang-diubah>
git commit -m "feat(antrian): tambahkan pendaftaran melalui QR code"
git push -u origin feature/antrian-qr-whatsapp
```

Setelah itu buat *pull request*:

```text
feature/antrian-qr-whatsapp  ->  develop
```

Apabila `develop` sudah stabil dan siap dirilis, buat *pull request*:

```text
develop  ->  main
```

Untuk perbaikan mendesak pada versi stabil, buat `hotfix/<deskripsi>` dari `main`, gabungkan ke `main`, lalu gabungkan perubahan yang sama kembali ke `develop` agar perbaikan tidak hilang pada rilis berikutnya.

## Konvensi commit

Gunakan format Conventional Commits:

```text
<jenis>(<area>): <deskripsi singkat>
```

Contoh:

```text
feat(antrian): tambahkan notifikasi WhatsApp saat hampir dipanggil
fix(loket): perbaiki tombol panggil ulang
docs: tambahkan panduan struktur branch
refactor(admin): pisahkan controller pengaturan TV display
test(antrian): tambahkan pengujian reset antrian
chore: perbarui konfigurasi repository
```

Satu commit sebaiknya berisi satu perubahan yang saling berkaitan. Hindari pesan commit seperti `update`, `fix`, `final`, atau `revisi lagi` tanpa penjelasan.

## Checklist pull request

Sebelum meminta penggabungan, pastikan:

- Branch berasal dari `develop`, kecuali `hotfix/*` yang berasal dari `main`.
- Judul *pull request* menjelaskan perubahan, bukan hanya nama branch.
- Deskripsi *pull request* berisi ringkasan, alasan perubahan, dan cara mengujinya.
- Pengujian relevan sudah dijalankan dengan `php artisan test`.
- Tidak ada file `.env`, token, kata sandi, `vendor/`, atau `node_modules/` yang ikut ter-commit.
- Perubahan tampilan disertai tangkapan layar bila memungkinkan.
- Branch jangka pendek dihapus setelah digabungkan.
