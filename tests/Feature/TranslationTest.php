<?php

namespace Tests\Feature;

use App\Models\Node;
use App\Support\Translation\NodeTranslator;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TranslationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ContentSeeder::class);
        Node::whereNotNull('translation_of')->delete();
    }

    private function fakeDeepL(): void
    {
        config(['torrente.deepl.key' => 'test-key:fx']);
        Http::fake(['api-free.deepl.com/*' => function (Request $r) {
            return Http::response(['translations' => array_map(
                fn ($t) => ['detected_source_language' => 'IT', 'text' => '['.$r['target_lang'].'] '.$t],
                $r['text'],
            )]);
        }]);
    }

    private function inEnglish(): static
    {
        return $this->withSession(['locale' => 'en']);
    }

    public function test_without_translation_and_key_the_italian_text_is_shown_with_a_note(): void
    {
        $this->inEnglish()->get('/articolo/il-bianco-e-il-nero')->assertOk()
            ->assertSee('Il Bianco e il Nero')
            ->assertSee('not yet available in your language', false)->assertSee('<article class="article" lang="it">', false);
        Http::assertNothingSent();
    }

    public function test_article_is_translated_on_first_visit_and_then_reused(): void
    {
        $this->fakeDeepL();

        $this->inEnglish()->get('/articolo/il-bianco-e-il-nero')->assertOk()
            ->assertSee('[EN-GB] Il Bianco e il Nero')
            ->assertSee('lang="en"', false)
            ->assertSee('Machine translation', false);

        $translation = Node::where('langcode', 'en')->where('slug', 'il-bianco-e-il-nero')->firstOrFail();
        $this->assertSame('deepl', $translation->translated_by);
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $r) => $r['tag_handling'] === 'html' && $r['source_lang'] === 'IT'
            && $r->hasHeader('Authorization', 'DeepL-Auth-Key test-key:fx'));

        // Seconda visita: nessuna nuova chiamata.
        $this->inEnglish()->get('/articolo/il-bianco-e-il-nero')->assertOk()->assertSee('[EN-GB] Il Bianco e il Nero');
        Http::assertSentCount(1);

        // In italiano resta l'originale; le traduzioni non compaiono come articoli doppi.
        $this->withSession(['locale' => 'it'])->get('/articolo/il-bianco-e-il-nero')->assertOk()->assertDontSee('[EN-GB]');
        $this->assertSame(32, Node::articles()->count());
        $this->getJson('/jsonapi/node/article?page[limit]=50')->assertJsonPath('meta.count', 32);
    }

    public function test_listing_translates_a_few_articles_per_request(): void
    {
        $this->fakeDeepL();
        config(['torrente.deepl.per_request' => 2]);

        $this->withSession(['locale' => 'de'])->get('/giornale')->assertOk()->assertSee('[DE] ', false);
        $this->assertSame(2, Node::where('langcode', 'de')->count());
    }

    public function test_editing_the_original_refreshes_machine_translations_but_never_manual_ones(): void
    {
        $this->fakeDeepL();
        $source = Node::articles()->where('slug', 'il-bianco-e-il-nero')->firstOrFail();
        $translator = app(NodeTranslator::class);

        $done = $translator->translateAll($source);
        // DeepL non copre albanese e serbo: restano quelle già pronte o il traduttore del browser.
        $this->assertCount(8, array_filter($done));
        $this->assertSame(8, $source->translations()->count());
        $this->assertArrayNotHasKey('sq', $done);

        $source->update(['title' => 'Titolo nuovo']);
        $this->assertTrue($translator->needsTranslation($source->fresh(), 'fr'));
        $translator->translate($source->fresh(), 'fr');
        $this->assertSame('[FR] Titolo nuovo', $source->translations()->where('langcode', 'fr')->value('title'));

        $manual = $source->translations()->where('langcode', 'es')->first();
        $manual->forceFill(['translated_by' => null, 'title' => 'Título revisado'])->save();
        $translator->translate($source->fresh(), 'es');
        $this->assertSame('Título revisado', $manual->fresh()->title);

        $source->delete();
        $this->assertSame(0, Node::where('translation_of', $source->id)->count());
    }

    public function test_deepl_failures_fall_back_to_italian(): void
    {
        config(['torrente.deepl.key' => 'test-key:fx']);
        Http::fake(['api-free.deepl.com/*' => Http::response('quota exceeded', 456)]);

        $this->inEnglish()->get('/articolo/il-bianco-e-il-nero')->assertOk()->assertSee('Il Bianco e il Nero');
        $this->assertSame(0, Node::where('langcode', 'en')->count());
    }

    public function test_machine_translated_html_is_sanitized(): void
    {
        config(['torrente.deepl.key' => 'k']);
        Http::fake(['api.deepl.com/*' => Http::response(['translations' => [
            ['text' => 'Title'], ['text' => 'Summary'], ['text' => '<p>Ok</p><script>alert(1)</script>'], ['text' => '<p>Facile</p><script>alert(2)</script>'],
        ]])]);
        $source = Node::articles()->where('slug', 'il-bianco-e-il-nero')->firstOrFail();

        $t = app(NodeTranslator::class)->translate($source, 'en');
        $this->assertStringNotContainsString('<script', $t->body);
        $this->assertStringNotContainsString('<script', $t->easy_body);
    }

    public function test_proper_names_are_protected_from_translation(): void
    {
        $this->fakeDeepL();
        $source = Node::articles()->where('slug', 'il-bianco-e-il-nero')->firstOrFail();
        app(NodeTranslator::class)->translate($source, 'en');

        Http::assertSent(fn (Request $r) => $r['ignore_tags'] === ['keep']
            && str_contains($r['text'][1], '<keep>Francesco Lavagetto</keep>'));
        $this->assertStringNotContainsString('<keep>', (string) $source->translations()->value('summary'));
    }

    public function test_translate_command_fills_every_language(): void
    {
        $this->fakeDeepL();
        $this->artisan('torrente:translate', ['--locale' => ['en']])->assertSuccessful();
        $this->assertSame(35, Node::where('langcode', 'en')->count());
        $this->artisan('torrente:translate', ['--locale' => ['en']])->expectsOutputToContain('Traduzioni create o aggiornate: 0')->assertSuccessful();
    }

    public function test_untranslated_text_is_marked_for_live_browser_translation(): void
    {
        $this->inEnglish()->get('/articolo/il-bianco-e-il-nero')->assertOk()
            ->assertSee('data-live-banner', false)
            ->assertSee('<div class="prose" lang="it" data-live-translate>', false)
            ->assertSee('Translate now');
        $this->inEnglish()->get('/giornale')->assertOk()->assertSee('data-live-translate', false);

        // In italiano nessun banner; con la traduzione DeepL salvata nessun marcatore.
        $this->withSession(['locale' => 'it'])->get('/articolo/il-bianco-e-il-nero')->assertDontSee('data-live-banner', false);
        $this->fakeDeepL();
        $this->inEnglish()->get('/articolo/il-bianco-e-il-nero')->assertOk()
            ->assertDontSee('<div class="prose" lang="it" data-live-translate>', false);
    }
}
