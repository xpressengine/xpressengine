<?php

/**
 * Class FormRenderingTest
 *
 * @category    Tests
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use App\UIObjects\Form\Form;
use App\UIObjects\Form\FormColorpicker;
use App\UIObjects\Form\FormEditor;
use App\UIObjects\Form\FormFeedback;
use App\UIObjects\Form\FormFile;
use App\UIObjects\Form\FormImage;
use App\UIObjects\Form\FormInputHidden;
use App\UIObjects\Form\FormMediaLibraryImage;
use App\UIObjects\Form\FormPassword;
use App\UIObjects\Form\FormScriptEditor;
use App\UIObjects\Form\FormText;
use DOMDocument;
use DOMElement;
use DOMNodeList;
use DOMXPath;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Routing\UrlGenerator as UrlGeneratorContract;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Mockery;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use ReflectionMethod;
use Symfony\Component\Process\Process;
use Tests\Support\RenderingTestCase;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Editor\Components\Textarea;
use Xpressengine\Editor\EditorHandler;
use Xpressengine\Editor\Providers\EditorBindServiceProvider;
use Xpressengine\Http\Request as HttpRequest;
use Xpressengine\Interception\InterceptionHandler;
use Xpressengine\Media\MediaManager;
use Xpressengine\Media\Models\Image;
use Xpressengine\Media\Repositories\ImageRepository;
use Xpressengine\Permission\PermissionHandler;
use Xpressengine\Permission\Repositories\Concerns\PermissionRepository;
use Xpressengine\Plugin\PluginRegister;
use Xpressengine\Presenter\Html\FrontendHandler;
use Xpressengine\Skin\SkinHandler;
use Xpressengine\Storage\Models\File;
use Xpressengine\Storage\Repositories\FileRepository;
use Xpressengine\Storage\Stores\FilesystemConfigStore;
use Xpressengine\Storage\Support\UrlMaker;
use Xpressengine\UIObject\Exceptions\UnexpectedUIObjectException;
use Xpressengine\UIObject\Stores\UIObjectAliasStore;
use Xpressengine\UIObject\Stores\UIObjectComponentStore;
use Xpressengine\UIObject\UIObjectFactory;
use Xpressengine\UIObject\UIObjectHandler;

/**
 * Class FormRenderingTest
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
final class FormRenderingTest extends RenderingTestCase
{
    public function test_text_and_password_preserve_browser_values(): void
    {
        foreach ([
            FormText::class,
            FormPassword::class,
        ] as $class) {
            $value = 'A&B "quoted" <unsafe>';
            $html = (string) (new $class([
                'name' => 'title',
                'value' => $value,
                'title' => 'x" onfocus="unsafe',
            ]))->render();

            $document = new DOMDocument;
            $document->loadHTML($html);
            $input = $document->getElementsByTagName('input')->item(0);

            $this->assertSame($value, $input->getAttribute('value'));
            $this->assertFalse($input->hasAttribute('onfocus'));
        }
    }

    public function test_local_handler_uses_own_nested_aliases(): void
    {
        /** @var PluginRegister&MockInterface $register */
        $register = Mockery::mock(PluginRegister::class);
        $register->shouldReceive('get')
            ->with(Form::getId())
            ->andReturn(Form::class);
        $register->shouldReceive('get')
            ->with(FormPassword::getId())
            ->andReturn(FormPassword::class);

        $aliases = new UIObjectAliasStore([
            'form' => Form::getId(),
            'formText' => FormPassword::getId(),
        ]);

        $components = new UIObjectComponentStore($register);
        $scope = new Container;
        $handler = new UIObjectHandler(
            $aliases,
            $components,
            new UIObjectFactory(
                $aliases,
                $components,
                $scope,
            ),
        );

        $scope->instance(UIObjectHandler::class, $handler);

        $form = $handler->create(
            Form::getId(),
            [
                'inputs' => [
                    'secret' => [
                        '_type' => 'text',
                    ],
                ],
                'value' => [
                    'secret' => 'local-value',
                ],
            ],
        );

        $document = new DOMDocument;
        $document->loadHTML((string) $form->render());
        /** @var DOMElement $input */
        $input = (new DOMXPath($document))->query('//input[@name="secret"]')
            ->item(0);

        self::assertSame('password', $input->getAttribute('type'));
        self::assertSame('local-value', $input->getAttribute('value'));
    }

    public function test_form_normalization_preserves_rendered_fields(): void
    {
        $form = $this->app[UIObjectHandler::class]->create(
            'form',
            [
                'fields' => [
                    [
                        'name' => 'title',
                        '_type' => 'text',
                    ],
                    [
                        'section' => 'Files',
                        'fields' => [
                            'attachment' => [
                                '_type' => 'file',
                            ],
                        ],
                    ],
                    [
                        'section' => 'Empty',
                        'fields' => null,
                    ],
                ],
                'value' => [
                    'title' => 'Original',
                    'attachment' => $this->file,
                ],
            ],
        );

        $form->toNormalizeValues([
            'title' => 'Submitted',
            'attachment' => null,
        ]);

        self::assertSame('file-one', $form->toNormalizeValues()['attachment']['id']);

        $document = $this->document($form->render());
        /** @var DOMElement $title */
        $title = (new DOMXPath($document))->query('//input[@name="title"]')
            ->item(0);

        self::assertSame('Original', $title->getAttribute('value'));
    }

    public function test_file_normalization_and_legacy_uio_html(): void
    {
        $form = $this->app[UIObjectHandler::class]->create(
            'form',
            [
                'inputs' => [
                    [
                        'fields' => [
                            'hero[image]' => [
                                '_type' => 'image',
                            ],
                        ],
                    ],
                    'attachment' => [
                        '_type' => 'file',
                    ],
                    'attachments' => [
                        '_type' => 'file',
                    ],
                    'gallery' => [
                        '_type' => 'medialibraryImage',
                    ],
                ],
                'value' => [
                    'hero' => [
                        'image' => 'file-one',
                    ],
                    'attachment' => $this->file,
                    'attachments' => [
                        $this->file,
                        'file-one',
                    ],
                    'gallery' => $this->file,
                ],
            ],
        );

        $values = $form->toNormalizeValues();

        $this->assertSame('file-one', $values['hero']['image']['id']);
        $this->assertSame('/media/file-one', $values['hero']['image']['path']);
        $this->assertSame('A&B "one".png', $values['attachment']['filename']);
        $this->assertSame(
            'http://render.test/files/file-one?a=1&b=2',
            $values['attachment']['url'],
        );

        $this->assertSame(
            [
                $values['attachment'],
                $values['attachment'],
            ],
            $values['attachments'],
        );

        $this->assertSame(
            [
                [
                    'file_id' => 'file-one',
                    'mime' => 'image/png',
                    'preview' => '/media/file-one',
                ],
            ],
            $values['gallery'],
        );

        $this->assertInstanceOf(HtmlString::class, uio(
            'formText',
            [
                'name' => 'title',
                'value' => 'A&B',
            ],
        ));
    }

    public function test_gallery_keeps_an_unsupported_file_with_a_default_preview(): void
    {
        $this->file->setAttribute('mime', 'application/pdf');

        $gallery = new FormMediaLibraryImage(['files' => [$this->file]]);

        self::assertSame([
            [
                'file_id' => 'file-one',
                'mime' => 'application/pdf',
                'preview' => 'http://render.test/assets/core/media_library/img/icon-file.png',
            ],
        ], $gallery->toNormalizeValue());
    }

    public function test_file_and_image_previews_are_escaped(): void
    {
        $file = $this->document((string) (new FormFile([
            'name' => 'attachment',
            'file' => $this->file,
        ]))->render());

        $this->assertStringContainsString('A&B "one".png', $file->textContent);

        $image = $this->document((string) (new FormImage([
            'name' => 'hero',
            'value' => $this->file,
            'keepValue' => true,
        ]))->render());

        $this->assertSame(
            'http://render.test/media/file-one',
            $image->getElementsByTagName('img')->item(0)->getAttribute('src'),
        );

        /** @var DOMElement $hidden */
        $hidden = (new DOMXPath($image))->query('//input[@type="hidden"]')
            ->item(0);

        $this->assertSame('hero', $hidden->getAttribute('name'));
        $this->assertSame('file-one', $hidden->getAttribute('value'));
    }

    public function test_image_preview_distinguishes_storage_directories_from_explicit_paths(): void
    {
        $this->file->setAttribute('path', 'public/uploads/ab/cd');

        foreach ([
            '/media/file-one' => $this->file,
            '/preview/cover.png' => ['id' => 'file-one', 'path' => '/preview/cover.png'],
        ] as $path => $value) {
            $image = new FormImage(['name' => 'hero', 'value' => $value]);
            $document = $this->document($image->render());

            $this->assertSame(
                'http://render.test'.$path,
                $document->getElementsByTagName('img')->item(0)->getAttribute('src'),
            );
            $this->assertSame($path, $image->toNormalizeValue()['path']);
        }
    }

    public function test_factories_keep_values_and_check_components(): void
    {
        $field = FormFeedback::make([
            'name' => 'review.score',
            'value' => 3.5,
            'step' => 0.5,
        ]);

        $document = $this->document((string) $field->render());
        $input = $document->getElementsByTagName('input')->item(0);

        $this->assertSame('review[score]', $input->getAttribute('name'));
        $this->assertSame('3.5', $input->getAttribute('value'));
        $this->assertSame(
            '0.5',
            $document
                ->getElementsByTagName('star-rating')
                ->item(0)
                ->getAttribute(':increment'),
        );

        $color = FormColorpicker::make([
            'name' => 'accent',
            'value' => '#123456',
        ]);

        $document = $this->document((string) $color->render());

        $this->assertSame(
            '#123456',
            $document->getElementsByTagName('input')->item(0)->getAttribute('value'),
        );

        $code = '</textarea><script>unsafe()</script>&"quoted"';
        $script = FormScriptEditor::make(['value' => $code]);
        $document = $this->document((string) $script->render());

        $this->assertSame(
            $code,
            trim($document->getElementsByTagName('textarea')->item(0)->textContent),
        );
        $this->assertSame(1, $document->getElementsByTagName('script')->length);

        /** @var PluginRegister&MockInterface $register */
        $register = Mockery::mock(PluginRegister::class);
        $register->shouldReceive('get')
            ->with(FormEditor::getId())
            ->andReturn(FormText::class);

        $aliases = new UIObjectAliasStore;
        $components = new UIObjectComponentStore($register);

        $this->app->instance(UIObjectHandler::class, new UIObjectHandler(
            $aliases,
            $components,
            new UIObjectFactory($aliases, $components, $this->app),
        ));

        $this->expectException(UnexpectedUIObjectException::class);

        FormEditor::make([
            'name' => 'body',
            'value' => 'content',
        ]);
    }

    public function test_hidden_and_visible_nested_values_match(): void
    {
        $values = [];

        foreach ([
            FormText::class,
            FormInputHidden::class,
        ] as $class) {
            $document = $this->document((string) (new $class([
                'name' => 'settings.palette.accent',
                'value' => 'A&B "quoted"',
            ]))->render());

            $input = $document->getElementsByTagName('input')->item(0);

            parse_str(
                urlencode($input->getAttribute('name')).'='.urlencode(
                    $input->getAttribute('value'),
                ),
                $submitted,
            );

            $values[] = $submitted;
        }

        $this->assertSame(
            [
                'settings' => [
                    'palette' => [
                        'accent' => 'A&B "quoted"',
                    ],
                ],
            ],
            $values[0],
        );

        $this->assertSame($values[0], $values[1]);
    }

    public function test_editor_escapes_attributes_and_keeps_values(): void
    {
        $editor = new Textarea(
            Mockery::mock(EditorHandler::class),
            $this->app['url'],
            Mockery::mock(Gate::class),
            Mockery::mock(SkinHandler::class),
            $this->app['events'],
            $this->app[FrontendHandler::class],
            'example',
        );

        $name = 'body" autofocus="unsafe';
        $id = 'A&B "quoted"';
        $title = "quoted' onfocus='unsafe";

        $editor->setArguments([
            'contentDomName' => $name,
            'contentDomId' => $id,
            'contentDomOptions' => [
                'title' => $title,
                'required' => false,
            ],
            'content' => '</textarea><script>unsafe</script>',
        ]);

        $html = (new ReflectionMethod($editor, 'getContentHtml'))->invoke($editor);
        $document = $this->document($html);
        $textarea = $document->getElementsByTagName('textarea')->item(0);

        $this->assertSame($name, $textarea->getAttribute('name'));
        $this->assertSame($id, $textarea->getAttribute('id'));
        $this->assertSame($title, $textarea->getAttribute('title'));
        $this->assertFalse($textarea->hasAttribute('autofocus'));
        $this->assertFalse($textarea->hasAttribute('onfocus'));
        $this->assertFalse($textarea->hasAttribute('required'));
        $this->assertSame('</textarea><script>unsafe</script>', $textarea->textContent);
        $this->assertSame(0, $document->getElementsByTagName('script')->length);
    }

    public function test_ajax_files_keep_ids_and_options(): void
    {
        $html = (string) (new FormFile([
            'ajax' => true,
            'multiple' => true,
            'name' => 'uploads',
            'value' => [
                'file-one',
                'file-two',
            ],
        ]))->render();

        $document = $this->document($html);
        $xpath = new DOMXPath($document);
        /** @var DOMElement $input */
        $input = $xpath->query('//input[@type="file"]')->item(0);

        $this->assertTrue($input->hasAttribute('multiple'));
        $this->assertFalse($input->hasAttribute('name'));

        /** @var DOMNodeList<DOMElement> $ids */
        $ids = $xpath->query('//input[@type="hidden"]');

        $this->assertSame('uploads[]', $ids->item(0)->getAttribute('name'));
        $this->assertSame('file-one', $ids->item(0)->getAttribute('value'));
        $this->assertSame('file-two', $ids->item(1)->getAttribute('value'));

        $nativeHtml = (string) (new FormFile(['name' => 'uploads[]']))->render();
        $singleHtml = (string) (new FormFile([
            'name' => 'upload',
            'ajax' => true,
        ]))->render();

        $process = new Process([
            'node',
            dirname(__DIR__, 2).'/core/tests/UIObject/fixtures/file-control.cjs',
        ]);

        $imageHtml = (string) (new FormImage([
            'name' => 'hero',
            'value' => $this->file,
            'keepValue' => true,
        ]))->render();

        $process->setInput(json_encode(
            [
                'ajax' => $html,
                'single' => $singleHtml,
                'native' => $nativeHtml,
                'image' => $imageHtml,
            ],
            JSON_THROW_ON_ERROR,
        ));

        $process->setTimeout(5);
        $process->mustRun();

        $this->assertStringContainsString(
            'native drop synchronization passed',
            $process->getOutput(),
        );

        $native = $this->document($nativeHtml);

        $this->assertSame(
            'uploads[]',
            $native->getElementsByTagName('input')->item(0)->getAttribute('name'),
        );
        $this->assertTrue(
            $native->getElementsByTagName('input')->item(0)->hasAttribute('multiple'),
        );
    }

    public static function attachmentDevices(): array
    {
        return [
            [
                false,
                'medium',
            ],
            [
                true,
                'small',
            ],
        ];
    }

    #[DataProvider('attachmentDevices')]
    public function test_thumbnail_urls_leave_attachments_clean(
        bool $mobile,
        string $expected,
    ): void {
        $original = new Image;

        $original->setRawAttributes(
            [
                'id' => 'original',
                'mime' => 'image/png',
            ],
            true,
        );

        $original->setRelation('meta', null);

        $small = new Image;
        $small->setRawAttributes(['id' => 'small'], true);
        $smallMeta = new class extends Model
        {
        };

        $smallMeta->setRawAttributes([
            'code' => 'S',
            'type' => 'spill',
        ]);

        $small->setRelation('meta', $smallMeta);

        $medium = new Image;
        $medium->setRawAttributes(['id' => 'medium'], true);
        $mediumMeta = new class extends Model
        {
        };

        $mediumMeta->setRawAttributes([
            'code' => 'M',
            'type' => 'spill',
        ]);

        $medium->setRelation('meta', $mediumMeta);

        $ordinary = new File;

        $ordinary->setRawAttributes(
            [
                'id' => 'ordinary',
                'mime' => 'text/plain',
            ],
            true,
        );

        /** @var UrlGeneratorContract&MockInterface $urls */
        $urls = Mockery::mock(UrlGeneratorContract::class);
        $urls->shouldReceive('route')
            ->andReturnUsing(static fn (string $name, array $params) => 'https://media.test/'.$params['id']);
        File::setUrlMaker(new UrlMaker($urls, new FilesystemConfigStore(new Repository([]))));

        $this->assertSame('https://media.test/original', $original->url);

        /** @var FileRepository&MockInterface $repository */
        $repository = Mockery::mock(FileRepository::class);

        foreach ([$this->file, $ordinary] as $attachment) {
            $attachment->setAttribute('attachment_editor', 'body')->syncOriginalAttribute('attachment_editor');
        }
        $repository->shouldReceive('fetchAttachmentLinks')
            ->with('content-id')
            ->once()
            ->andReturn(new Collection([
                $this->file,
                $ordinary,
            ]));

        /** @var MediaManager&MockInterface $media */
        $media = Mockery::mock(MediaManager::class);
        $media->shouldReceive('is')
            ->with($this->file)
            ->andReturn(true);
        $media->shouldReceive('is')
            ->with($ordinary)
            ->andReturn(false);
        $media->shouldReceive('make')
            ->with($this->file)
            ->andReturn($original);

        /** @var ImageRepository&MockInterface $images */
        $images = Mockery::mock(ImageRepository::class);
        $images->shouldReceive('getThumbnail')
            ->with($original, 'spill', $mobile ? 'S' : 'M')
            ->once()
            ->andReturn($mobile ? $small : $medium);

        $request = HttpRequest::create('http://render.test/');
        $request->setMobileResolver(static fn ($request, bool $byAgent) => $byAgent ? $mobile : ! $mobile);
        $this->app->instance('request', $request);
        $this->app->instance(HttpRequest::class, $request);
        $this->app->instance(FileRepository::class, $repository);
        $this->app->instance(ImageRepository::class, $images);
        $this->app->instance(MediaManager::class, $media);
        $this->app->instance(PluginRegister::class, Mockery::mock(PluginRegister::class));
        $this->app->instance(ConfigManager::class, Mockery::mock(ConfigManager::class));
        $this->app
            ->instance(
                PermissionHandler::class,
                new PermissionHandler(Mockery::mock(PermissionRepository::class)),
            );

        /** @var InterceptionHandler&MockInterface $interception */
        $interception = Mockery::mock(InterceptionHandler::class);
        $interception->shouldReceive('proxy')
            ->with(EditorHandler::class, 'XeEditor')
            ->andReturn(EditorHandler::class);
        $this->app->instance(InterceptionHandler::class, $interception);
        $this->app['config']->set('xe.editor.default', Textarea::getId());
        (new EditorBindServiceProvider($this->app))->register();

        $editor = $this->app->make('xe.editor');
        $files = $editor->getFiles('content-id');

        $this->assertSame($this->file, $files[0]);
        $this->assertSame('https://media.test/'.$expected, $files[0]->toArray()['url']);
        $this->assertSame('https://media.test/file-one', $files[0]->url());
        $this->assertNull($files[1]->toArray()['url']);
        $this->assertSame('https://media.test/ordinary', $files[1]->url());
        $this->assertSame([], $files[0]->getDirty());
        $this->assertSame([], $files[1]->getDirty());

        $files[0]->setAttribute('url', null)->syncOriginalAttribute('url');

        $this->assertNull($files[0]->url);
        $this->assertSame([], $files[0]->getDirty());

        $files[0]->clientname = 'updated.png';
        $files[1]->clientname = 'updated.txt';

        $this->assertSame(['clientname' => 'updated.png'], $files[0]->getDirty());
        $this->assertSame(['clientname' => 'updated.txt'], $files[1]->getDirty());
    }
}
