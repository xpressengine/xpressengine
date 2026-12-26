<?php

/**
 * Class PluginManageControllerTest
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

use App\Facades\XePresenter;
use App\Http\Controllers\Plugin\PluginManageController;
use App\Http\Requests\Plugin\UploadPluginRequest;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Application;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Facade;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Validation\Factory;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Xpressengine\Foundation\Operator;
use Xpressengine\Plugin\PluginHandler;
use Xpressengine\Translation\Translator;

/**
 * Class PluginManageControllerTest
 *
 * @category    Unit
 * @package     Tests\Unit
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class PluginManageControllerTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function test_upload_failure_hides_workspace_path(): void
    {
        $app = new Application();
        Facade::setFacadeApplication($app);
        XePresenter::swap(Mockery::mock()->shouldIgnoreMissing());

        $session = new Store('test', new ArraySessionHandler(120));
        $redirect = new RedirectResponse('/settings/plugins');
        $redirect->setSession($session);
        $app->instance('redirect', Mockery::mock(['back' => $redirect]));
        $app->instance(
            Translator::class,
            Mockery::mock(['get' => 'Plugin installation failed.']),
        );

        $error = new RuntimeException('Failed to write /private/xe-plugin-test/plugin.php');
        /** @var ExceptionHandler&MockInterface $exceptions */
        $exceptions = Mockery::mock(ExceptionHandler::class);
        $exceptions->shouldReceive('report')
            ->once()
            ->with($error);
        $app->instance(ExceptionHandler::class, $exceptions);

        /** @var PluginHandler&MockInterface $plugins */
        $plugins = Mockery::mock(PluginHandler::class);
        $plugins->shouldReceive('uploadPlugin')
            ->once()
            ->andThrow($error);

        $request = UploadPluginRequest::create('/settings/plugins/upload', 'POST');
        $request->files->set('plugin', UploadedFile::fake()->create('plugin.zip'));
        $factory = new Factory(new \Illuminate\Translation\Translator(new ArrayLoader(), 'en'));
        $request->setValidator($factory->make($request->validationData(), $request->rules()));

        $operator = new Operator(sys_get_temp_dir().'/xe-operation-'.bin2hex(random_bytes(8)));

        (new PluginManageController($operator))->postUpload($request, $plugins);

        self::assertSame('danger', $session->get('alert.type'));
        self::assertSame('Plugin installation failed.', $session->get('alert.message'));
    }
}
