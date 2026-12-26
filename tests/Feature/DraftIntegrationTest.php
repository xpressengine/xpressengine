<?php

/**
 * Class DraftIntegrationTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use App\Facades\XeDraft;
use RuntimeException;
use Tests\Support\ApplicationUserTestCase;
use Xpressengine\Draft\DraftEntity;

/**
 * Class DraftIntegrationTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class DraftIntegrationTest extends ApplicationUserTestCase
{
    public function test_guest_draft_writes_skip_content_validation(): void
    {
        XeDraft::shouldReceive('set', 'getAuto', 'put')->never();

        $this->postJson(route('draft.store', [], false))
            ->assertOk()
            ->assertJsonFragment(['draftId' => null]);

        $this->postJson(route('draft.setAuto', [], false))->assertOk();
    }

    public function test_autosave_validates_before_draft_lookup(): void
    {
        $this->actingAs($this->user());
        XeDraft::shouldReceive('getAuto', 'set', 'put')->never();

        $this->postJson(route('draft.setAuto', [], false))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['key', 'rep']);
    }

    public function test_autosave_omits_control_fields_on_update(): void
    {
        $this->actingAs($this->user());
        XeDraft::shouldReceive('getAuto')
            ->once()
            ->with('article')
            ->andReturn(new DraftEntity(['id' => 'draft']));

        XeDraft::shouldReceive('put')
            ->once()
            ->with('draft', 'Example', ['title' => 'Example']);

        $this->postJson(
            route('draft.setAuto', [], false),
            [
                'key' => 'article',
                'rep' => 'title',
                'title' => 'Example',
            ],
        )->assertOk();
    }

    public function test_draft_failures_hide_exception_details(): void
    {
        $this->actingAs($this->user());

        XeDraft::shouldReceive('set')
            ->once()
            ->andThrow(new RuntimeException('private database path'));

        $this->withoutExceptionHandling();

        ob_start();

        try {
            $this->postJson(
                route('draft.store', [], false),
                [
                    'key' => 'draft',
                    'rep' => 'title',
                    'title' => 'Example',
                ],
            );

            $this->fail('The storage failure must propagate to the exception handler.');
        } catch (RuntimeException $exception) {
            $this->assertSame('private database path', $exception->getMessage());
        } finally {
            $output = ob_get_clean();
        }

        $this->assertSame('', $output);
    }
}
