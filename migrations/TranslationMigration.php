<?php

/**
 * Class TranslationMigration
 *
 * @category    Migrations
 * @package     Xpressengine\Migrations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Migrations;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Xpressengine\Support\Migration;
use Xpressengine\Translation\LangData;
use Xpressengine\Translation\Loaders\LangFileLoader;
use Xpressengine\Translation\Translator;

/**
 * Class TranslationMigration
 *
 * @category    Migrations
 * @package     Xpressengine\Migrations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class TranslationMigration extends Migration
{
    public function install(): void
    {
        $this->createTranslation();
    }

    public function init(): void
    {
        $this->loadTranslationSources();
    }

    public function checkUpdated($installedVersion = null): bool
    {
        $translator = app(Translator::class);
        $path = app()->langPath();

        return $this->hasAllLines('xe', app(LangFileLoader::class)->load($path.'/common.php'))
            && $this->hasAllLines($translator->getLaravelNamespace(), $translator->loadLaravel($path));
    }

    public function update($installedVersion = null): void
    {
        $this->loadTranslationSources();
    }

    private function createTranslation(): void
    {
        if (Schema::hasTable('translation')) {
            return;
        }

        Schema::create(
            table: 'translation',
            callback: function (Blueprint $blueprint): void {
                $blueprint->engine = 'InnoDB';

                $blueprint->increments('id')
                    ->comment('ID');

                $blueprint->string('namespace', 50)
                    ->index()
                    ->comment('item namespace. XE Core use [xe] and plugin use plugin name as like [board], [page].');

                $blueprint->string('item', 100)
                    ->index()
                    ->comment('item key. A string that can understand meaning when read by a person.');

                $blueprint->string('locale', 6)
                    ->index()
                    ->comment('language locale code. ko:korean/en:english');

                $blueprint->text('value')
                    ->comment('display string');

                $blueprint->boolean('multiline')
                    ->default(false)
                    ->comment('multiple lines support. Set to 1 if use multiple lines to display string value.');

                $blueprint->unique([
                    'namespace',
                    'item',
                    'locale',
                ]);
            },
        );
    }

    private function hasAllLines(string $namespace, LangData $source): bool
    {
        // A customized value is already installed. Only missing item/locale pairs need importing.
        $missing = [];
        $source->each(static function ($item, $locale, $value) use (&$missing): void {
            if (is_string($value)) {
                $missing[trim($item)][trim($locale)] = true;
            }
        });

        foreach (DB::table('translation')->useWritePdo()->where('namespace', $namespace)->select('item', 'locale')->cursor() as $line) {
            unset($missing[$line->item][$line->locale]);

            if (empty($missing[$line->item])) {
                unset($missing[$line->item]);
            }
        }

        return $missing === [];
    }

    private function loadTranslationSources(): void
    {
        app(Translator::class)->putFromLangDataSource(
            'xe',
            app()->langPath().'/common.php',
        );

        app(Translator::class)->importLaravel(
            app()->langPath(),
        );
    }
}
