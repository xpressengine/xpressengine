<?php

/**
 * Class DeviceModeTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Device
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

/** @license http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL */

declare(strict_types=1);

namespace Xpressengine\Tests\Device;

use PHPUnit\Framework\TestCase;
use Xpressengine\Device\Concerns\DeviceSupport;
use Xpressengine\Device\Enums\DeviceMode;

/**
 * Class DeviceModeTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Device
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class DeviceModeTest extends TestCase
{
    public function test_enum_and_value_resolve_same_device(): void
    {
        self::assertSame(['desktop', 'mobile'], DeviceMode::getAll());

        foreach (DeviceMode::cases() as $mode) {
            self::assertTrue(DeviceMode::isValid($mode->value));

            foreach ([$mode, $mode->value] as $input) {
                self::assertSame(
                    $mode === DeviceMode::DESKTOP,
                    DeviceMode::isDesktop(deviceMode: $input),
                );
                self::assertSame(
                    $mode === DeviceMode::MOBILE,
                    DeviceMode::isMobile(deviceMode: $input),
                );
            }
        }

        self::assertFalse(DeviceMode::isValid('tablet'));
    }

    public function test_distinguishes_unknown_and_unsupported_modes(): void
    {
        $component = new class
        {
            use DeviceSupport;

            public function __construct()
            {
                self::$supportDesktop = false;
                self::$supportMobile = true;
            }
        };

        self::assertSame(
            [
                'desktop' => false,
                'mobile' => true,
            ],
            $component->supportAll(),
        );

        self::assertFalse($component::supportsDeviceMode(deviceMode: DeviceMode::DESKTOP));
        self::assertTrue($component::supportsDeviceMode(deviceMode: 'mobile'));

        foreach ([
            'tablet',
            null,
            false,
            [],
        ] as $unknown) {
            self::assertNull($component::supportsDeviceMode(deviceMode: $unknown));
        }
    }
}
