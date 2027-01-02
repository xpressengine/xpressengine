<?php

/**
 * Class RegisterRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Auth
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use App\Http\Requests\XeFormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Collection;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Config\ConfigManager;
use Xpressengine\User\TermsHandler;
use Xpressengine\User\UserHandler;
use Xpressengine\User\UserRegisterHandler;

/**
 * Class RegisterRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Auth
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class RegisterRequest extends XeFormRequest
{
    private array $registrationData = [];

    public function authorize(ConfigManager $config): bool
    {
        return $config->getVal('user.register.joinable') === true;
    }

    public function rules(): array
    {
        if (! $this->isMethod('POST') || $this->has('agree')) {
            return [];
        }

        return [
            'user_agree_terms' => [
                'array',
            ],
            'user_agree_terms.*' => [
                'string',
            ],
        ];
    }

    public function parts(ConfigEntity $config): Collection
    {
        $parts = app(UserHandler::class)->getRegisterParts();
        $order = array_flip($config->get('forms', []));

        $active = collect($parts)->filter(
            fn ($part, $key) => isset($order[$key]) || $part::isImplicit(),
        );

        if (! $this->isMethod('POST')) {
            $active = $active->sortBy(fn ($part, $key) => $order[$key] ?? 0);
        }

        // 가입 폼 확장 모듈은 Laravel FormRequest 대신 원본 XE 요청을 받는다.
        return $active->map(fn ($part) => new $part($this->originalRequest));
    }

    public function userData(): array
    {
        return $this->registrationData;
    }

    protected function failedAuthorization(): never
    {
        throw new HttpResponseException(redirect()->back()->with('alert', [
            'type' => 'danger',
            'message' => xe_trans('xe::joinNotAllowed'),
        ]));
    }

    protected function passedValidation(): void
    {
        if (! $this->isMethod('POST')) {
            return;
        }

        $config = app(ConfigManager::class)->get('user.register');

        $allowed = [];

        foreach ($this->parts($config) as $part) {
            // 약관, 비밀번호 확인, 캡차 등 rules()에 없는 폼별 검증도 실행한다.
            $part->validate();
            $allowed += $part->rules();
        }

        // 확장 가입 폼에 같은 이름의 규칙이 있어도 서버가 관리하는 값은 받지 않는다.
        unset(
            $allowed['id'],
            $allowed['rating'],
            $allowed['status'],
            $allowed['group_id'],
            $allowed['account'],
            $allowed['user_agree_terms'],
            $allowed['profile_image_id'],
            $allowed['remember_token'],
            $allowed['login_at'],
            $allowed['password_updated_at'],
            $allowed['created_at'],
            $allowed['updated_at'],
        );

        $data = array_intersect_key($this->all(), $allowed);

        $joinGroup = $config->get('joinGroup');

        if ($joinGroup !== null) {
            $data['group_id'] = [$joinGroup];
        }

        $mode = $config->get('term_agree_type', UserRegisterHandler::TERM_AGREE_WITH);

        if ($mode === UserRegisterHandler::TERM_AGREE_PRE) {
            $data['user_agree_terms'] = $this->session()->pull('user_agree_terms', []);
        } elseif ($mode === UserRegisterHandler::TERM_AGREE_WITH) {
            if ($this->has('agree')) {
                $data['user_agree_terms'] = app(TermsHandler::class)->fetchEnabled()->pluck('id')->all();
            } elseif ($this->has('user_agree_terms')) {
                $data['user_agree_terms'] = $this->validated('user_agree_terms');
            }
        }

        $this->registrationData = $data;
    }
}
