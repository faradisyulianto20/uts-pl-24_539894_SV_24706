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

    /**
     * Membuat $count bookmark milik $user pada postingan berbeda.
     *
     * @return \Illuminate\Support\Collection<int, Post>
     */
    private function fillBookmarks(User $user, int $count)
    {
        return Post::factory()->count($count)->create()->each(
            fn (Post $post) => Bookmark::factory()->create([
                'user_id' => $user->id,
                'post_id' => $post->id,
            ])
        );
    }

    /**
     * AC-5: menyimpan postingan yang sama dua kali idempoten:
     * pertama 201, kedua 200, dan hanya satu baris.
     */
    public function test_saving_same_post_twice_is_idempotent(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson("/api/posts/{$post->id}/bookmark")->assertStatus(201);
        $this->postJson("/api/posts/{$post->id}/bookmark")->assertStatus(200);

        $this->assertDatabaseCount('bookmarks', 1);
    }

    /**
     * AC-5: duplikat diperiksa lebih dulu daripada batas, jadi pada daftar
     * penuh pun menyimpan ulang postingan yang sudah ada tetap 200 (bukan 422).
     */
    public function test_duplicate_on_full_list_returns_200_not_422(): void
    {
        $user = User::factory()->create();
        $posts = $this->fillBookmarks($user, 5);
        Sanctum::actingAs($user);

        $this->postJson("/api/posts/{$posts->first()->id}/bookmark")->assertStatus(200);

        $this->assertDatabaseCount('bookmarks', 5);
    }

    /**
     * AC-4: menghapus bookmark yang ada menghasilkan 200 dan baris hilang.
     */
    public function test_delete_removes_the_bookmark(): void
    {
        $user = User::factory()->create();
        $post = $this->fillBookmarks($user, 1)->first();
        Sanctum::actingAs($user);

        $this->deleteJson("/api/posts/{$post->id}/bookmark")->assertStatus(200);

        $this->assertDatabaseMissing('bookmarks', [
            'user_id' => $user->id,
            'post_id' => $post->id,
        ]);
    }

    /**
     * AC-4: menghapus postingan yang ada tetapi tidak sedang di daftar tetap 200
     * dan tidak mengubah apa pun (idempoten).
     */
    public function test_delete_when_not_bookmarked_returns_200(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create();
        Sanctum::actingAs($user);

        $this->deleteJson("/api/posts/{$post->id}/bookmark")->assertStatus(200);

        $this->assertDatabaseCount('bookmarks', 0);
    }

    /**
     * AC-4: hapus membebaskan slot. User yang penuh bisa menyimpan lagi setelahnya.
     */
    public function test_delete_frees_a_slot_when_list_is_full(): void
    {
        $user = User::factory()->create();
        $posts = $this->fillBookmarks($user, 5);
        $newPost = Post::factory()->create();
        Sanctum::actingAs($user);

        $this->deleteJson("/api/posts/{$posts->first()->id}/bookmark")->assertStatus(200);
        $this->postJson("/api/posts/{$newPost->id}/bookmark")->assertStatus(201);

        $this->assertDatabaseCount('bookmarks', 5);
    }

    /**
     * AC-1 dan AC-4: postingan yang tidak ada menghasilkan 404 pada simpan maupun hapus.
     */
    public function test_unknown_post_returns_404_on_save_and_delete(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/posts/999999/bookmark')->assertStatus(404);
        $this->deleteJson('/api/posts/999999/bookmark')->assertStatus(404);
    }
}
