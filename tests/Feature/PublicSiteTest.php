<?php

namespace Tests\Feature;

use App\Models\Node;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ContentSeeder::class);
    }

    public function test_the_imported_content_is_complete(): void
    {
        $this->assertSame(32, Node::articles()->count());
        $this->assertSame(3, Node::pages()->count());
        $this->assertNotNull(Node::where('slug', 'il-bianco-e-il-nero')->first()->document_id);
    }

    public function test_main_pages_load(): void
    {
        $this->get('/')->assertOk()->assertSee('I nostri giornali')->assertSee('il-torrente-60s.mp4');
        $this->get('/giornale')->assertOk()->assertSee('Ultime notizie')->assertSee('Il Bianco e il Nero');
        $this->get('/giornale/chi-siamo')->assertOk()->assertSee('Rettifiche e segnalazioni');
        $this->get('/privacy-policy')->assertOk();
        $this->get('/cookie-policy')->assertOk();
        $this->get('/categoria/street-tutor')->assertOk()->assertSee('Street Tutor');
        $this->get('/tag/parma')->assertOk();
        $this->get('/cerca?q=Lavagetto')->assertOk()->assertSee('risultati');
        $this->get('/feed')->assertOk()->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8');
        $this->get('/sitemap.xml')->assertOk();
    }

    public function test_article_with_pdf_and_video(): void
    {
        $this->get('/articolo/i-sindaci-dellignoto')->assertOk()
            ->assertSee('media/pdf/i-sindaci-dellignoto.pdf')
            ->assertSee('I Sindaci dell’Ignoto');

        $this->get('/articolo/street-tutor-a-parma-le-prime-dichiarazioni-degli-esercenti')->assertOk()
            ->assertSee('data-yt="GVbzeoHKRmU"', false)
            // Il player di YouTube non viene caricato finché il lettore non lo chiede.
            ->assertDontSee('<iframe', false);
    }

    public function test_unpublished_articles_are_hidden(): void
    {
        Node::where('slug', 'il-bianco-e-il-nero')->update(['status' => false]);
        $this->get('/articolo/il-bianco-e-il-nero')->assertNotFound();
    }

    public function test_search_treats_wildcards_literally(): void
    {
        $this->get('/cerca?q=%25%25')->assertOk()->assertSee('Nessun risultato');
    }

    public function test_old_wordpress_urls_redirect(): void
    {
        $this->get('/2026/12/02/il-bianco-e-il-nero')->assertRedirect('/articolo/il-bianco-e-il-nero')->assertStatus(301);
        $this->get('/category/sicurezza')->assertRedirect('/categoria/sicurezza')->assertStatus(301);
        $this->get('/giornali')->assertStatus(301);
    }

    public function test_language_switch(): void
    {
        $this->from('/giornale')->post('/lingua', ['locale' => 'en'])->assertRedirect('/giornale');
        $this->get('/giornale')->assertSee('Latest news')->assertSee('<html lang="en" dir="ltr">', false);

        $this->post('/lingua', ['locale' => 'ar']);
        $this->get('/giornale')->assertSee('dir="rtl"', false);

        $this->post('/lingua', ['locale' => 'xx'])->assertSessionHasErrors('locale');
    }

    public function test_language_switch_does_not_redirect_offsite(): void
    {
        $this->from('https://evil.example/phish')->post('/lingua', ['locale' => 'it'])->assertRedirect(route('home'));
    }
}
