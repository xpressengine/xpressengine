<?php

namespace Xpressengine\Tests\Permission;

use Illuminate\Http\Request;
use PHPUnit\Framework\TestCase;
use Xpressengine\Permission\Grant;
use Xpressengine\Permission\PermissionSupport;

class PermissionSupportTest extends TestCase
{
    public function testExcludedGroupsAndArrayInputsSurvivePermissionFormSubmission(): void
    {
        $support = new class {
            use PermissionSupport;
            public function grants(Request $request) { return $this->makeGrantData($request, 'edit'); }
        };
        $data = $support->grants(new Request([
            'editMode' => 'manual',
            'editRating' => 'user',
            'editGroup' => 'editors,,0',
            'editUser' => ['member'],
            'editExcept' => null,
            'editExceptGroup' => 'blocked,other',
        ]));
        $grant = (new Grant)->set('edit', $data);
        $this->assertSame(['editors', '0'], $grant['edit'][Grant::GROUP_TYPE]);
        $this->assertSame(['member'], $grant['edit'][Grant::USER_TYPE]);
        $this->assertSame([], $grant['edit'][Grant::EXCEPT_TYPE]);
        $this->assertSame(['blocked', 'other'], $grant['edit'][Grant::EXCEPT_GROUP_TYPE]);
        $this->assertNull($support->grants(new Request(['editMode' => 'inherit'])));
    }
}
