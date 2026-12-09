# Panduan Deploy Museum ZA Balance (GitHub + Vercel + Cloud MySQL)

> **Catatan penting:** Website ini menggunakan **PHP + MySQL**.
> **GitHub Pages** hanya bisa menjalankan HTML/CSS/JS statis sehingga tidak bisa menjalankan PHP maupun MySQL.
> Alur yang tepat adalah menyimpan kode di **GitHub**, lalu menghubungkannya ke **Vercel** (memakai `vercel.json` + `api/index.php`) dan **database MySQL cloud**.
> Pengaturan lokal XAMPP (`http://localhost/museum_ZaBalance/`) tetap berjalan normal seperti biasa.

---

## Langkah 1 — Siapkan Database MySQL Cloud
Vercel tidak menyediakan database MySQL bawaan, jadi buat database MySQL di penyedia cloud (misalnya **Aiven for MySQL**, **TiDB Cloud Serverless**, **Railway**, atau **AlwaysData**):

1. Buat layanan/database MySQL baru dan catat:
   - `DB_HOST` (Host)
   - `DB_PORT` (Port, mis. `3306` atau port khusus seperti Aiven/TiDB)
   - `DB_NAME` (Nama database, mis. `defaultdb`, `test`, atau `db_glam_zabalance`)
   - `DB_USER` (Username)
   - `DB_PASS` (Password)
   - `DB_SSL` (`true` jika penyedia mewajibkan SSL/TLS seperti Aiven & TiDB Cloud)
2. Impor berkas **`database_cloud.sql`** ke database tersebut menggunakan client SQL (DBeaver, MySQL Workbench, phpMyAdmin, atau SQL Editor di dashboard penyedia database).

---

## Langkah 2 — Konfigurasi Git & Push ke GitHub
Sesuai `Panduan Penggunaan Github.pdf`:

1. Atur identitas Git (jika belum pernah):
   ```bash
   git config --global user.name "Nama Lengkap Anda"
   git config --global user.email "email-github-anda@example.com"
   ```
2. Masuk ke folder `C:\xampp\htdocs\museum_ZaBalance`, lalu simpan commit dan unggah ke repositori kosong di GitHub (tanpa centang README):
   ```bash
   git add .
   git commit -m "feat: siapkan konfigurasi GitHub dan Vercel untuk Museum ZA Balance"
   git branch -M main
   git remote add origin https://github.com/USERNAME/NAMA-REPO.git
   git push -u origin main
   ```

---

## Langkah 3 — Deploy ke Vercel
1. Buka [vercel.com](https://vercel.com) dan masuk menggunakan akun **GitHub** Anda.
2. Klik **Add New... → Project**, lalu **Import** repositori GitHub `museum_ZaBalance`.
3. Biarkan **Framework Preset** di **Other** dan klik **Environment Variables**, lalu tambahkan:
   - `DB_HOST`
   - `DB_PORT`
   - `DB_NAME`
   - `DB_USER`
   - `DB_PASS`
   - `DB_SSL` = `true` (atau `false` jika database cloud Anda tanpa SSL)
   - *(Opsional)* `DB_SSL_CA` jika penyedia database mewajibkan sertifikat CA khusus (boleh tempel isi file `ca.pem`).
   *(Atau cukup isi `DATABASE_URL=mysql://user:pass@host:port/dbname?ssl-mode=REQUIRED`)*
4. Klik **Deploy**.
5. Setelah live, masuk sebagai Kurator (`kurator_zabalance` / `ZaBalance2026!`) dan **segera ganti kata sandi** melalui menu **Dashboard Profil → Ubah Kata Sandi**.
