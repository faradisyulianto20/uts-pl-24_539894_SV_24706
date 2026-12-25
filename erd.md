# ERD: Daftar Bacaan (Bookmark)

Skema aplikasi lengkap ada di [docs/ERD-app.md](docs/ERD-app.md). Dokumen ini hanya mencakup tabel baru untuk fitur bookmark.

## 1. Diagram

```mermaid
erDiagram
    USERS ||--o{ BOOKMARKS : "menyimpan"
    POSTS ||--o{ BOOKMARKS : "disimpan"

    BOOKMARKS {
        bigint id PK
        bigint user_id FK "NOT NULL"
        bigint post_id FK "NOT NULL"
        timestamp created_at "NOT NULL, default now"
    }
```

`users` dan `posts` sudah ada. Tidak ada kolom yang diubah pada keduanya.

## 2. Tabel `bookmarks`

| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| `id` | bigint unsigned, PK | tidak | |
| `user_id` | bigint unsigned, FK ke `users.id` | tidak | pemilik bookmark |
| `post_id` | bigint unsigned, FK ke `posts.id` | tidak | postingan yang disimpan |
| `created_at` | timestamp | tidak | default waktu sekarang, dipakai untuk mengurutkan terbaru lebih dulu |

## 3. Aturan yang ditegakkan di database

| Aturan | Mekanisme | Alasan |
|---|---|---|
| Satu user tidak boleh menyimpan postingan yang sama dua kali | `UNIQUE (user_id, post_id)` | Tetap berlaku walau kode salah atau dua request datang bersamaan. Indeks gabungan ini juga mempercepat pencarian bookmark per user (kolom `user_id` ada di depan). |
| Bookmark harus menunjuk user dan postingan yang nyata | Foreign key `user_id` dan `post_id` | Mencegah baris yatim. |
| Bookmark ikut hilang saat user atau postingan dihapus | `ON DELETE CASCADE` pada kedua FK | Bookmark tidak bermakna tanpa pemiliknya atau tanpa postingannya. Pola ini sama dengan tabel `comments`. |
| Tidak ada bookmark tanpa pemilik atau tanpa postingan | `NOT NULL` pada `user_id` dan `post_id` | Tidak ada kondisi sah yang membuatnya boleh kosong. |

## 4. Aturan yang TIDAK bisa ditegakkan database

**Batas maksimal 5 bookmark per user** (AC-3) ditegakkan di aplikasi. `UNIQUE` dan foreign key hanya bisa menolak baris yang bentuknya salah, bukan menghitung jumlah baris. Konsekuensinya: pemeriksaan "sudah 5?" lalu menyimpan harus dilakukan dalam satu transaksi, supaya dua request bersamaan tidak sama-sama lolos.

## 5. Keputusan desain

- **Tanpa `updated_at`.** Bookmark tidak pernah diubah, hanya dibuat atau dihapus.
- **Tanpa kolom `deleted_at` (soft delete).** Menghapus bookmark berarti benar-benar hilang. Dengan soft delete, baris lama masih memegang pasangan `UNIQUE` sehingga menyimpan ulang postingan yang sama gagal, dan baris lama ikut terhitung dalam batas 5.
- **Tanpa tabel polimorfik.** Yang disimpan hanya postingan, jadi `post_id` biasa sudah cukup.
