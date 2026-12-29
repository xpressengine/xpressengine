<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\LanguagePackService;
use DomainException;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\DatabaseTestCase;
use Xpressengine\Database\DatabaseHandler;
use Xpressengine\Keygen\Keygen;
use Xpressengine\Migrations\TranslationMigration;
use Xpressengine\Translation\Loaders\LangFileLoader;
use Xpressengine\Translation\Loaders\LangURLLoader;
use Xpressengine\Translation\TransCache;
use Xpressengine\Translation\TransCachedDatabase;
use Xpressengine\Translation\Translator;

final class LanguagePackTest extends DatabaseTestCase
{
    private LanguagePackService $packs;

    private Translator $translator;

    private string $storage;

    #[Test]
    public function updates_and_removal_only_change_pack_defaults(): void
    {
        $this->translator->save('xe::title', 'fr', 'Titre personnalisé');
        $this->translator->save('xe::cancel', 'en', 'Cancel');
        $this->install([
            'xe::title' => 'Titre',
            'xe::save' => 'Sauver',
            'xe::cancel' => 'Annuler',
            'laravel::validation.required' => ':attribute est requis.',
        ]);
        $this->assertSame(['fr' => 'Français'], $this->packs->installed());
        $this->assertSame('Sauver', $this->translator->get('xe::save', [], 'fr'));
        $this->assertSame('Annuler', $this->translator->get('xe::cancel', [], 'fr'));
        $this->assertSame('Nom est requis.', $this->translator->get('laravel::validation.required', ['attribute' => 'Nom'], 'fr'));

        $this->translator->save('laravel::validation.required', 'fr', 'Obligatoire');
        $this->install([
            'xe::title' => 'Nom',
            'xe::save' => 'Enregistrer',
            'laravel::validation.required' => 'Requis',
        ]);
        $this->assertSame('Enregistrer', $this->translator->get('xe::save', [], 'fr'));
        $this->assertSame('Cancel', $this->translator->get('xe::cancel', [], 'fr'));
        $this->assertSame('Obligatoire', $this->translator->get('laravel::validation.required', [], 'fr'));

        $this->packs->remove('fr');
        $this->assertSame([], $this->packs->installed());
        $this->assertEqualsCanonicalizing(['Titre personnalisé', 'Obligatoire'], $this->db->table('translation')
            ->where('locale', 'fr')->pluck('value')->all());
    }

    #[Test]
    public function enabled_pack_cannot_be_deleted(): void
    {
        $this->install(['xe::save' => 'Sauver']);
        config(['xe.lang.locales' => ['en', 'fr']]);
        $this->expectException(DomainException::class);
        $this->packs->remove('fr');
    }

    #[Test]
    #[TestWith(['../fr', 'xe::save', 'Sauver'])]
    #[TestWith(['zh-TW', 'xe::save', 'Sauver'])]
    #[TestWith(['fr', 'user::title', 'Titre'])]
    #[TestWith(['fr', 'xe::save', '<script>alert(1)</script>'])]
    #[TestWith(['fr', 'xe::save', ['invalid']])]
    public function invalid_update_is_rejected_before_mutating_defaults(string $locale, string $key, mixed $value): void
    {
        $this->install(['xe::title' => 'Titre']);

        try {
            $this->install(['xe::title' => 'Nom', $key => $value], $locale);
            $this->fail('Invalid pack was accepted.');
        } catch (DomainException) {
            $this->assertSame(['fr' => 'Français'], $this->packs->installed());
            $this->assertSame(['Titre'], $this->db->table('translation')->pluck('value')->all());
        }
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->storage = sys_get_temp_dir().'/language-pack-'.bin2hex(random_bytes(8));
        $this->app->useStoragePath($this->storage);
        (new TranslationMigration)->install();
        $files = new Filesystem;
        $this->packs = new LanguagePackService($files);
        $connection = $this->app->make(DatabaseHandler::class)->connection();
        $this->translator = new Translator(
            ['locales' => ['en', 'fr'], 'fallback' => 'en', 'localeTexts' => []],
            new Keygen,
            new TransCache(new Repository(new ArrayStore), new TransCachedDatabase($connection)),
            new LangFileLoader($files),
            new LangURLLoader,
        );
        $this->app->instance(Translator::class, $this->translator);
    }

    protected function tearDown(): void
    {
        try {
            (new Filesystem)->deleteDirectory($this->storage);
        } finally {
            parent::tearDown();
        }
    }

    private function install(array $translations, string $locale = 'fr'): void
    {
        $this->packs->install(json_encode([
            'locale' => $locale,
            'name' => 'Français',
            'translations' => $translations,
        ], JSON_THROW_ON_ERROR));
    }
}
