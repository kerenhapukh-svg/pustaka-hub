# pustaka-hub


## Panduan Penggunaan Git dan GitHub untuk Tim

Dokumen ini berisi kumpulan perintah Git dan panduan kolaborasi menggunakan GitHub selama proses pengembangan proyek Pustaka Hub.

---

# 1. PENGENALAN GIT DAN GITHUB

- **Git:** Sistem version control untuk mencatat dan mengelola perubahan kode program.
- **GitHub:** Platform online untuk menyimpan repository dan berkolaborasi dengan anggota tim.
- **Repository:** Tempat penyimpanan seluruh file dan riwayat perubahan proyek.
- **Branch:** Cabang pengembangan agar anggota dapat mengerjakan fitur secara terpisah.
- **Commit:** Catatan perubahan yang disimpan ke dalam riwayat Git.
- **Push:** Mengirim perubahan dari komputer ke GitHub.
- **Pull:** Mengambil perubahan terbaru dari GitHub.
- **Pull Request (PR):** Permintaan untuk menggabungkan perubahan dari satu branch ke branch lain.
- **Merge:** Proses menggabungkan perubahan antar-branch.

---

# 2. PERINTAH DASAR GIT

| Perintah                | Fungsi                                                         |
| ----------------------- | -------------------------------------------------------------- |
| `git init`              | Membuat repository Git lokal                                   |
| `git clone URL`         | Mengunduh repository dari GitHub                               |
| `git status`            | Melihat status perubahan file                                  |
| `git add .`             | Menyiapkan semua perubahan                                     |
| `git add nama_file`     | Menyiapkan file tertentu                                       |
| `git commit -m "pesan"` | Menyimpan perubahan ke riwayat Git                             |
| `git push`              | Mengirim commit ke GitHub                                      |
| `git pull origin main`  | Mengambil perubahan terbaru dari branch main                   |
| `git fetch origin`      | Mengambil informasi terbaru dari GitHub tanpa menggabungkannya |
| `git log --oneline`     | Melihat riwayat commit secara ringkas                          |
| `git diff`              | Melihat perubahan yang belum di-stage                          |
| `git remote -v`         | Melihat alamat repository remote                               |

---

# 3. MEMULAI PROYEK DARI GITHUB

Jika anggota tim baru ingin mengambil proyek Pustaka Hub ke laptopnya, gunakan:

```bash
git clone URL_REPOSITORY
```

Contoh:

```bash
git clone https://github.com/kerenhapukh-svg/pustaka-hub.git
```

Setelah selesai, masuk ke folder proyek:

```bash
cd pustaka-hub
```

Buka proyek menggunakan VS Code:

```bash
code .
```

---

# 4. ALUR KERJA HARIAN

Sebelum mulai mengerjakan proyek, biasakan mengambil perubahan terbaru.

### Langkah 1: Mengambil perubahan terbaru

```bash
git pull origin main
```

### Langkah 2: Membuat branch baru

Setiap anggota sebaiknya mengerjakan fitur menggunakan branch masing-masing.

```bash
git switch -c nama-fitur
```

Contoh:

```bash
git switch -c fitur-data-anggota
```

### Langkah 3: Mengerjakan proyek

Lakukan perubahan kode menggunakan VS Code.

Contoh:

- Mengubah anggotaresource.php.
- Membuat halaman data buku.
- Menambahkan fitur peminjaman.
- Memperbaiki tampilan website.

### Langkah 4: Memeriksa perubahan

```bash
git status
```

### Langkah 5: Menyiapkan perubahan

```bash
git add .
```

### Langkah 6: Membuat commit

```bash
git commit -m "Menambahkan fitur data anggota"
```

### Langkah 7: Mengirim branch ke GitHub

```bash
git push -u origin nama-fitur
```

Contoh:

```bash
git push -u origin fitur-data-anggota
```

### Langkah 8: Membuat Pull Request

1. Buka repository GitHub.
2. Pilih menu Pull Requests.
3. Klik New Pull Request.
4. Pilih branch tujuan (Base): main.
5. Pilih branch pekerjaan (Compare): fitur-data-anggota.
6. Isi judul dan deskripsi perubahan.
7. Klik Create Pull Request.
8. Minta anggota yang bertugas melakukan review.
9. Jika sudah disetujui, klik Merge Pull Request.

---

# 5. MENGELOLA BRANCH

| Perintah                        | Fungsi                                        |
| ------------------------------- | --------------------------------------------- |
| `git branch`                    | Melihat daftar branch lokal                   |
| `git branch -a`                 | Melihat seluruh branch lokal dan remote       |
| `git branch nama`               | Membuat branch baru                           |
| `git switch nama`               | Berpindah branch                              |
| `git switch -c nama`            | Membuat dan berpindah ke branch baru          |
| `git branch -d nama`            | Menghapus branch lokal yang sudah digabungkan |
| `git push origin --delete nama` | Menghapus branch di GitHub                    |

Contoh:

```bash
git branch
git switch main
git switch -c fitur-peminjaman
```

---

# 6. MEMPERBARUI PROYEK SETELAH ANGGOTA LAIN MELAKUKAN MERGE

Jika pekerjaan anggota lain sudah digabungkan ke branch main, anggota lainnya harus mengambil perubahan terbaru.

```bash
git switch main
git pull origin main
```

Setelah itu, buat branch baru untuk pekerjaan berikutnya:

```bash
git switch -c fitur-baru
```

Dengan begitu, pekerjaan selanjutnya dimulai dari kode terbaru.

---

# 7. MEMERIKSA DAN MEMPERBAIKI PERUBAHAN

| Perintah                         | Fungsi                                         |
| -------------------------------- | ---------------------------------------------- |
| `git status`                     | Melihat status file                            |
| `git diff`                       | Melihat perubahan kode                         |
| `git diff --staged`              | Melihat perubahan yang sudah di-stage          |
| `git restore nama_file`          | Membatalkan perubahan file yang belum di-stage |
| `git restore --staged nama_file` | Mengeluarkan file dari staging area            |
| `git log --oneline`              | Melihat riwayat commit                         |

**Perhatian:** Perintah `git restore` dapat membuang perubahan lokal yang belum disimpan. Periksa terlebih dahulu sebelum menggunakannya.

---

# 8. MENGATASI MERGE CONFLICT

Merge Conflict terjadi ketika Git tidak dapat menggabungkan perubahan secara otomatis.

Cara mengatasinya:

1. Buka file yang mengalami konflik.
2. Periksa kedua versi kode.
3. Tentukan bagian yang ingin dipertahankan.
4. Gabungkan kode yang diperlukan.
5. Hapus seluruh penanda konflik.
6. Simpan file.

Kemudian jalankan:

```bash
git add .
git commit -m "Menyelesaikan merge conflict"
```

Jika proses merge berasal dari Pull Request di GitHub, selesaikan konfliknya melalui GitHub atau secara lokal sesuai kondisi branch.

**Catatan:** Jangan menggunakan `git push --force` sembarangan karena dapat menimpa riwayat perubahan anggota lain.

---

# 9. ATURAN KERJA TIM

1. Selalu jalankan `git pull origin main` sebelum memulai pekerjaan baru.
2. Jangan mengerjakan semua fitur langsung di branch main.
3. Gunakan branch berbeda untuk setiap fitur.
4. Gunakan commit message yang jelas dan sesuai perubahan.
5. Jangan melakukan commit jika kode masih belum selesai atau bermasalah.
6. Periksa perubahan sebelum melakukan push.
7. Gunakan Pull Request agar perubahan dapat diperiksa sebelum masuk ke main.
8. Jangan mengubah atau menghapus kode anggota lain tanpa koordinasi.
9. Komunikasikan perubahan yang berpotensi memengaruhi file yang dikerjakan anggota lain.
10. Jangan memasukkan file rahasia seperti `.env` ke GitHub.

---

# 10. CONTOH COMMIT MESSAGE

Gunakan pesan commit yang singkat, jelas, dan menggambarkan perubahan.

| Commit Message                        | Keterangan                     |
| ------------------------------------- | ------------------------------ |
| `Menambahkan fitur login`             | Menambahkan fitur login        |
| `Memperbaiki halaman dashboard`       | Memperbaiki tampilan dashboard |
| `Menambahkan fitur peminjaman buku`   | Menambahkan fitur peminjaman   |
| `Memperbaiki koneksi database`        | Memperbaiki koneksi database   |
| `Menghapus kode yang tidak digunakan` | Membersihkan kode              |
| `Menyelesaikan merge conflict`        | Menyelesaikan konflik          |

---

# 11. ALUR SINGKAT YANG WAJIB DIINGAT

```bash
# 1. Mengambil proyek terbaru
git pull origin main

# 2. Membuat branch pekerjaan
git switch -c nama-fitur

# 3. Memeriksa perubahan
git status

# 4. Menyiapkan perubahan
git add .

# 5. Menyimpan perubahan
git commit -m "Pesan perubahan"

# 6. Mengirim perubahan ke GitHub
git push -u origin nama-fitur

# 7. Membuat Pull Request melalui GitHub
# 8. Review dan Merge ke main
```

---

**PENTING:**

Branch `main` merupakan branch utama proyek Pustaka Hub. Setiap fitur yang dikembangkan anggota tim harus diperiksa terlebih dahulu melalui Pull Request sebelum digabungkan ke branch utama.

## Panduan untuk Mengambil Projek dari GitHub

Ikuti langkah-langkah berikut untuk mulai mengerjakan projek ini.

### 1. Pastikan Sudah Punya Akses ke Repository

Jika repository ini bersifat **private**, pemilik repository harus mengundang kamu terlebih dahulu:

1. Buka repository di GitHub, lalu klik **Settings**.
2. Pilih **Collaborators**, lalu klik **Add people**.
3. Masukkan username GitHub anggota tim, lalu kirim undangan.

Anggota tim yang diundang akan menerima undangan lewat email atau notifikasi GitHub. Klik **Accept invitation** untuk menerimanya.

### 2. Clone Repository

1. Di halaman repository GitHub, klik tombol hijau **Code**, lalu salin URL HTTPS-nya. Contoh:

   ```
   https://github.com/username-pemilik/nama-projek.git
   ```

2. Buka terminal (bisa memakai terminal di VS Code: menu **Terminal** > **New Terminal**).
3. Masuk ke folder tempat kamu ingin menyimpan projek, lalu jalankan:

   ```bash
   git clone https://github.com/username-pemilik/nama-projek.git
   ```

Setelah perintah selesai, akan muncul folder baru bernama `nama-projek`. Folder ini sudah terhubung dengan repository GitHub.

> **Catatan:** Gunakan `git clone`, bukan download ZIP. Folder hasil download ZIP tidak terhubung ke repository sehingga tidak bisa di-push kembali.

### 3. Buka Projek di VS Code

Masuk ke folder projek lalu buka dengan VS Code:

```bash
cd nama-projek
code .
```

Atau lewat menu VS Code: **File** > **Open Folder**, lalu pilih folder `nama-projek`.



<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).





