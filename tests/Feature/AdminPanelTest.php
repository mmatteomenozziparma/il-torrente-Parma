<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\Node;
use App\Models\Term;
use App\Models\User;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_editor_can_open_the_newsroom_screens(): void
    {
        $this->seed(ContentSeeder::class);
        $editor = $this->withTwoFactor(User::factory()->editor()->create());

        $this->seed(ContentSeeder::class);
        config(['torrente.deepl.key' => 'k:fx']);
        $id = Node::articles()->value('id');
        foreach (['/admin', '/admin/articoli', '/admin/articoli/create', "/admin/articoli/{$id}/edit", '/admin/pagine/'.Node::pages()->value('id').'/edit', '/admin/tassonomie/'.Term::value('id').'/edit', '/admin/media/'.Media::value('id').'/edit', '/admin/pagine', '/admin/tassonomie', '/admin/media', '/admin/commenti'] as $url) {
            $r = $this->actingAs($editor)->get($url);
            $this->assertSame(200, $r->status(), $url.' -> '.$r->headers->get('Location'));
        }
        // La gestione utenti è riservata agli amministratori.
        $this->actingAs($editor)->get('/admin/utenti')->assertForbidden();
        $this->actingAs($this->withTwoFactor(User::factory()->admin()->create()))->get('/admin/utenti')->assertOk();
    }

    public function test_staff_without_two_factor_is_sent_to_setup(): void
    {
        $editor = User::factory()->editor()->create()->fresh();
        $this->actingAs($editor)->get('/admin/articoli')->assertRedirect();
    }

    private function withTwoFactor(User $user): User
    {
        $user->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');

        return $user->fresh();
    }
}
