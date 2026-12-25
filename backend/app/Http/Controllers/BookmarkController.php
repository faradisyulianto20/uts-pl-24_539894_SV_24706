<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookmarkController extends Controller
{
    /**
     * Batas jumlah bookmark per user (AC-3). Batas ini tidak bisa ditegakkan
     * oleh UNIQUE atau foreign key, jadi diperiksa di aplikasi.
     */
    private const MAX_BOOKMARKS = 5;

    /**
     * Daftar bacaan milik pemanggil saja (AC-6), terbaru lebih dulu.
     * Diambil lewat relasi $request->user()->bookmarks(), jadi bookmark user lain
     * tidak pernah ikut terambil. Maksimal 5 baris, sehingga tanpa pagination.
     */
    public function index(Request $request): JsonResponse
    {
        $bookmarks = $request->user()->bookmarks()
            ->with('post:id,title,slug,cover_image,published_at')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'bookmarks' => $bookmarks,
        ]);
    }

    public function store(Request $request, Post $post): JsonResponse
    {
        $userId = $request->user()->id;

        [$bookmark, $created] = DB::transaction(function () use ($userId, $post) {
            // Kunci baris user. Dua request bersamaan dari user yang sama jadi
            // antre, sehingga keduanya tidak bisa sama-sama melihat "baru 4".
            $user = User::whereKey($userId)->lockForUpdate()->firstOrFail();

            // Duplikat diperiksa SEBELUM batas (AC-5): mengulang permintaan yang
            // sama aman dan tidak memakai slot, bahkan saat daftar sudah penuh.
            $existing = $user->bookmarks()->where('post_id', $post->id)->first();
            if ($existing) {
                return [$existing, false];
            }

            if ($user->bookmarks()->count() >= self::MAX_BOOKMARKS) {
                throw ValidationException::withMessages([
                    'bookmark' => ['Daftar bacaan penuh. Maksimal '.self::MAX_BOOKMARKS.' postingan.'],
                ]);
            }

            return [$user->bookmarks()->create(['post_id' => $post->id]), true];
        });

        return response()->json([
            'message' => $created
                ? 'Postingan disimpan ke daftar bacaan.'
                : 'Postingan sudah ada di daftar bacaan.',
            'bookmark' => $bookmark->only(['id', 'post_id', 'created_at']),
        ], $created ? 201 : 200);
    }

    /**
     * Idempoten (AC-4): bila postingan ada, hasilnya selalu 200 dan keadaan akhirnya
     * sama (postingan tidak ada di daftar), walau bookmark-nya memang belum ada.
     * Postingan yang tidak ada menghasilkan 404 lewat route model binding.
     */
    public function destroy(Request $request, Post $post): JsonResponse
    {
        $request->user()->bookmarks()->where('post_id', $post->id)->delete();

        return response()->json([
            'message' => 'Postingan dihapus dari daftar bacaan.',
        ]);
    }
}
