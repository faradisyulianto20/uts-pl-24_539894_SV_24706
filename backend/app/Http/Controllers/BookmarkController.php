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

    public function store(Request $request, Post $post): JsonResponse
    {
        $userId = $request->user()->id;

        $bookmark = DB::transaction(function () use ($userId, $post) {
            // Kunci baris user. Dua request bersamaan dari user yang sama jadi
            // antre, sehingga keduanya tidak bisa sama-sama melihat "baru 4".
            $user = User::whereKey($userId)->lockForUpdate()->firstOrFail();

            if ($user->bookmarks()->count() >= self::MAX_BOOKMARKS) {
                throw ValidationException::withMessages([
                    'bookmark' => ['Daftar bacaan penuh. Maksimal '.self::MAX_BOOKMARKS.' postingan.'],
                ]);
            }

            return $user->bookmarks()->create(['post_id' => $post->id]);
        });

        return response()->json([
            'message' => 'Postingan disimpan ke daftar bacaan.',
            'bookmark' => $bookmark->only(['id', 'post_id', 'created_at']),
        ], 201);
    }
}
