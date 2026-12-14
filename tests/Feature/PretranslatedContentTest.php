<?php

namespace Tests\Feature;

use App\Models\Node;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PretranslatedContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_imports_translations_for_every_language(): void
    {
        $this->seed(ContentSeeder::class);

        foreach (['en', 'fr', 'de', 'es', 'zh', 'ja', 'ar', 'ro', 'sq', 'sr', 'sr-Latn'] as $locale) {
            $this->assertSame(33, Node::where('langcode', $locale)->whereNotNull('translation_of')->count(), $locale);
        }
        $this->assertSame(32, Node::articles()->count());
        $this->assertSame(0, Node::where('langcode', 'en')->whereNull('translated_by')->count());
    }

    public function test_article_is_shown_translated_without_any_key_or_browser_help(): void
    {
        Http::fake();
        $this->seed(ContentSeeder::class);

        $this->withSession(['locale' => 'en'])->get('/articolo/il-bianco-e-il-nero')->assertOk()
            ->assertSee('Black and White')
            ->assertSee('Machine translation', false)
            ->assertDontSee('data-live-translate', false);

        $this->withSession(['locale' => 'ja'])->get('/articolo/i-sindaci-dellignoto')->assertOk()
            ->assertSee('未知の市長たち');

        $this->withSession(['locale' => 'fr'])->get('/giornale')->assertOk()
            ->assertSee('Le Blanc et le Noir');

        $this->withSession(['locale' => 'it'])->get('/articolo/il-bianco-e-il-nero')->assertOk()
            ->assertSee('Il Bianco e il Nero')->assertDontSee('Black and White');

        Http::assertNothingSent();
    }

    public function test_reseeding_does_not_overwrite_a_manual_translation(): void
    {
        $this->seed(ContentSeeder::class);
        $en = Node::where('langcode', 'en')->where('slug', 'il-bianco-e-il-nero')->firstOrFail();
        $en->forceFill(['title' => 'Edited by the newsroom', 'translated_by' => null])->save();

        $this->seed(ContentSeeder::class);

        $this->assertSame('Edited by the newsroom', $en->fresh()->title);
    }

    public function test_an_outdated_machine_translation_is_not_shown(): void
    {
        $this->seed(ContentSeeder::class);
        Node::articles()->where('slug', 'il-bianco-e-il-nero')->firstOrFail()
            ->forceFill(['title' => 'Il Bianco e il Nero (aggiornato)'])->save();

        $this->withSession(['locale' => 'en'])->get('/articolo/il-bianco-e-il-nero')->assertOk()
            ->assertSee('Il Bianco e il Nero (aggiornato)')
            ->assertDontSee('<h1>Black and White</h1>', false)
            ->assertSee('<article class="article" lang="it">', false);
    }

    public function test_new_languages_are_in_the_menu_and_show_the_translated_article(): void
    {
        $this->seed(ContentSeeder::class);

        $this->get('/')->assertOk()
            ->assertSee('Română')->assertSee('Shqip')->assertSee('Српски')->assertSee('Srpski (latinica)');

        $this->withSession(['locale' => 'sr'])->get('/articolo/il-bianco-e-il-nero')->assertOk()
            ->assertSee('Црно и бело')->assertSee('децембар');
        $this->withSession(['locale' => 'sr-Latn'])->get('/articolo/il-bianco-e-il-nero')->assertOk()
            ->assertSee('Crno i belo');
        $this->withSession(['locale' => 'sq'])->get('/articolo/i-sindaci-dellignoto')->assertOk();
        $this->withSession(['locale' => 'ro'])->get('/articolo/i-sindaci-dellignoto')->assertOk();
    }

    public function test_easy_to_read_version_can_be_chosen(): void
    {
        $this->seed(ContentSeeder::class);

        $this->assertSame(21, Node::articles()->whereNotNull('easy_body')->count());

        $this->get('/articolo/il-bianco-e-il-nero')->assertOk()
            ->assertSee('Facile da leggere')
            ->assertSee('?versione=facile', false)
            ->assertDontSee('prose--easy', false);

        $this->get('/articolo/il-bianco-e-il-nero?versione=facile')->assertOk()
            ->assertSee('prose--easy', false)
            ->assertSee('Roggero è un gioielliere.');

        $this->withSession(['locale' => 'en'])->get('/articolo/il-bianco-e-il-nero?versione=facile')->assertOk()
            ->assertSee('Easy to read')
            ->assertSee('Roggero is a jeweller.');

        $this->withSession(['locale' => 'sr-Latn'])->get('/articolo/il-bianco-e-il-nero?versione=facile')->assertOk()
            ->assertSee('Roggero je zlatar.');

        // Gli articoli di esempio non hanno la versione facile: niente pulsante.
        $this->get('/articolo/felino-nuova-area-parcheggi-per-gli-eventi-del-fine-settimana')->assertOk()
            ->assertDontSee('?versione=facile', false);
    }
}
