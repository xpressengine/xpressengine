<?php

/**
 * Class LegacyConfigurationTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use App\Bootstrappers\LoadConfiguration;
use Illuminate\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Class LegacyConfigurationTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class LegacyConfigurationTest extends TestCase
{
    public static function smtpSettings(): array
    {
        return [
            'implicit TLS on port 2465' => [
                [
                    'port' => 2_465,
                    'encryption' => 'ssl',
                    'source_ip' => '127.0.0.1',
                ],
                true,
                true,
                false,
                '127.0.0.1',
            ],
            'mandatory STARTTLS' => [
                [
                    'port' => 587,
                    'encryption' => 'tls',
                ],
                false,
                true,
                true,
                null,
            ],
            'no automatic TLS on 465' => [
                [
                    'port' => 465,
                    'encryption' => null,
                ],
                false,
                false,
                false,
                null,
            ],
            'disabled' => [
                [
                    'port' => 587,
                    'encryption' => false,
                ],
                false,
                false,
                false,
                null,
            ],
            'explicit mailer options' => [
                [
                    'encryption' => 'ssl',
                    'source_ip' => '127.0.0.2',
                    'mailers' => [
                        'smtp' => [
                            'port' => 2_525,
                            'scheme' => 'smtp',
                            'auto_tls' => false,
                            'source_ip' => null,
                        ],
                    ],
                ],
                false,
                false,
                false,
                null,
            ],
            'optional STARTTLS' => [
                [
                    'port' => 587,
                    'encryption' => 'tls',
                    'mailers' => [
                        'smtp' => [
                            'require_tls' => false,
                        ],
                    ],
                ],
                false,
                true,
                false,
                null,
            ],
        ];
    }

    #[DataProvider('smtpSettings')]
    public function test_legacy_options_reach_the_transport(
        array $mail,
        bool $tls,
        bool $auto,
        bool $required,
        ?string $ip,
    ): void {
        $config = $this->loadOverrides('mail', ['driver' => 'smtp'] + $mail);
        $smtp = $config->get('mail.mailers.smtp');
        $transport = $this->app->make('mail.manager')
            ->createSymfonyTransport($smtp);

        $this->assertSame($tls, $transport->getStream()->isTLS());
        $this->assertSame($auto, $transport->isAutoTls());
        $this->assertSame($required, $transport->isTlsRequired());
        $this->assertSame($ip, $transport->getStream()->getSourceIp());
    }

    public static function routeExceptions(): array
    {
        return [
            'legacy' => [
                [
                    'auth.pending_admin',
                    'auth.pending_email',
                    'auth.register.add',
                    'logout',
                ],
                [
                    'auth.pending_admin',
                    'auth.pending_email',
                    'auth.register.add',
                    'logout',
                    'auth.register.add.store',
                ],
            ],
            'form only' => [
                [
                    'auth.register.add',
                ],
                [
                    'auth.register.add',
                    'auth.register.add.store',
                ],
            ],
            'form pattern' => [
                [
                    'auth.register.a*d',
                ],
                [
                    'auth.register.a*d',
                    'auth.register.add.store',
                ],
            ],
            'both already matched' => [
                [
                    'auth.register.*',
                ],
                [
                    'auth.register.*',
                ],
            ],
            'no form' => [
                [
                    'logout',
                ],
                [
                    'logout',
                ],
            ],
            'none' => [
                [],
                [],
            ],
        ];
    }

    #[DataProvider('routeExceptions')]
    public function test_only_configured_forms_skip_required_fields(
        array $names,
        array $expected,
    ): void {
        $config = $this->loadOverrides(
            'xe',
            [
                'dynamicField' => [
                    'required' => [
                        'exceptRouteNames' => $names,
                    ],
                ],
            ],
        );

        $this->assertEqualsCanonicalizing(
            $expected,
            $config->get('xe.dynamicField.required.exceptRouteNames'),
        );
    }

    public function test_site_session_cookie_overrides_the_default(): void
    {
        $config = $this->loadOverrides('session', ['cookie' => 'custom_session']);

        $this->assertSame('custom_session', $config->get('session.cookie'));
    }

    private function loadOverrides(string $key, array $overrides): Repository
    {
        $path = tempnam(sys_get_temp_dir(), 'xe-config-');

        try {
            file_put_contents($path, '<?php return '.var_export($overrides, true).';');

            $loader = new LegacyConfigurationLoader($key, $path);

            $repository = new Repository([
                'app' => [
                    'env' => 'fixture',
                ],
                'session' => require config_path('session.php'),
                'xe' => require config_path('xe.php'),
                'mail' => [
                    'mailers' => [
                        'smtp' => [
                            'transport' => 'smtp',
                            'host' => 'localhost',
                        ],
                    ],
                ],
            ]);

            $loader->load($this->app, $repository);

            return $repository;
        } finally {
            unlink($path);
        }
    }
}

/**
 * Class LegacyConfigurationLoader
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class LegacyConfigurationLoader extends LoadConfiguration
{
    public function __construct(
        private readonly string $key,
        private readonly string $path,
    ) {
    }

    public function load(Application $app, Repository $config): void
    {
        $this->loadConfigurationFiles($app, $config);
    }

    protected function getConfigurationFiles(Application $app)
    {
        return ['fixture.'.$this->key => $this->path];
    }

    protected function getBaseConfiguration()
    {
        return [];
    }
}
