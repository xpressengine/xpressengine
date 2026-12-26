<?php

/**
 * Class PluginEntityTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Plugin;

use Illuminate\Filesystem\Filesystem;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Xpressengine\Plugin\PluginEntity;
use Xpressengine\Tests\Plugin\Sample\PluginSample;

/**
 * Class PluginEntityTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Plugin
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PluginEntityTest extends \PHPUnit\Framework\TestCase
{
    use MockeryPHPUnitIntegration;

    private function makeEntity(): PluginEntity
    {
        return new PluginEntity(
            'plugin_sample',
            __DIR__.'/plugins/plugin_sample/plugin.php',
            '\Xpressengine\Tests\Plugin\Sample\PluginSample',
            $this->getMetaData(),
        );
    }

    public function test_returns_the_plugin_id()
    {
        $entity = $this->makeEntity();

        $this->assertEquals('plugin_sample', $entity->getId());
    }

    public function test_get_class()
    {
        $entity = $this->makeEntity();

        $this->assertEquals(
            '\Xpressengine\Tests\Plugin\Sample\PluginSample',
            $entity->getClass(),
        );
    }

    public function test_get_plugin_object()
    {
        $entity = $this->makeEntity();
        $plugin = $entity->getObject();

        $this->assertInstanceOf('\Xpressengine\Tests\Plugin\Sample\PluginSample', $plugin);

        Mockery::mock(
            'alias:Component',
            '\Xpressengine\Plugin\ComponentInterface',
            [
                'setId' => null,
                'setComponentInfo' => null,
            ],
        );

        return $plugin;
    }

    public function test_composer_files_run_once_across_copies(): void
    {
        $files = new Filesystem();
        $suffix = bin2hex(random_bytes(8));
        $root = sys_get_temp_dir().'/xe-plugin-autoload-'.$suffix;
        $package = 'example/plugin-'.$suffix;
        $loadedId = hash('md5', $package.':helpers.php');
        $fallbackId = hash('md5', $package.':new.php');
        $fixture = __DIR__.'/plugins/plugin_sample/plugin.php';
        $entry = '<?php require_once '.var_export($fixture, true).';';

        $manifest = [
            'name' => $package,
            'autoload' => [
                'files' => [
                    'helpers.php',
                    'new.php',
                ],
            ],
        ];

        try {
            foreach (['installed', 'active'] as $copy) {
                $directory = $root.'/'.$copy;
                $files->ensureDirectoryExists($directory);
                $files->put($directory.'/plugin.php', $entry);
                $files->put(
                    $directory.'/composer.json',
                    json_encode($manifest, JSON_THROW_ON_ERROR),
                );

                foreach ($manifest['autoload']['files'] as $file) {
                    $record = pathinfo($file, PATHINFO_FILENAME).':'.$copy."\n";
                    $loader = '<?php file_put_contents(__DIR__."/../loads", '.var_export(
                        $record,
                        true,
                    ).', FILE_APPEND);';

                    $files->put($directory.'/'.$file, $loader);
                }
            }

            // Composer's generated bootstrap loads the installed file before XE activates the plugin.
            $GLOBALS['__composer_autoload_files'][$loadedId] = true;

            require $root.'/installed/helpers.php';

            (new PluginEntity(
                'sample',
                $root.'/active/plugin.php',
                PluginSample::class,
                [],
            ))->getObject();

            (new PluginEntity(
                'sample',
                $root.'/installed/plugin.php',
                PluginSample::class,
                [],
            ))->getObject();

            self::assertSame("helpers:installed\nnew:active\n", $files->get($root.'/loads'));
        } finally {
            unset(
                $GLOBALS['__composer_autoload_files'][$loadedId],
                $GLOBALS['__composer_autoload_files'][$fallbackId],
            );

            $files->deleteDirectory($root);
        }
    }

    public function test_check_update()
    {
        $entity = $this->makeEntity();
        $entity->setInstalledVersion('2.0.0');

        $this->assertFalse($entity->checkUpdate());
    }

    public function test_to_array()
    {
        $entity = $this->makeEntity();
        $entity->setStatus(\Xpressengine\Plugin\PluginHandler::STATUS_ACTIVATED);

        $this->assertSame(
            [
                'id' => 'plugin_sample',
                'path' => __DIR__.'/plugins/plugin_sample/plugin.php',
                'class' => '\Xpressengine\Tests\Plugin\Sample\PluginSample',
                'status' => \Xpressengine\Plugin\PluginHandler::STATUS_ACTIVATED,
                'metaData' => $this->getMetaData(),
            ],
            $entity->toArray(),
        );
    }

    public function test_get_meta_data()
    {
        $entity = $this->makeEntity();

        $this->assertSame($this->getMetaData(), $entity->getMetaData());
        $this->assertSame('2.0.1', $entity->getMetaData('version'));
        $this->assertSame('title', $entity->getMetaData('extra.xpressengine.title'));
        $this->assertNull($entity->getMetaData('extra.xpressengine.missing'));
    }

    public function test_get_component_list()
    {
        $entity = $this->makeEntity();
        $expected = $this->getMetaData()['extra']['xpressengine']['component'];

        $this->assertSame($expected, $entity->getComponentList());

        $this->assertSame(
            [
                'module/board' => $expected['module/board'],
                'module/xe_forum' => $expected['module/xe_forum'],
            ],
            $entity->getComponentList('module'),
        );
    }

    public function test_getters()
    {
        $entity = $this->makeEntity();
        $metadata = $this->getMetaData();

        $this->assertSame('title', $entity->getTitle());
        $this->assertSame('sample plugin.', $entity->getDescription());
        $this->assertSame($metadata['support'], $entity->getSupport());
        $this->assertSame('xe/plugin_sample', $entity->getName());
        $this->assertSame(['xpressengine', 'board'], $entity->getKeywords());
        $this->assertSame($metadata['authors'], $entity->getAuthors());
        $this->assertSame('LGPL-2.0', $entity->getLicense());
    }

    private function getMetaData()
    {
        return json_decode(
            '{
                      "name": "xe/plugin_sample",
                      "description": "sample plugin.",
                      "keywords": [
                        "xpressengine",
                        "board"
                      ],
                      "version": "2.0.1",
                      "support": {
                        "email": "contact@xpressengine.com",
                        "issues": "http://myproject.com/issues",
                        "forum": "http://myproject.com/forum",
                        "wiki": "http://myproject.com/wiki",
                        "irc": "http://myproject.com/irc",
                        "source": "http://myproject.com/source/"
                      },
                      "authors": [
                        {
                          "name": "xe",
                          "email": "contact@xpressengine.com",
                          "homepage": "https://xpressengine.io",
                          "role": "Developer"
                        }
                      ],
                      "license": "LGPL-2.0",
                      "type": "xpressengine-plugin",
                      "extra": {
                        "xpressengine": {
                          "title": "title",
                          "component": {
                            "module/board": {
                              "class": "XE\\\PluginA\\\Modules\\\Board",
                              "name": "게시판",
                              "description": "게시판입니다."
                            },
                            "module/board/sortingType/default": {
                              "class": "XE\\\PluginA\\\Modules\\\Board\\\SortType",
                              "name": "게시판 기본정렬타입",
                              "description": "게시판의 기본 정렬타입입니다."
                            },
                            "module/board/skin/default": {
                              "class": "XE\\\PluginA\\\Modules\\\Board\\\Skins\\\Base",
                              "name": "게시판 기본스킨",
                              "description": "게시판 기본스킨입니다."
                            },
                            "module/xe_forum": {
                              "class": "XE\\\PluginA\\\Modules\\\Forum",
                              "name": "포럼",
                              "description": "포럼입니다."
                            },
                            "module/forum/skin/sketchbook": {
                              "class": "XE\\\PluginA\\\Modules\\\Forum\\\Skins\\\Sketchbook",
                              "name": "포럼용 스캐치북스킨",
                              "description": "포럼용 스캐치북스킨입니다."
                            },
                            "uiobject/phone": {
                              "class": "XE\\\PluginA\\\UIObjects\\\BoardInfo",
                              "name": "전화번호 UI오브젝트",
                              "description": "게시판정보 UI오브젝트입니다."
                            },
                            "fieldType/phone": {
                              "class": "XE\\\PluginA\\\UIObjects\\\BoardInfo",
                              "name": "전화번호 UI오브젝트",
                              "description": "게시판정보 UI오브젝트입니다."
                            },
                            "widget/content/skin/sketchbookBase": {
                              "class": "XE\\\PluginA\\\Widgets\\\Kboard",
                              "name": "kboard",
                              "description": "kboard 게시판 모듈"
                            }
                          }
                        }
                      },
                      "autoload": {
                        "psr-4": {
                          "XE\\\Kboard\\\": "plugins/kboard"
                        },
                        "files": [
                          "core/src/Xpressengine/Interception/helpers.php"
                        ]
                      },
                      "repositories": [
                        {
                          "type": "composer",
                          "url": "http://packagist.test4.xehub.kr"
                        }
                      ],
                      "require": {
                        "xe3/ncenter": "*"
                      }
                    }',
            true,
        );
    }
}
