<?php

/**
 * Class CaptchaSettingsController
 *
 * @category    Http
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Facades\XePresenter;
use App\Http\Requests\UpdateCaptchaSettingsRequest;
use Illuminate\Http\RedirectResponse;
use Xpressengine\Captcha\Services\CaptchaSettingsService;
use Xpressengine\Config\ConfigManager;

/**
 * Class CaptchaSettingsController
 *
 * CAPTCHA 설정 화면의 조회와 저장 요청을 조정한다.
 *
 * @category    Http
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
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
    public function update(
        UpdateCaptchaSettingsRequest $request,
        CaptchaSettingsService $captchaSettingsService,
    ): RedirectResponse {
        $settings = $request->validated();

        if (array_key_exists('driver', $settings) && blank($settings['driver'])
            && app(ConfigManager::class)->get('user.register')?->get('useCaptcha') === true
        ) {
            return redirect()->back()->with('alert', [
                'type' => 'danger',
                'message' => xe_trans('xe::captchaDisabledHint'),
            ]);
        }

        $captchaSettingsService->save($settings);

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
