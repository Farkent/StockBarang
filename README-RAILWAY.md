# Stock Barang — Deploy ke Railway

Projek PHP + MySQL ini sudah disiapkan untuk Railway (Dockerfile, koneksi DB via environment variable, tabel dibuat otomatis).

## Isi tambahan dari paket ini
| File | Fungsi |
|---|---|
| `Dockerfile` | Image PHP 8.2 + Apache + mysqli, listen di `$PORT` |
| `railway.json` | Memberi tahu Railway untuk build pakai Dockerfile |
| `db.php` | Koneksi DB dari env Railway, buat tabel otomatis, buat admin awal |
| `database.sql` | Skema tabel (`login`, `stock`, `masuk`, `keluar`) |
| `docker/` | Entrypoint, setting PHP & Apache |
| `function.php` | Hanya 1 baris berubah: koneksi sekarang memanggil `db.php` |

## Langkah deploy

### 1. Upload ke GitHub
Extract zip ini, lalu:
> Di Windows, pastikan Git for Windows sudah terpasang. Jika perintah `git` tidak dikenali di PowerShell, instal Git dari [git-scm.com](https://git-scm.com/download/win) (atau jalankan `winget install --id Git.Git -e`), lalu tutup dan buka kembali PowerShell/VS Code sebelum menjalankan perintah berikut.

```bash
git init
git add .
git commit -m "stock barang"
git branch -M main
git remote add origin https://github.com/USERNAME/stockbarang.git
git push -u origin main
```
(Atau pakai Railway CLI: `railway login` → `railway init` → `railway up`.)

### 2. Buat project di Railway
1. railway.com → **New Project** → **Deploy from GitHub repo** → pilih repo tadi.
2. Di canvas project klik **+ New** → **Database** → **Add MySQL**.
   Catat nama service database-nya (default: `MySQL`).

### 3. Isi Variables di service aplikasi (bukan di MySQL)
Buka service aplikasi → tab **Variables** → tambahkan:

| Variable | Value |
|---|---|
| `MYSQLHOST` | `${{MySQL.MYSQLHOST}}` |
| `MYSQLPORT` | `${{MySQL.MYSQLPORT}}` |
| `MYSQLUSER` | `${{MySQL.MYSQLUSER}}` |
| `MYSQLPASSWORD` | `${{MySQL.MYSQLPASSWORD}}` |
| `MYSQLDATABASE` | `${{MySQL.MYSQLDATABASE}}` |
| `PORT` | `8080` |
| `ADMIN_EMAIL` | email login admin pertama (bebas) |
| `ADMIN_PASSWORD` | password admin pertama (pilih yang kuat) |

> Kalau nama service database lu bukan `MySQL`, ganti bagian sebelum titik sesuai namanya.
> `ADMIN_EMAIL` / `ADMIN_PASSWORD` hanya dipakai saat tabel `login` masih kosong.

### 4. Pasang Volume untuk gambar (penting)
Filesystem container Railway sifatnya sementara: gambar yang diupload **hilang tiap redeploy**.
Service aplikasi → **Volumes / + Add Volume** → **Mount path**: `/var/www/html/images`

### 5. Buka domain
Service aplikasi → **Settings → Networking → Generate Domain** (target port `8080`).
Buka URL-nya, lalu login dengan `ADMIN_EMAIL` dan `ADMIN_PASSWORD`.
Tabel database terbentuk otomatis saat halaman pertama dibuka.

## (Opsional) Import data dari database lokal
1. Export dulu dari phpMyAdmin lokal (file `.sql`, tanpa `CREATE DATABASE`).
2. Di service MySQL → **Settings → Networking** → aktifkan **TCP Proxy / Public Access**.
3. Import:
```bash
mysql -h <PUBLIC_HOST> -P <PUBLIC_PORT> -u root -p railway < backup.sql
```
Gambar barang lama tidak ikut terbawa (ada di folder `images/` lokal), jadi upload ulang lewat aplikasi.

## Troubleshooting
- **"Koneksi database gagal"** → cek ke-5 variable `MYSQL*` sudah ada dan nama service di `${{...}}` benar.
- **Bisa login tapi gambar hilang setelah redeploy** → Volume belum dipasang / mount path salah.
- **Tidak bisa login** → pastikan `ADMIN_EMAIL` & `ADMIN_PASSWORD` terisi, lalu redeploy. Admin dibuat hanya kalau tabel `login` kosong.
- **502 / Application failed to respond** → pastikan variable `PORT=8080` ada dan domain mengarah ke port 8080.

## Catatan keamanan
Kode asli belum diubah logikanya. Sebelum dipakai untuk data sungguhan, sebaiknya:
- ganti penyimpanan password ke `password_hash()` / `password_verify()`,
- ganti query ke prepared statements (saat ini rentan SQL injection).
