<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Facades\XePermission;
use DOMDocument;
use DOMXPath;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use ReflectionMethod;
use Tests\Support\ApplicationUserTestCase;
use Xpressengine\Permission\Grant;
use Xpressengine\Permission\Instance;
use Xpressengine\Settings\SettingsMiddleware;
use Xpressengine\Support\Exceptions\AccessDeniedHttpException;
use Xpressengine\User\Rating;

final class SettingsUserPermissionTest extends ApplicationUserTestCase
{
    #[TestWith([Rating::SUPER, null])]
    #[TestWith([Rating::MANAGER, 'list'])]
    #[TestWith([Rating::MANAGER, 'edit'])]
    #[TestWith([Rating::MANAGER, null])]
    #[TestWith([Rating::USER, null])]
    public function test_member_actions_require_their_own_grant(string $rating, ?string $granted): void
    {
        $actor = $this->user($rating);
        $this->actingAs($actor);
        $middleware = app(SettingsMiddleware::class);
        $check = new ReflectionMethod($middleware, 'checkPermission');
        $actions = [
            'list' => ['index', 'search'],
            'edit' => ['create', 'store', 'edit', 'update', 'delete', 'destroy',
                'mail.list', 'mail.add', 'mail.delete', 'mail.confirm'],
        ];

        foreach ($actions as $permission => $names) {
            $required = $permission === $granted ? Rating::MANAGER : Rating::SUPER;
            XePermission::register('settings.user.'.$permission, (new Grant)->setAction('access', [Grant::RATING_TYPE => $required]));

            foreach ($names as $name) {
                $route = app('router')->getRoutes()->getByName('settings.user.'.$name);
                self::assertNotNull($route);
                $request = Request::create('/settings/user');
                $request->setRouteResolver(static fn () => $route);
                $request->setUserResolver(static fn () => $actor);

                try {
                    $check->invoke($middleware, $request);
                    $allowed = true;
                } catch (AccessDeniedHttpException $exception) {
                    self::assertSame(401, $exception->getStatusCode());
                    $allowed = false;
                }

                self::assertSame($rating === Rating::SUPER || $permission === $granted, $allowed, $name);
            }
        }
    }

    public function test_menu_and_parent_grants_do_not_authorize_unannotated_routes(): void
    {
        $manager = $this->user(Rating::MANAGER);
        $this->actingAs($manager);

        foreach (['settings.user', 'settings.user.list'] as $key) {
            XePermission::register($key, (new Grant)->setAction('access', [Grant::RATING_TYPE => Rating::MANAGER]));
        }
        $route = new Route('GET', 'settings/user/example', [
            'as' => 'settings.user.example', 'settings_menu' => 'user.list', 'uses' => static fn () => null,
        ]);
        $request = Request::create('/settings/user/example');
        $request->setRouteResolver(static fn () => $route);
        $request->setUserResolver(static fn () => $manager);
        $middleware = app(SettingsMiddleware::class);
        $this->expectException(AccessDeniedHttpException::class);
        (new ReflectionMethod($middleware, 'checkPermission'))->invoke($middleware, $request);
    }

    public function test_same_name_groups_round_trip_and_exclusions_override_membership(): void
    {
        $allow = (string) Str::uuid();
        $deny = (string) Str::uuid();
        DB::table('user_group')->insert([
            ['id' => $allow, 'name' => 'Review', 'description' => 'North & West'],
            ['id' => $deny, 'name' => 'Review', 'description' => ''],
        ]);
        $member = $this->user(Rating::MANAGER);
        $member->groups()->attach($allow);
        $excluded = $this->user(Rating::MANAGER);
        $excluded->groups()->attach([$allow, $deny]);
        $allowedUser = $this->user(Rating::MANAGER);
        $deniedUser = $this->user(Rating::MANAGER);
        $deniedUser->groups()->attach($allow);
        $this->actingAs($this->user(Rating::SUPER));

        $key = 'settings.user.list';
        $url = route('settings.setting.update.permission', $key);
        $inputs = [
            'accessRating' => Rating::SUPER,
            'accessGroup' => $allow,
            'accessUser' => $allowedUser->id,
            'accessExcept' => $deniedUser->id,
        ];
        $this->post($url, $inputs + ['accessExceptGroup' => $deny])->assertRedirect()->assertSessionHasNoErrors();

        $access = XePermission::get($key)->pure('access');
        self::assertSame([$allow], $access[Grant::GROUP_TYPE]);
        self::assertSame([$deny], $access[Grant::EXCEPT_GROUP_TYPE]);
        self::assertTrue(Gate::forUser($member)->allows('access', new Instance($key)));
        self::assertFalse(Gate::forUser($excluded)->allows('access', new Instance($key)));

        $page = $this->get(route('settings.setting.permissions'))->assertOk();
        $document = new DOMDocument;
        $document->loadHTML($page->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $json = (new DOMXPath($document))->evaluate('string(//form[@action="'.$url.'"]//*[@data-data]/@data-data)');
        $payload = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        self::assertSame([$allow], array_column($payload['group'], 'id'));
        self::assertSame([$deny], array_column($payload['exceptGroup'], 'id'));
        self::assertSame([$allowedUser->id], array_column($payload['user'], 'id'));
        self::assertSame([$deniedUser->id], array_column($payload['except'], 'id'));
        self::assertSame('North & West', $payload['group'][0]['description']);
        self::assertSame('', $payload['exceptGroup'][0]['description']);

        $this->post($url, $inputs)->assertRedirect()->assertSessionHasNoErrors();
        self::assertFalse(Gate::forUser($excluded)->allows('access', new Instance($key)));
        $this->post($url, $inputs + ['accessExceptGroup' => ''])->assertRedirect()->assertSessionHasNoErrors();
        self::assertTrue(Gate::forUser($excluded)->allows('access', new Instance($key)));
        self::assertTrue(Gate::forUser($allowedUser)->allows('access', new Instance($key)));
        self::assertFalse(Gate::forUser($deniedUser)->allows('access', new Instance($key)));

        $this->post($url, ['accessRating' => Rating::SUPER, 'accessGroup' => ''])
            ->assertRedirect()->assertSessionHasNoErrors();
        self::assertFalse(Gate::forUser($member)->allows('access', new Instance($key)));
    }

    public function test_only_super_admins_can_change_settings_grants(): void
    {
        $key = 'settings.user.list';
        $url = route('settings.setting.update.permission', $key);
        $access = [Grant::RATING_TYPE => Rating::MANAGER];
        XePermission::register($key, (new Grant)->setAction('access', $access));
        $inputs = ['accessRating' => Rating::GUEST, 'accessExceptGroup' => (string) Str::uuid()];

        $this->postJson($url, $inputs)->assertUnauthorized();
        $this->actingAs($this->user(Rating::MANAGER))->postJson($url, $inputs)->assertUnauthorized();
        $this->actingAs($this->user(Rating::SUPER))->postJson($url, ['accessExceptGroup' => []])
            ->assertUnprocessable()->assertJsonValidationErrors('accessExceptGroup');
        self::assertSame($access, XePermission::get($key)->pure('access'));
    }

    public function test_guest_and_denied_manager_keep_search_denial(): void
    {
        $url = route('settings.user.search');
        $this->getJson($url)->assertUnauthorized();
        $this->actingAs($this->user(Rating::MANAGER));
        XePermission::register('settings.user.list', (new Grant)->setAction('access', [Grant::RATING_TYPE => Rating::SUPER]));
        $this->getJson($url)->assertUnauthorized();
    }
}
