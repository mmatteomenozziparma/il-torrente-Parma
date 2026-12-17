<?php

namespace Tests\Feature;

use App\Filament\Support\InitialsAvatarProvider;
use App\Models\Media;
use App\Models\Node;
use App\Models\User;
use App\Support\HtmlSanitizer;
use Database\Seeders\ContentSeeder;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_are_sent(): void
    {
        $this->get('/')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeaderMissing('X-Powered-By');

        $csp = $this->get('/')->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("script-src 'self'", $csp);
        $this->assertStringNotContainsString('unsafe-inline', $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
    }

    public function test_html_sanitizer_removes_dangerous_markup(): void
    {
        $dirty = '<p onclick="x()">Ciao<script>alert(1)</script></p><a href="javascript:alert(1)">x</a><iframe src="https://evil"></iframe><img src="http://x/a.png" onerror="y()">';
        $clean = HtmlSanitizer::clean($dirty);

        $this->assertStringNotContainsString('script', $clean);
        $this->assertStringNotContainsString('onclick', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertStringNotContainsString('iframe', $clean);
        $this->assertStringNotContainsString('onerror', $clean);
        $this->assertStringContainsString('<p>Ciao</p>', $clean);
    }

    public function test_node_body_is_sanitized_on_save(): void
    {
        $node = Node::create(['type' => 'page', 'title' => 'T', 'slug' => 't', 'body' => '<p>ok</p><script>bad()</script>', 'status' => true]);
        $this->assertSame('<p>ok</p>', $node->fresh()->body);
    }

    public function test_admin_panel_requires_staff(): void
    {
        $this->get('/admin')->assertRedirect();

        $reader = User::factory()->create();
        $this->actingAs($reader)->get('/admin')->assertForbidden();
    }

    public function test_role_cannot_be_mass_assigned(): void
    {
        $this->expectException(MassAssignmentException::class);
        User::create(['name' => 'X', 'email' => 'x@example.com', 'role' => 'admin']);
    }

    public function test_jsonapi_exposes_only_published_content_in_drupal_shape(): void
    {
        $this->seed(ContentSeeder::class);
        Node::where('slug', 'il-bianco-e-il-nero')->update(['status' => false]);

        $res = $this->getJson('/jsonapi/node/article?page[limit]=50')->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.api+json')
            ->assertJsonPath('data.0.type', 'node--article')
            ->assertJsonStructure(['data' => [['id', 'attributes' => ['title', 'body' => ['value', 'format', 'summary'], 'path' => ['alias']], 'relationships' => ['field_category', 'field_tags', 'field_image']]]]);

        $this->assertSame(31, $res->json('meta.count'));
        $this->assertNotContains('Il Bianco e il Nero', array_column(array_column($res->json('data'), 'attributes'), 'title'));
        $this->getJson('/jsonapi/taxonomy_term/category')->assertOk()->assertJsonCount(6, 'data');
    }

    public function test_jsonapi_hides_media_used_only_by_drafts(): void
    {
        $shared = Media::create(['bundle' => 'document', 'name' => 'Usato anche da un articolo pubblicato', 'path' => 'media/a.pdf']);
        $secret = Media::create(['bundle' => 'document', 'name' => 'Solo nella bozza', 'path' => 'media/b.pdf']);
        $loose = Media::create(['bundle' => 'document', 'name' => 'Non collegato', 'path' => 'media/c.pdf']);

        Node::create(['type' => 'article', 'title' => 'Pubblicato', 'slug' => 'pubblicato', 'status' => true, 'document_id' => $shared->id]);
        Node::create(['type' => 'article', 'title' => 'Bozza', 'slug' => 'bozza', 'status' => false, 'document_id' => $secret->id]);
        Node::create(['type' => 'article', 'title' => 'Programmato', 'slug' => 'programmato', 'status' => true, 'published_at' => now()->addDay(), 'document_id' => $shared->id]);

        $names = array_column(array_column($this->getJson('/jsonapi/media/document')->assertOk()->json('data'), 'attributes'), 'name');

        $this->assertContains($shared->name, $names);
        $this->assertContains($loose->name, $names);
        $this->assertNotContains($secret->name, $names);
    }

    public function test_social_login_providers_are_disabled_without_credentials(): void
    {
        $this->get('/accedi')->assertOk()->assertDontSee('Continua con')->assertSee('Password dimenticata?');
        foreach (['google', 'github', 'apple', 'microsoft', 'disqus'] as $provider) {
            $this->get("/auth/$provider/redirect")->assertNotFound();
        }
        // Il callback POST di Apple è escluso dal CSRF ma resta chiuso finché Apple non è configurato.
        $this->post('/auth/apple/callback')->assertNotFound();
        $this->post('/auth/google/callback')->assertStatus(405);
        $this->get('/auth/facebook/redirect')->assertNotFound();
    }

    public function test_every_article_gets_a_local_thumbnail(): void
    {
        $this->seed(ContentSeeder::class);

        $articles = Node::articles()->with('image')->get();
        $this->assertCount(32, $articles);
        foreach ($articles as $node) {
            $this->assertSame("media/thumbs/{$node->slug}.jpg", $node->image?->path);
            $this->assertFileExists(public_path($node->image->path));
        }
        $this->get('/giornale')->assertOk()->assertDontSee('wordpress.com/wp-content', false);
    }

    public function test_admin_avatar_is_generated_locally(): void
    {
        $user = User::factory()->make(['name' => 'Mario Rossi']);
        $url = (new InitialsAvatarProvider)->get($user);

        $this->assertStringStartsWith('data:image/svg+xml;base64,', $url);
        $this->assertStringContainsString('>MR</text>', base64_decode(substr($url, 26)));
    }
}
