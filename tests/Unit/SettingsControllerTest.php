<?php

/**
 * Class SettingsControllerTest
 *
 * @category    Unit
 * @package     Tests\Unit
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Controllers\SettingsController;
use ArrayObject;
use Illuminate\Container\Container;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use Xpressengine\Site\SiteHandler;

/**
 * Class SettingsControllerTest
 *
 * @category    Unit
 * @package     Tests\Unit
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SettingsControllerTest extends TestCase
{
    public function test_audit_export_preserves_columns_and_disables_formulas(): void
    {
        $file = fopen('php://memory', 'w+');
        $writer = new ReflectionMethod(SettingsController::class, 'writeLogRow');
        $writer->invoke(null, $file, [
            'date', '+type', "@name\tadmin", "\r\n=summary", '-id', '::1', "GET, /, key\t\"quoted\":value\nnext",
        ]);
        rewind($file);
        self::assertSame([
            'date', "'+type", "'@name admin", "'  =summary", "'-id", '::1', 'GET, /, key "quoted":value next',
        ], fgetcsv($file, separator: "\t", escape: ''));
        self::assertFalse(fgetcsv($file, separator: "\t", escape: ''));
        fclose($file);
    }

    #[DataProvider('siteTitleInputs')]
    public function test_site_title_updates_only_when_provided(
        array $inputs,
        ?string $expectedTitle,
    ): void {
        $siteHandler = new class(new ArrayObject([
            'site_title' => 'DAPass',
            'favicon' => 'existing.ico',
            'locale' => 'ko',
        ]))
        {
            public ?ArrayObject $savedConfig = null;

            public function __construct(
                private readonly ArrayObject $config,
            ) {
            }

            public function getSiteConfig(): ArrayObject
            {
                return $this->config;
            }

            public function putSiteConfig(ArrayObject $config): void
            {
                $this->savedConfig = $config;
            }
        };

        $container = new Container;
        $container->instance(SiteHandler::class, $siteHandler);

        $previousContainer = Container::getInstance();

        Container::setInstance($container);

        try {
            $method = new ReflectionMethod(SettingsController::class, 'updateDefaultSetting');
            $method->invoke(new SettingsController, $inputs);
        } finally {
            Container::setInstance($previousContainer);
        }

        self::assertSame(
            [
                'site_title' => $expectedTitle,
                'favicon' => 'existing.ico',
                'locale' => 'ko',
            ],
            $siteHandler->savedConfig->getArrayCopy(),
        );
    }

    public static function siteTitleInputs(): array
    {
        return [
            'omitted title preserves existing value' => [
                [
                    'favicon' => null,
                ],
                'DAPass',
            ],
            'explicit null replaces existing value' => [
                [
                    'site_title' => null,
                ],
                null,
            ],
            'empty title replaces existing value' => [
                [
                    'site_title' => '',
                ],
                '',
            ],
            'zero title is not treated as missing' => [
                [
                    'site_title' => '0',
                ],
                '0',
            ],
            'provided title replaces existing value' => [
                [
                    'site_title' => 'New title',
                ],
                'New title',
            ],
        ];
    }
}
