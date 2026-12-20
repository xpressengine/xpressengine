<?php

/**
 * Class CaptchaSettingsController
 *
 * @category    Http
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Facades\XePresenter;
use Illuminate\Http\RedirectResponse;
use Xpressengine\Captcha\Services\CaptchaSettingsService;
use Xpressengine\Http\Request;

/**
 * CAPTCHA 설정 화면의 조회와 저장 요청을 조정한다.
 *
 * @category    Http
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class CaptchaSettingsController extends Controller
{
    /**
     * CAPTCHA 설정 화면에 필요한 view data를 조립해 presenter로 전달한다.
     */
    public function edit(CaptchaSettingsService $captchaSettingsService): mixed
    {
        $config = $this->prepareConfigForView(
            $captchaSettingsService->config(),
        );

        return XePresenter::make('settings.captcha', [
            'config' => $config,
            'drivers' => $captchaSettingsService->driverNames(),
            'secretConfigured' => $captchaSettingsService->configuredSecrets(),
        ]);
    }

    /**
     * CAPTCHA 설정 요청을 검증한 뒤 저장 서비스에 위임한다.
     */
    public function update(Request $request, CaptchaSettingsService $captchaSettingsService): RedirectResponse
    {
        $this->validate(
            $request,
            $captchaSettingsService->validationRules(),
        );

        $captchaSettingsService->save(
            $request->only([
                'driver',
                'apis',
            ]),
        );

        return redirect()->back()->with('alert', [
            'type' => 'success',
            'message' => xe_trans('xe::saved'),
        ]);
    }

    /**
     * CAPTCHA 설정 화면에 표시할 config를 정렬한다.
     *
     * @param array{
     *     driver: string,
     *     apis: array<string, array<string, mixed>>
     * } $config
     * @return array{
     *     driver: string,
     *     apis: array<string, array<string, mixed>>
     * }
     *
     * @noinspection DuplicatedCode
     */
    private function prepareConfigForView(array $config): array
    {
        $orderedApis = $config['apis'];

        if (isset($orderedApis[$config['driver']])) {
            $selectedDriver = [$config['driver'] => $orderedApis[$config['driver']]];

            unset($orderedApis[$config['driver']]);

            $orderedApis = $selectedDriver + $orderedApis;
        }

        $config['apis'] = $orderedApis;

        return $config;
    }
}
