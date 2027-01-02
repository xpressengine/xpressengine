<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Facades\XeLang;
use App\Http\Controllers\User\Settings\UserController;
use App\Http\Requests\User\Settings\UserListRequest;
use App\UIObjects\Form\FormCheckbox;
use Illuminate\Validation\ValidationException;
use ReflectionMethod;
use Tests\TestCase;
use Xpressengine\Permission\Components\UIObjects\PermissionUIObject;
use Xpressengine\Presenter\Html\Tags\Translation;
use Xpressengine\User\Models\UserGroup;

final class MemberSettingsInputTest extends TestCase
{
    public function test_invalid_signup_dates_are_reported_before_listing_members(): void
    {
        $request = new UserListRequest([
            'startDate' => '2027-13-01',
            'endDate' => 'invalid',
        ]);

        $request->headers->set('Accept', 'application/json');

        try {
            $request->setContainer($this->app)->setRedirector($this->app['redirect'])->validateResolved();
            self::fail('Expected invalid signup dates to be rejected.');
        } catch (ValidationException $exception) {
            self::assertArrayHasKey('startDate', $exception->errors());
            self::assertArrayHasKey('endDate', $exception->errors());
        }
    }

    public function test_group_checkboxes_distinguish_duplicate_names_and_escape_descriptions(): void
    {
        $groups = [];

        foreach (['north' => '<b>North</b>', 'south' => 'South'] as $id => $description) {
            $group = new UserGroup;
            $group->id = $id;
            $group->name = 'Staff';
            $group->description = $description;
            $groups[] = $group;
        }

        $options = (new ReflectionMethod(UserController::class, 'getGroupInfo'))
            ->invoke(app(UserController::class), $groups);
        $html = FormCheckbox::make(['name' => 'group_id', 'checkboxes' => $options])->render();

        self::assertStringContainsString('Staff — &lt;b&gt;North&lt;/b&gt; (#north)', $html);
        self::assertStringContainsString('Staff — South (#south)', $html);
    }

    public function test_permission_editor_supplies_korean_exclusion_labels(): void
    {
        XeLang::setLocale('ko');
        Translation::init();
        app(PermissionUIObject::class)->render();
        $terms = Translation::getTransList();

        self::assertSame('사용자 또는 그룹 제외', $terms['xe::excludeUserOrGroup']);
        self::assertSame('제외할 사용자 또는 그룹을 입력하세요.', $terms['xe::explainExcludeUserOrGroup']);
    }
}
