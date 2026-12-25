# PRD: Daftar Bacaan (Bookmark)

Konteks aplikasi lengkap ada di [docs/PRD-app.md](docs/PRD-app.md). Dokumen ini hanya mencakup satu fitur.

## 1. Masalah

Pembaca yang menemukan artikel menarik tidak punya cara menyimpannya untuk dibaca nanti. Mereka harus mencari ulang lewat daftar atau kolom pencarian. Fitur ini memberi setiap pengguna sebuah daftar bacaan pribadi yang kecil dan terbatas.

## 2. Penggunanya siapa

- **User terautentikasi** (role `user` maupun `admin`). Admin tidak dikecualikan dari batas.
- **Guest tidak punya daftar bacaan**, karena daftar terikat pada identitas akun.
- Daftar bersifat pribadi: tidak ada pengguna yang dapat melihat atau mengubah daftar pengguna lain.

## 3. Out of scope

- Folder, tag, catatan, atau urutan manual pada bookmark.
- Berbagi daftar bacaan ke pengguna lain.
- Bookmark untuk komentar, atau untuk guest (misalnya via `localStorage`).
- Batas yang bisa diubah admin: angka 5 ditetapkan tetap.
- Halaman admin untuk melihat bookmark semua pengguna.
- Menyaring postingan berdasarkan `published_at`: aplikasi saat ini menampilkan semua postingan, dan fitur ini mengikuti perilaku itu.

## 4. Acceptance criteria

Semua diuji lewat API dengan token Sanctum. Tiap kriteria bisa gagal.

| ID | Kriteria |
|---|---|
| AC-1 | **Menyimpan.** User login memanggil `POST /api/posts/{id}/bookmark` pada postingan yang ada, lalu menerima `201`, dan tepat satu baris `(user_id, post_id)` tersimpan. Postingan yang tidak ada menghasilkan `404`. |
| AC-2 | **Autentikasi.** Semua endpoint bookmark tanpa token menghasilkan `401`, dan tidak ada baris yang berubah. |
| AC-3 | **Batas 5 (aturan bisnis).** Setiap user maksimal punya **5** bookmark. Jika sudah 5, menyimpan postingan **ke-6** yang berbeda ditolak `422` dan jumlah baris tetap 5. Batas dihitung per user, jadi bookmark user lain tidak memengaruhinya, dan berlaku juga untuk admin. |
| AC-4 | **Hapus membebaskan slot.** `DELETE /api/posts/{id}/bookmark` menghasilkan `200`. Setelah itu user yang tadinya penuh (5) bisa menyimpan satu postingan baru lagi. Penghapusan bersifat idempoten: menghapus postingan yang ada tetapi tidak sedang di daftar juga menghasilkan `200` dan tidak mengubah apa pun. Hanya postingan yang tidak ada sama sekali yang menghasilkan `404`. |
| AC-5 | **Duplikat (idempoten).** Menyimpan postingan yang sudah ada di daftar menghasilkan `200` (bukan `201`), tidak menambah baris, dan tidak menghabiskan slot. Jika daftar penuh **dan** postingannya duplikat, hasilnya tetap `200` (duplikat diperiksa lebih dulu daripada batas). |
| AC-6 | **Privasi.** `GET /api/bookmarks` hanya mengembalikan bookmark milik pemanggil, diurutkan dari yang terbaru. |
