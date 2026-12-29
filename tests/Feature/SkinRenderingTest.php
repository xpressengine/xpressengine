<?php

/**
 * Class SkinRenderingTest
 *
 * @category    Tests
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use Illuminate\Database\Eloquent\Collection;
use InvalidArgumentException;
use Mockery;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Tests\Support\RenderingTestCase;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Media\MediaManager;
use Xpressengine\Skin\Actions\SkinSettingsAction;
use Xpressengine\Skin\Constructs\GenericSkin;
use Xpressengine\Skin\SkinEntity;
use Xpressengine\Skin\Stores\SkinInstanceStore;
use Xpressengine\Storage\Models\File;
use Xpressengine\Storage\Repositories\FileRepository;
use Xpressengine\Storage\Storage;

/**
 * Class SkinRenderingTest
 *
 * @category    Tests
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class SkinRenderingTest extends RenderingTestCase
{
    public function test_render_receives_normalized_config(): void
    {
        $skin = new class(['hero' => 'file-one']) extends GenericSkin
        {
            protected static $info = [
                'setting' => [
                    'hero' => [
                        '_type' => 'image',
                    ],
                ],
            ];

            protected function preview()
            {
                return $this->config['hero']['path'];
            }
        };

        $this->assertSame('/media/file-one', $skin->setView('preview')->render());
    }

    public function test_settings_manage_uploads_and_deletions(): void
    {
        $this->app['config']->set(
            'skin.storage',
            [
                'path' => 'skins',
                'disk' => 'local',
            ],
        );

        $old = new File;
        $old->setRawAttributes(['id' => 'old']);

        $new = new File;

        $new->setRawAttributes([
            'id' => 'new',
            'clientname' => 'document.txt',
            'mime' => 'text/plain',
        ]);

        $upload = new UploadedFile(__FILE__, 'document.txt', null, null, true);
        /** @var Storage&MockInterface $storage */
        $storage = Mockery::mock(Storage::class);
        /** @var FileRepository&MockInterface $repository */
        $repository = Mockery::mock(FileRepository::class);
        $repository->shouldReceive('fetchIn')
            ->with(['old'])
            ->once()
            ->andReturn(new Collection([$old]));
        $repository->shouldReceive('fetchIn')
            ->with(['new'])
            ->once()
            ->andReturn(new Collection([$new]));
        $this->app->instance(FileRepository::class, $repository);

        /** @var MediaManager&MockInterface $media */
        $media = Mockery::mock(MediaManager::class);
        $media->shouldReceive('is')
            ->with($new)
            ->andReturnFalse();
        $this->app->instance(MediaManager::class, $media);

        $storage->shouldReceive('delete')
            ->with($old)
            ->once();
        $storage->shouldReceive('delete')
            ->with($new)
            ->once();
        $storage->shouldReceive('upload')
            ->with(
                $upload,
                'skins/skin-config.1',
                null,
                'local',
            )
            ->once()
            ->andReturn($new);
        $this->app->instance(Storage::class, $storage);

        $config = [
            '_configId' => 'skin-config.1',
            'hero' => [
                'id' => 'old',
            ],
        ];

        /** @var ConfigManager&MockInterface $store */
        $store = Mockery::mock(ConfigManager::class);
        $store->shouldReceive('getPureVal')
            ->with('skins.configs.target.test', [])
            ->andReturnUsing(
                static function () use (&$config) {
                    return $config;
                },
            );
        $store->shouldReceive('setVal')
            ->twice()
            ->with('skins.configs.target.test', Mockery::type('array'))
            ->andReturnUsing(
                static function ($key, $value) use (&$config): void {
                    $config = $value;
                },
            );
        $this->app->instance(SkinInstanceStore::class, new SkinInstanceStore($store));

        $skin = new SkinEntity(
            new class extends GenericSkin
            {
                protected static $id = 'test';
            },
        );

        $action = $this->app->make(SkinSettingsAction::class);

        $skin->setting($skin->resolveSetting(['hero' => $upload]));
        $action->saveConfig('target', $skin);

        $this->assertSame(
            [
                'id' => 'new',
                'filename' => 'document.txt',
            ],
            $config['hero'],
        );

        $skin->setting($skin->resolveSetting(['hero' => '__delete_file__']));
        $action->saveConfig('target', $skin);

        $this->assertSame(
            [
                'hero' => null,
                '_configId' => 'skin-config.1',
            ],
            $config,
        );
    }

    public function test_invalid_storage_segment_blocks_upload(): void
    {
        /** @var ConfigManager&MockInterface $store */
        $store = Mockery::mock(ConfigManager::class);
        $store->shouldReceive('getPureVal')
            ->with('skins.configs.target.test', [])
            ->andReturn(['_configId' => 'valid']);
        $this->app->instance(SkinInstanceStore::class, new SkinInstanceStore($store));
        $this->app->instance(Storage::class, Mockery::mock(Storage::class));
        $this->app->instance(MediaManager::class, Mockery::mock(MediaManager::class));

        $skin = new SkinEntity(
            new class extends GenericSkin
            {
                protected static $id = 'test';
            },
        );

        $skin->setting([
            '_configId' => '../outside',
            'hero' => new UploadedFile(__FILE__, 'photo.png', null, null, true),
        ]);

        $this->expectException(InvalidArgumentException::class);

        $this->app->make(SkinSettingsAction::class)
            ->saveConfig('target', $skin);
    }
}
