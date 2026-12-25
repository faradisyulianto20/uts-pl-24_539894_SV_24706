# Plan: Daftar Bacaan (Bookmark)

Rujukan: [PRD.md](PRD.md) (AC-1 s.d. AC-6), [erd.md](erd.md), [openapi.yaml](openapi.yaml).

Aturan kerja:
- Satu langkah = **satu commit**, dengan subjek persis seperti tertulis di tiap langkah.
- Tiap langkah punya satu cara pemeriksaan sendiri. Langkah dinyatakan **selesai** hanya jika perintah itu memberi hasil yang disebut, dan **gagal** jika tidak.
- Perintah tes dijalankan dari folder `backend/`.
- File tes yang sudah di-commit **tidak boleh diubah supaya hijau**. Kalau tes salah, perbaikannya di commit terpisah dengan alasan tertulis.
- Dokumen spesifikasi (PRD, erd, openapi, plan) sudah ada **sebelum** langkah 1.

---

## Langkah 1: Migrasi, model, dan factory

**Isi:** migrasi `bookmarks` (FK `user_id` dan `post_id` dengan `cascadeOnDelete`, `UNIQUE(user_id, post_id)`, semua `NOT NULL`, hanya `created_at`), model `Bookmark`, relasi `bookmarks()` di `User` dan `Post`, serta `BookmarkFactory`.

**Selesai jika:** `php artisan test` menampilkan semua tes lama hijau. Migrasi baru ikut berjalan lewat `RefreshDatabase`, jadi tidak ada error SQL.
**Gagal jika:** ada error migrasi atau tes lama menjadi merah.

**Commit:** `feat(bookmark): add bookmarks table, model and factory`

---

## Langkah 2: Tes dulu untuk AC-3 (batas 5), harus MERAH

**Isi:** `backend/tests/Feature/BookmarkApiTest.php` berisi satu tes: user dengan 5 bookmark menyimpan postingan ke-6, harapannya `422` dan `bookmarks` tetap berisi 5 baris. **Hanya file tes yang masuk commit ini.**

**Selesai jika:** `php artisan test --filter=BookmarkApiTest` **gagal**, dan alasannya karena rute belum ada (status `404` bukan `422`), bukan error sintaks atau class tidak ditemukan. `git show --stat HEAD` hanya menampilkan file tes.
**Gagal jika:** tesnya langsung hijau, atau merah karena error sintaks.

**Bukti:** screenshot hasil merah.

**Commit:** `test(bookmark): add failing test for 6th bookmark limit`

---

## Langkah 3: Simpan bookmark dengan batas 5, tes AC-3 menjadi HIJAU

**Isi:** rute `POST /api/posts/{post}/bookmark` di grup `auth:sanctum`, `BookmarkController::store`. Pemeriksaan jumlah dan penyimpanan dalam satu transaksi dengan `lockForUpdate()` pada baris user, agar dua request bersamaan tidak sama-sama lolos. Batas terlampaui memunculkan `ValidationException` (422 berbentuk `message` + `errors`). Sukses `201`. **File tes langkah 2 tidak disentuh.**

**Selesai jika:** perintah yang sama dengan langkah 2 kini **hijau**, dan `git diff <commit-langkah-2> HEAD -- backend/tests` kosong.
**Gagal jika:** masih merah, atau file tes ikut berubah.

**Catatan:** duplikat belum ditangani di langkah ini (baru langkah 4). Sementara itu duplikat ditolak oleh `UNIQUE` di database.

**Bukti:** screenshot hasil hijau.

**Commit:** `feat(bookmark): enforce max 5 bookmarks per user`

---

## Langkah 4: Idempoten untuk duplikat dan hapus (AC-4, AC-5)

**Isi:** tes lebih dulu, lalu kodenya, dalam satu commit.
- Duplikat diperiksa **sebelum** batas dan menghasilkan `200` tanpa baris baru, termasuk saat daftar penuh.
- `DELETE /api/posts/{post}/bookmark` menghasilkan `200` walau bookmark tidak ada. Postingan yang tidak ada menghasilkan `404`. Setelah hapus, user yang penuh bisa menyimpan lagi.

**Selesai jika:** `php artisan test --filter=BookmarkApiTest` hijau, mencakup tes AC-3 (tidak berubah), duplikat saat penuh (`200`), hapus yang tidak ada (`200`), hapus lalu simpan lagi (`201`), dan postingan tidak ada (`404`).
**Gagal jika:** salah satu tes merah.

**Commit:** `feat(bookmark): make duplicate save and delete idempotent`

---

## Langkah 5: Daftar bacaan dan tes pelengkap (AC-1, AC-2, AC-6)

**Isi:** `GET /api/bookmarks` (hanya milik pemanggil, terbaru dulu, memuat ringkasan `post`), serta tes untuk AC-1 (201 dan satu baris tersimpan), AC-2 (401 tanpa token di ketiga endpoint), dan AC-6 (tidak melihat bookmark user lain).

**Selesai jika:** `php artisan test` (seluruh suite) hijau.
**Gagal jika:** ada tes merah, termasuk tes lama.

**Catatan:** tes AC-1 dan AC-2 sudah hijau sejak langkah 3 karena perilakunya sudah ada. Di sini fungsinya mengunci perilaku (tes karakterisasi), bukan tes-sebelum-kode.

**Commit:** `feat(bookmark): add reading list endpoint and coverage tests`

---

## Langkah 6: Frontend dan verifikasi lewat docker compose

**Isi:** fungsi API di `frontend/src/services/api.js`, tombol simpan/hapus di `PostDetailView.vue`, halaman Daftar Bacaan beserta rutenya di `router/index.js` (butuh login), dan pesan error batas 5 yang tampil jelas.

**Selesai jika:** setelah `docker compose up -d --build`, di `http://localhost:8080`: login, simpan 5 postingan, simpan ke-6 muncul pesan batas, hapus satu lalu simpan lagi berhasil, dan daftar bacaan menampilkan isi yang benar. `php artisan test` tetap hijau.
**Gagal jika:** salah satu alur itu gagal di browser.

**Bukti:** screenshot fitur berjalan, dan `git log --oneline --reverse` yang cocok dengan plan ini.

**Commit:** `feat(bookmark): add reading list ui`
