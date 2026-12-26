<?php

/**
 * Class AdditionFieldTest
 *
 * @category    Unit
 * @package     Tests\Unit\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Unit\User;

use App\FieldTypes\Address;
use App\Http\Controllers\User\UserController;
use App\Http\Requests\User\UpdateAdditionFieldRequest;
use Illuminate\Contracts\Validation\Factory;
use Illuminate\Foundation\Application;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Facade;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\DynamicField\DynamicFieldHandler;
use Xpressengine\Presenter\Presenter;
use Xpressengine\User\Models\User;
use Xpressengine\User\UserHandler;

/**
 * Class AdditionFieldTest
 *
 * @category    Unit
 * @package     Tests\Unit\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class AdditionFieldTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    private UserController $controller;

    private UserHandler $handler;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $app = new Application(dirname(__DIR__, 3));
        Facade::setFacadeApplication($app);

        $app->instance(
            Factory::class,
            new \Illuminate\Validation\Factory(new Translator(new ArrayLoader(), 'en')),
        );

        /** @var DynamicFieldHandler&MockInterface $fields */
        $fields = Mockery::mock(DynamicFieldHandler::class);

        foreach (['home' => true, 'disabled' => false] as $id => $use) {
            $type = new Address($fields);
            $type->setConfig(new ConfigEntity(['vars' => json_encode([
                'id' => $id,
                'use' => $use,
            ])]));

            $fields->shouldReceive('get')
                ->with('user', $id)
                ->andReturn($type);
        }

        $fields->shouldReceive('get')
            ->with('user', 'unknown')
            ->andReturnNull();
        $app->instance(DynamicFieldHandler::class, $fields);

        $this->user = Mockery::mock(User::class);
        $this->user->shouldReceive('filter')->andReturn([]);

        $this->handler = Mockery::mock(UserHandler::class);
        $class = new ReflectionClass(UserController::class);
        $this->controller = $class->newInstanceWithoutConstructor();
        $class->getProperty('handler')
            ->setValue($this->controller, $this->handler);
    }

    public function test_saves_only_selected_user_address_fields(): void
    {
        $address = [
            'home_postcode' => '01234',
            'home_address1' => 'Seoul',
        ];

        $request = UpdateAdditionFieldRequest::create(
            '/home?home_address2=query',
            'PUT',
            $address + [
                'id' => 'other',
                'rating' => 'super',
                'status' => 'disabled',
                'group_id' => [
                    'other',
                ],
                'password' => 'unrelated',
                'office_postcode' => 'other',
                'home_unknown' => 'other',
            ],
        );

        $request->setUserResolver(fn () => $this->user);
        $this->resolveRequest($request);

        $this->handler->shouldReceive('update')
            ->once()
            ->with($this->user, $address);

        app()->instance('url', Mockery::mock(['route' => '/show']));
        app()->instance(
            Presenter::class,
            Mockery::mock([
                'makeApi' => [
                    'type' => 'success',
                ],
            ]),
        );

        $this->controller->updateAdditionField($request, 'home');
    }

    public static function denied(): array
    {
        return [
            'guest' => [
                'home',
                false,
                [
                    'home_address1' => 'Seoul',
                ],
                403,
            ],
            'unknown' => [
                'unknown',
                true,
                [
                    'unknown_address1' => 'Seoul',
                ],
                404,
            ],
            'disabled' => [
                'disabled',
                true,
                [
                    'disabled_address1' => 'Seoul',
                ],
                404,
            ],
            'no selected input' => [
                'home',
                true,
                [
                    'rating' => 'super',
                ],
                422,
            ],
        ];
    }

    #[DataProvider('denied')]
    public function test_invalid_updates_do_not_reach_user_handler(
        string $field,
        bool $member,
        array $input,
        int $status,
    ): void {
        $request = UpdateAdditionFieldRequest::create('/'.$field, 'PUT', $input);
        $request->setUserResolver(fn () => $member ? $this->user : null);

        $this->handler->shouldNotReceive('update');

        try {
            $this->resolveRequest($request);
            $this->controller->updateAdditionField($request, $field);

            self::fail('Expected the update to be denied.');
        } catch (HttpException $error) {
            self::assertSame($status, $error->getStatusCode());
        }
    }

    private function resolveRequest(UpdateAdditionFieldRequest $request): void
    {
        $route = (new Route(
            'PUT',
            '/{field}',
            [
                UserController::class,
                'updateAdditionField',
            ],
        ))->bind(
            $request,
        );

        $request->setRouteResolver(static fn () => $route);
        $request->setContainer(app())->validateResolved();
    }
}
