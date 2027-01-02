<?php

/**
 * Class InstallRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Install
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\Install;

use App\Console\Commands\XeInstallCommand;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Response;

/**
 * Class InstallRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Install
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class InstallRequest extends InstallationRequest
{
    public function installationLocale(): ?string
    {
        return $this->validated('locale');
    }

    public function validationData(): array
    {
        $input = $this->all();
        $url = $input['web_url'] ?? 'http://localhost';
        $input['web_url'] = is_string($url) ? XeInstallCommand::normalizeSiteUrl($url) : $url;

        return $input;
    }

    public function rules(): array
    {
        return [
            'admin_email' => [
                'bail',
                'required',
                'string',
                'email',
            ],
            'admin_password' => [
                'bail',
                'required',
                'string',
                'confirmed',
            ],
            'admin_password_confirmation' => [
                'required',
                'string',
            ],
            'admin_login_id' => [
                'nullable',
                'string',
            ],
            'admin_display_name' => [
                'nullable',
                'string',
            ],
            'database_password' => [
                'required',
                'string',
            ],
            'database_prefix' => [
                'nullable',
                'string',
            ],
            'web_url' => [
                'required',
                'string',
            ],
            'web_timezone' => [
                'nullable',
                'string',
                'timezone',
            ],
            'locale' => [
                'nullable',
                'string',
                'in:ko,en',
            ],
        ] + self::DATABASE_RULES;
    }

    // 설치 중 세션 키가 바뀌므로 입력값을 세션에 저장하지 않는다.
    public function failureResponse(string $message, int $status): Response
    {
        $message = json_encode($message, JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE);

        return response("<script>alert({$message}); history.back();</script>", $status);
    }

    protected function failedAuthorization(): never
    {
        if (! $this->isInstalled()) {
            throw new HttpResponseException($this->failureResponse(
                'Invalid installation token.',
                Response::HTTP_FORBIDDEN,
            ));
        }

        throw new HttpResponseException(
            response(
                'Already installed.',
                Response::HTTP_CONFLICT,
            ),
        );
    }

    protected function failedValidation(Validator $validator): never
    {
        throw new HttpResponseException($this->failureResponse(
            $validator->errors()->first(),
            Response::HTTP_UNPROCESSABLE_ENTITY,
        ));
    }
}
