<?php

/**
 * Class PermissionPolicyTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Permission
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Tests\Permission;

use Illuminate\Auth\Access\Gate;
use Illuminate\Container\Container;
use Illuminate\Contracts\Auth\Access\Gate as GateContract;
use Illuminate\Contracts\Container\Container as ContainerContract;
use Illuminate\Support\Facades\Facade;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Xpressengine\Permission\Instance;
use Xpressengine\Permission\Permission;
use Xpressengine\Permission\Providers\PolicyServiceProvider;
use Xpressengine\Permission\Repositories\Concerns\PermissionRepository;
use Xpressengine\User\Rating;
use Xpressengine\User\Repositories\VirtualGroupRepositoryInterface;
use Xpressengine\User\UserInterface;

/**
 * Class PermissionPolicyTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Permission
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class PermissionPolicyTest extends TestCase
{
    #[DataProvider('grantCases')]
    public function test_instance_gate_requires_action_grant(
        ?array $grants,
        array $ancestors,
        string $action,
        bool $allowed,
    ): void {
        $permission = $grants === null ? null : new Permission([
            'site_key' => 'default',
            'name' => 'settings.plugin',
            'grants' => $grants,
        ]);

        $repository = $this->createStub(PermissionRepository::class);

        $repository->method('findByName')->willReturnMap([
            [
                'default',
                'settings.plugin',
                $permission,
            ],
        ]);

        $repository->method('fetchAncestor')->willReturn($ancestors);

        $user = $this->createStub(UserInterface::class);
        $user->method('getRating')->willReturn(Rating::USER);
        $user->method('getId')->willReturn('editor');
        $user->method('getGroups')
            ->willReturn(collect([(object) ['id' => 'editors']]));

        $container = new Container();
        $container->instance(PermissionRepository::class, $repository);
        $container->instance(
            VirtualGroupRepositoryInterface::class,
            $this->createStub(VirtualGroupRepositoryInterface::class),
        );

        $container->instance(ContainerContract::class, $container);
        $gate = new Gate($container, static fn () => $user);
        $container->instance(GateContract::class, $gate);

        $previousApp = Facade::getFacadeApplication();

        Facade::clearResolvedInstance(GateContract::class);
        Facade::setFacadeApplication($container);

        try {
            (new PolicyServiceProvider($container))->boot();

            self::assertSame(
                $allowed,
                $gate->allows($action, new Instance('settings.plugin', 'default')),
            );
        } finally {
            Facade::clearResolvedInstance(GateContract::class);
            Facade::setFacadeApplication($previousApp);
        }
    }

    public static function grantCases(): iterable
    {
        $access = [
            'access' => [
                'rating' => Rating::USER,
            ],
        ];

        yield 'unregistered node' => [
            null,
            [],
            'access',
            false,
        ];
        yield 'registered empty node' => [
            [],
            [],
            'access',
            false,
        ];
        yield 'missing action on a node with another grant' => [
            $access,
            [],
            'visible',
            false,
        ];

        yield 'explicit empty action' => [
            [
                'access' => [],
            ],
            [],
            'access',
            false,
        ];

        yield 'explicit grant' => [
            $access,
            [],
            'access',
            true,
        ];
        yield 'empty rating cannot grant access' => [
            [
                'access' => [
                    'rating' => '',
                ],
            ],
            [],
            'access',
            false,
        ];

        yield 'explicit user' => [
            [
                'access' => [
                    'user' => [
                        'editor',
                    ],
                ],
            ],
            [],
            'access',
            true,
        ];

        yield 'user exclusion overrides grant' => [
            [
                'access' => [
                    'user' => [
                        'editor',
                    ],
                    'except' => [
                        'editor',
                    ],
                ],
            ],
            [],
            'access',
            false,
        ];

        yield 'group membership' => [
            [
                'access' => [
                    'group' => [
                        'editors',
                    ],
                ],
            ],
            [],
            'access',
            true,
        ];

        yield 'group exclusion overrides rating' => [
            [
                'access' => [
                    'rating' => Rating::GUEST,
                    'exceptGroup' => [
                        'editors',
                    ],
                ],
            ],
            [],
            'access',
            false,
        ];

        yield 'unrelated exclusion does not override rating' => [
            [
                'access' => [
                    'rating' => Rating::GUEST,
                    'exceptGroup' => [
                        'others',
                    ],
                ],
            ],
            [],
            'access',
            true,
        ];

        yield 'inherited grant' => [
            [],
            [
                new Permission([
                    'site_key' => 'default',
                    'name' => 'settings',
                    'grants' => $access,
                ]),
            ],
            'access',
            true,
        ];
    }
}
