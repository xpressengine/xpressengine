<?php

/**
 * Class SkinSettingsActionTest
 *
 * @category    Skin
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tests\Skin;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Database\Eloquent\Collection;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Media\MediaManager;
use Xpressengine\Skin\Actions\SkinSettingFileAction;
use Xpressengine\Skin\Actions\SkinSettingsAction;
use Xpressengine\Skin\SkinEntity;
use Xpressengine\Skin\Stores\SkinConfigStore;
use Xpressengine\Skin\Stores\SkinInstanceStore;
use Xpressengine\Storage\Models\File;
use Xpressengine\Storage\Repositories\FileRepository;
use Xpressengine\Storage\Storage;

/**
 * Class SkinSettingsActionTest
 *
 * @category    Skin
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SkinSettingsActionTest extends TestCase
{
    public function test_saves_uploaded_file_reference(): void
    {
        $configStore = $this->createMock(ConfigManager::class);
        $skinConfigStore = $this->skinConfigStore();
        $fileRepository = $this->createMock(FileRepository::class);
        $storage = $this->createMock(Storage::class);
        $mediaManager = $this->createMock(MediaManager::class);
        $uploadedFile = new UploadedFile(
            path: __FILE__,
            originalName: 'hero.png',
            mimeType: 'image/png',
            test: true,
        );

        $oldFile = new File();
        $storedFile = new File();

        $oldFile->id = 'old-file-id';

        $storedFile->id = 'new-file-id';
        $storedFile->clientname = 'hero.png';

        $configStore->expects($this->once())
            ->method('getPureVal')
            ->with('skins.configs.module/board.skin/test', [])
            ->willReturn([
                '_configId' => 'skin-config.1',
                'hero' => [
                    'id' => 'old-file-id',
                ],
            ]);

        $configStore->expects($this->once())
            ->method('setVal')
            ->with(
                'skins.configs.module/board.skin/test',
                [
                    '_configId' => 'skin-config.1',
                    'hero' => [
                        'id' => 'new-file-id',
                        'filename' => 'hero.png',
                    ],
                ],
            )
            ->willReturn(null);

        $fileRepository->expects($this->once())
            ->method('fetchIn')
            ->with(['old-file-id'])
            ->willReturn(new Collection([$oldFile]));

        $storage->expects($this->once())
            ->method('delete')
            ->with($oldFile)
            ->willReturn(true);

        $storage->expects($this->once())
            ->method('upload')
            ->with($uploadedFile, 'skins/skin-config.1', null, 'public')
            ->willReturn($storedFile);

        $mediaManager->expects($this->once())
            ->method('is')
            ->with($storedFile)
            ->willReturn(false);

        $skinEntity = new SkinEntity(new SkinSettingsActionTestSkin([
            '_configId' => 'skin-config.1',
            'hero' => $uploadedFile,
        ]));

        $this->action(
            $configStore,
            $skinConfigStore,
            $fileRepository,
            $storage,
            $mediaManager,
        )
            ->saveConfig(
                'module/board',
                $skinEntity,
            );

        $this->addToAssertionCount(1);
    }

    public function test_delete_marker_clears_config_and_bound_file(): void
    {
        $configStore = $this->createMock(ConfigManager::class);
        $skinConfigStore = $this->skinConfigStore();
        $fileRepository = $this->createMock(FileRepository::class);
        $storage = $this->createMock(Storage::class);
        $mediaManager = $this->createStub(MediaManager::class);
        $oldFile = new File();

        $oldFile->id = 'old-file-id';

        $configStore->expects($this->once())
            ->method('getPureVal')
            ->with('skins.configs.module/board.skin/test', [])
            ->willReturn([
                '_configId' => 'skin-config.1',
                'hero' => [
                    'id' => 'old-file-id',
                ],
            ]);

        $configStore->expects($this->once())
            ->method('setVal')
            ->with(
                'skins.configs.module/board.skin/test',
                [
                    'hero' => null,
                    '_configId' => 'skin-config.1',
                ],
            )
            ->willReturn(null);

        $fileRepository->expects($this->once())
            ->method('fetchIn')
            ->with(['old-file-id'])
            ->willReturn(new Collection([$oldFile]));

        $storage->expects($this->once())
            ->method('delete')
            ->with($oldFile)
            ->willReturn(true);

        $skinEntity = new SkinEntity(new SkinSettingsActionTestSkin([
            'hero' => '__delete_file__',
        ]));

        $this->action(
            $configStore,
            $skinConfigStore,
            $fileRepository,
            $storage,
            $mediaManager,
        )
            ->saveConfig(
                'module/board',
                $skinEntity,
            );

        $this->addToAssertionCount(1);
    }

    private function action(
        ConfigManager $configStore,
        SkinConfigStore $skinConfigStore,
        FileRepository $fileRepository,
        Storage $storage,
        MediaManager $mediaManager,
    ): SkinSettingsAction {
        return new SkinSettingsAction(
            new SkinInstanceStore($configStore),
            new SkinSettingFileAction(
                $skinConfigStore,
                $fileRepository,
                $storage,
                $mediaManager,
            ),
        );
    }

    private function skinConfigStore(): SkinConfigStore
    {
        $configRepository = $this->createStub(ConfigRepository::class);

        $configRepository->method('get')->willReturn([
            'defaultSkins' => [],
            'defaultSettingsSkins' => [],
            'storage' => [
                'disk' => 'public',
                'path' => 'skins/',
            ],
        ]);

        return new SkinConfigStore($configRepository);
    }
}

/**
 * Class SkinSettingsActionTestSkin
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Skin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SkinSettingsActionTestSkin extends \Xpressengine\Skin\Constructs\AbstractSkin
{
    protected static $id = 'skin/test';
}
