<?php

/**
 * Class PermissionFacadeTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use App\Facades\XePermission;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;
use Xpressengine\Permission\Grant;

/**
 * Class PermissionFacadeTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PermissionFacadeTest extends TestCase
{
    use DatabaseTransactions;

    public function test_saves_grants_and_scopes_bulk_reads_by_site(): void
    {
        $name = 'test.common.permission-facade';
        /** @var class-string<XePermission> $facade */
        $facade = 'XePermission';
        $facade::register(
            $name,
            (new Grant())->setAction('read', [Grant::RATING_TYPE => 'guest']),
            'default',
        );

        $permissions = $facade::getManyWithNames(
            [
                $name,
                'test.common.missing',
            ],
            'default',
        );

        $this->assertSame([$name], $permissions->keys()->all());
        $this->assertSame(['rating' => 'guest'], $permissions[$name]['read']);
        $this->assertSame([], $facade::getManyWithNames([$name], 'other-facade-site')->all());

        $facade::register(
            $name,
            (new Grant())->setAction('read', [Grant::RATING_TYPE => 'manager']),
            'default',
        );

        $this->assertSame(['rating' => 'manager'], $facade::get($name, 'default')['read']);
    }
}
