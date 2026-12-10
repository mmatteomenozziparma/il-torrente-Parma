<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\User;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommentTest extends TestCase
{
    use RefreshDatabase;

    private string $url = '/articolo/il-bianco-e-il-nero/commenti';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ContentSeeder::class);
    }

    public function test_guests_cannot_comment(): void
    {
        $this->post($this->url, ['body' => 'Ciao'])->assertRedirect(route('login'));
        $this->assertSame(0, Comment::count());
    }

    public function test_first_comment_is_moderated_and_html_is_escaped(): void
    {
        $user = User::factory()->create(['name' => 'Lettrice']);

        $this->actingAs($user)->post($this->url, ['body' => '<script>alert(1)</script>Bell\'articolo'])
            ->assertRedirect();

        $comment = Comment::first();
        $this->assertSame(Comment::STATUS_PENDING, $comment->status);
        $this->assertStringNotContainsString('<script>', $comment->body);

        // Finché non è approvato non compare.
        $this->get('/articolo/il-bianco-e-il-nero')->assertDontSee('Bell&#039;articolo', false);

        $comment->forceFill(['status' => Comment::STATUS_PUBLISHED])->save();
        $this->get('/articolo/il-bianco-e-il-nero')->assertSee('Lettrice');

        // Dopo un commento approvato, i successivi sono pubblicati subito.
        $this->actingAs($user)->post($this->url, ['body' => 'Secondo commento']);
        $this->assertSame(Comment::STATUS_PUBLISHED, Comment::latest('id')->first()->status);
    }

    public function test_honeypot_blocks_bots(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post($this->url, ['body' => 'spam', 'website' => 'http://spam'])
            ->assertSessionHasErrors('website');
        $this->assertSame(0, Comment::count());
    }

    public function test_blocked_users_cannot_comment(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['blocked' => true])->save();
        $this->actingAs($user)->post($this->url, ['body' => 'Ciao'])->assertForbidden();
    }

    public function test_comments_are_rate_limited(): void
    {
        $user = User::factory()->create();
        for ($i = 0; $i < 3; $i++) {
            $this->actingAs($user)->post($this->url, ['body' => "Commento $i"]);
        }
        $this->actingAs($user)->post($this->url, ['body' => 'Troppi'])->assertStatus(429);
    }
}
