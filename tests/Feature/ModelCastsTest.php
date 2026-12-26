<?php

/**
 * Class ModelCastsTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;
use Xpressengine\Document\Models\Document;
use Xpressengine\Log\Models\Log;
use Xpressengine\Media\Models\Audio;
use Xpressengine\Media\Models\Media;
use Xpressengine\Media\Models\Meta\AudioMeta;
use Xpressengine\Media\Models\Meta\Meta;
use Xpressengine\Media\Models\Meta\VideoMeta;
use Xpressengine\Media\Models\Video;
use Xpressengine\Menu\Models\MenuItem;
use Xpressengine\User\Models\Term;
use Xpressengine\Widget\Models\WidgetBox;
use Xpressengine\Widget\Models\WidgetBoxHistory;
use Xpressengine\Widget\Presenters\BootstrapPresenter;

/**
 * Class ModelCastsTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ModelCastsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_document_flags_work_with_dynamic_fields(): void
    {
        $flags = [
            'status' => 30,
            'approved' => 10,
            'published' => 20,
            'display' => 0,
            'format' => 10,
        ];

        $document = new Document(
            array_map('strval', $flags) + [
                'user_id' => '',
                'writer' => 'XE',
                'certify_key' => '',
                'title' => 'Test',
                'content' => 'Text',
                'pure_content' => 'Text',
                'head' => (string) Str::uuid(),
                'reply' => '',
                'ipaddress' => '127.0.0.1',
            ],
        );

        $this->assertAttributes($document, $flags);

        $document->save();

        $saved = Document::query()
            ->select('*')
            ->selectRaw("'07' AS extra_score")
            ->withCasts(['extra_score' => 'integer'])
            ->findOrFail($document->id);

        $this->assertAttributes($saved, $flags + ['extra_score' => 7]);
    }

    public function test_numeric_menu_activation_boolean_term_flags(): void
    {
        $item = new MenuItem([
            'menu_id' => 'test',
            'title' => 'Menu',
            'url' => 'menu',
            'target' => '_self',
            'type' => 'link',
            'activated' => '0',
        ]);

        $item->id = Str::random(8);

        $this->assertRoundTrip($item, ['activated' => 0]);

        $term = new Term([
            'title' => 'Terms',
            'is_enabled' => '0',
            'is_require' => '1',
        ]);

        $this->assertRoundTrip(
            $term,
            [
                'is_enabled' => false,
                'is_require' => true,
            ],
        );
    }

    public function test_log_preserves_nested_request_data(): void
    {
        $fields = [
            'parameters' => [
                'page' => 2,
            ],
            'data' => [
                'tags' => [
                    '한글',
                ],
                'active' => false,
            ],
        ];

        $log = new Log(
            $fields + [
                'type' => 'test',
                'user_id' => '',
                'method' => 'POST',
                'url' => '/',
                'summary' => 'Test',
                'ipaddress' => '127.0.0.1',
            ],
        );

        $this->assertRoundTrip($log, $fields);
    }

    public function test_media_and_metadata_read_matching_structures(): void
    {
        $audio = [
            'audio' => [
                'channels' => 2,
                'codec' => 'aac',
            ],
        ];

        $video = $audio + [
            'video' => [
                'width' => 1_280,
                'height' => 720,
            ],
        ];

        $this->assertMediaRoundTrip(Audio::class, AudioMeta::class, $audio);
        $this->assertMediaRoundTrip(Video::class, VideoMeta::class, $video);
    }

    public function test_widget_history_is_site_scoped(): void
    {
        $id = (string) Str::uuid();

        $options = [
            'presenter' => BootstrapPresenter::class,
            'supportContainer' => false,
        ];

        foreach ([
            'first',
            'second',
        ] as $site) {
            $content = [
                [
                    'cols' => [],
                    'options' => [
                        'label' => $site,
                    ],
                ],
            ];

            $box = new WidgetBox(
                [
                    'id' => $id,
                    'options' => $options,
                    'content' => $content,
                ] + [
                    'site_key' => $site,
                    'title' => 'Test',
                ],
            );

            $box = $this->assertRoundTrip(
                $box,
                [
                    'content' => $content,
                    'options' => $options,
                ],
            );

            $box->update([
                'content' => [],
                'options' => $options + ['version' => $site],
            ]);
        }

        foreach ([
            'first',
            'second',
        ] as $site) {
            $box = WidgetBox::where('site_key', $site)->findOrFail($id);

            $this->assertAttributes(
                $box,
                [
                    'content' => [],
                    'options' => $options + ['version' => $site],
                ],
            );

            $history = WidgetBoxHistory::whereWidgetbox($box)->sole();

            $this->assertIsInt($history->id);

            $this->assertAttributes(
                $history,
                [
                    'content' => [
                        [
                            'cols' => [],
                            'options' => [
                                'label' => $site,
                            ],
                        ],
                    ],
                    'options' => $options,
                    'site_key' => $site,
                ],
            );
        }
    }

    /**
     * @param class-string<Media> $media
     * @param class-string<Meta> $meta
     */
    private function assertMediaRoundTrip(string $media, string $meta, array $fields): void
    {
        $metadata = new $meta(
            $fields + [
                'playtime' => 60,
                'bitrate' => 128,
            ],
        );

        $metadata->file_id = (string) Str::uuid();

        $saved = $this->assertRoundTrip($metadata, $fields);

        $this->assertIsInt($saved->id);

        $file = (new $media())->newFromBuilder($saved->getAttributes());
        $file->setVisible(array_keys($fields));

        $this->assertAttributes($file, $fields);
    }

    private function assertRoundTrip(Model $model, array $fields): Model
    {
        $this->assertAttributes($model, $fields);

        $model->save();
        $saved = $model->fresh();

        $this->assertAttributes($saved, $fields);

        return $saved;
    }

    private function assertAttributes(Model $model, array $fields): void
    {
        $json = json_decode(
            $model->toJson(),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        foreach ($fields as $name => $value) {
            $this->assertSame($value, $model->getAttribute($name));
            $this->assertSame($value, $json[$name]);
        }
    }
}
