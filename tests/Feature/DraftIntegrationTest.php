<?php

/**
 * Class DraftIntegrationTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use App\Facades\XeDraft;
use App\Http\Controllers\DraftController;
use RuntimeException;
use Tests\Support\ApplicationUserTestCase;
use Xpressengine\Http\Request;

final class DraftIntegrationTest extends ApplicationUserTestCase
{
    public function test_draft_failures_hide_exception_details(): void
    {
        $this->actingAs($this->user());

        XeDraft::shouldReceive('set')
            ->once()
            ->andThrow(new RuntimeException('private database path'));

        $request = Request::create('/', 'POST', [
            'key' => 'draft',
            'rep' => 'title',
            'title' => 'Example',
        ]);

        ob_start();

        try {
            (new DraftController)->store($request);

            $this->fail('The storage failure must propagate to the exception handler.');
        } catch (RuntimeException $exception) {
            $this->assertSame('private database path', $exception->getMessage());
        } finally {
            $output = ob_get_clean();
        }

        $this->assertSame('', $output);
    }
}
