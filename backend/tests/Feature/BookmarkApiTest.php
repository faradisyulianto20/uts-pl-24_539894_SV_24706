<?php

namespace Tests\Feature;

use App\Models\Bookmark;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BookmarkApiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * AC-3: setiap user maksimal punya 5 bookmark. Menyimpan postingan ke-6
     * yang berbeda ditolak 422 dan jumlah baris tetap 5.
     */
    public function test_sixth_bookmark_is_rejected_with_422(): void
    {
        $user = User::factory()->create();

        // Isi daftar bacaan sampai penuh: 5 postingan berbeda milik user ini.
        Post::factory()->count(5)->create()->each(
            fn (Post $post) => Bookmark::factory()->create([
                'user_id' => $user->id,
                'post_id' => $post->id,
            ])
        );

        $sixthPost = Post::factory()->create();

        Sanctum::actingAs($user);

        $this->postJson("/api/posts/{$sixthPost->id}/bookmark")
            ->assertStatus(422);

        // Penolakan tidak boleh meninggalkan baris baru.
        $this->assertDatabaseCount('bookmarks', 5);
        $this->assertDatabaseMissing('bookmarks', [
            'user_id' => $user->id,
            'post_id' => $sixthPost->id,
        ]);
    }
}
