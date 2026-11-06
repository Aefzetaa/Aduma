# Catatan Integrasi Frontend Aduma

> **Instruksi untuk AI atau pengembang frontend:** Sebelum membuat atau mengubah fitur pengaduan di frontend, baca dokumen ini dan ikuti alur pemeriksaan status di bawah. Ini adalah perilaku yang diminta untuk integrasi dengan backend Aduma.

## Status pengaduan dan pemeriksaan berkala

Backend tidak menjalankan penjadwal terpisah untuk mengirim aduan. Frontend mahasiswa harus meminta status aduan berkala setelah aduan berhasil dibuat.

1. Setelah `POST /api/v1/pengaduan` berhasil, simpan `id_pengaduan` dari respons.
2. Selama aduan belum berstatus `terkirim` atau `dibatalkan`, lakukan `GET /api/v1/pengaduan/{id_pengaduan}` secara berkala. Jeda 5 detik disarankan.
3. Pada setiap permintaan, sertakan header `Authorization` dengan skema `Bearer` dan token hasil login mahasiswa.
4. Selama lima menit pertama sejak aduan dibuat, backend tidak menyertakan `status_pengaduan` pada respons. Anggap status yang tidak ada sebagai masih menunggu, dan lanjutkan pemeriksaan.
5. Setelah lima menit, permintaan berikutnya akan membuat backend memperbarui aduan menjadi `terkirim`. Ketika respons berisi `status_pengaduan: "terkirim"`, hentikan pemeriksaan berkala untuk aduan tersebut.
6. Jika respons berisi `status_pengaduan: "dibatalkan"`, hentikan pemeriksaan berkala untuk aduan tersebut.
7. Jika mahasiswa menutup frontend, pemeriksaan berkala berhenti. Saat mahasiswa membuka kembali halaman atau aplikasi, segera minta status lagi. Batas lima menit tetap dihitung dari waktu aduan dibuat; jika waktunya sudah lewat, permintaan tersebut akan mendapatkan status `terkirim`.

Permintaan pertama setelah batas lima menit menjadi pemicu perubahan status. Maka status dapat terlihat sedikit lewat dari lima menit, sesuai jeda pemeriksaan berkala.

## Ketentuan implementasi frontend

- Hanya jalankan satu permintaan pemeriksaan yang belum selesai untuk setiap aduan; jangan menumpuk permintaan.
- Hentikan timer ketika status sudah `terkirim` atau `dibatalkan`, ketika pengguna keluar (logout), atau ketika halaman pengaduan ditutup.
- Jika terjadi masalah jaringan sementara, lanjutkan pemeriksaan dengan jeda yang wajar; jangan menampilkan status terkirim sebelum backend mengirim status tersebut.
- Jangan menampilkan waktu `created_at` atau `updated_at` sebagai jam pengiriman pada tampilan pengguna atau admin. Backend menyertakan kedua nilai tersebut untuk keperluan data, tetapi tampilan tidak perlu memperlihatkannya.
- Jangan meminta identitas mahasiswa untuk ditampilkan pada aduan. API aduan memang tidak menyediakan identitas pelapor; anonimitas harus dipertahankan.

## Endpoint yang terkait

| Kegunaan | Method dan endpoint | Akses |
|---|---|---|
| Membuat aduan | `POST /api/v1/pengaduan` | Mahasiswa yang sudah login |
| Memeriksa detail dan status aduan | `GET /api/v1/pengaduan/{id_pengaduan}` | Mahasiswa pemilik aduan yang sudah login |
| Melihat daftar aduan mahasiswa | `GET /api/v1/pengaduan` | Mahasiswa yang sudah login |
| Melihat aduan yang sudah terkirim untuk instansi | `GET /api/v1/instansi/pengaduan` | Admin instansi yang sudah login |
| Memantau aduan yang sudah terkirim | `GET /api/v1/admin/pengaduan` | Admin pusat yang sudah login |

Semua endpoint di atas memakai prefix versi `/api/v1`. Detail autentikasi dan payload dapat dilihat pada route dan controller backend.
