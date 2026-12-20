<?php

/**
 * Class NaverCaptcha
 *
 * @category    Captcha
 * @package     Xpressengine\Captcha\Drivers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Captcha\Drivers;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Http\Request;
use Illuminate\View\Factory as View;
use Xpressengine\Captcha\Contracts\CaptchaDriver;
use Xpressengine\Captcha\Exceptions\InvalidResponseException;
use Xpressengine\Captcha\Support\ParsesCaptchaApiResponses;

/**
 * Class NaverCaptcha
 *
 * @category    Captcha
 * @package     Xpressengine\Captcha\Drivers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class NaverCaptcha implements CaptchaDriver
{
    use ParsesCaptchaApiResponses;

    private const string API_BASE_URL = 'https://openapi.naver.com/v1/captcha/';

    private const int API_CODE_ISSUE_KEY = 0;

    private const int API_CODE_VERIFY = 1;

    private array $errors = [];

    public function __construct(
        private readonly string $clientId,
        private readonly string $clientSecret,
        private readonly Request $request,
        private readonly View $view,
        private readonly Client $httpClient,
    ) {
    }

    public function verify(): bool
    {
        $this->errors = [];

        if (! $this->available()) {
            return false;
        }
        $value = $this->resolveStringInput($this->getInputName());
        $key = $this->resolveStringInput('key');

        if ($value === '' || $key === '') {
            return false;
        }

        try {
            $response = $this->httpClient->request('GET', $this->apiIssueUrl(), [
                'query' => [
                    'code' => self::API_CODE_VERIFY,
                    'value' => $value,
                    'key' => $key,
                ],
                'headers' => [
                    'X-Naver-Client-Id' => $this->clientId,
                    'X-Naver-Client-Secret' => $this->clientSecret,
                ],
            ]);
            $content = $this->decodeJsonResponse($response);

            return is_array($content) && ($content['result'] ?? null) === true;
        } catch (RequestException $exception) {
            $response = $exception->getResponse();

            if ($response === null) {
                return false;
            }
            $content = $this->decodeJsonResponse($response);

            if (! is_array($content)) {
                return false;
            }
            $entry = $this->extractErrorEntry($content);

            if ($entry !== null) {
                $this->errors[$entry['code']] = $entry['message'];
            }

            return false;
        }
    }

    public function available(): bool
    {
        return filled($this->clientId) && filled($this->clientSecret);
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function render(): string
    {
        if (! $this->available()) {
            return '';
        }

        try {
            $key = $this->issueKey();

            return $this->view->make('captcha.naver', [
                'key' => $key, 'img' => $this->getImageUrl($key), 'name' => $this->getInputName(),
            ])->render();
        } catch (GuzzleException|InvalidResponseException) {
            return '';
        }
    }

    public function issueKey(): string
    {
        $response = $this->httpClient->request('GET', $this->apiIssueUrl(), [
            'query' => ['code' => self::API_CODE_ISSUE_KEY],
            'headers' => [
                'X-Naver-Client-Id' => $this->clientId,
                'X-Naver-Client-Secret' => $this->clientSecret,
            ],
        ]);
        $body = $this->decodeJsonResponse($response);
        $key = is_array($body) ? ($body['key'] ?? null) : null;

        if (! is_string($key) || blank($key)) {
            throw new InvalidResponseException('naver');
        }

        return $key;
    }

    public function getInputName(): string
    {
        return 'naver_recaptcha_response';
    }

    public function getImageUrl(string $key): string
    {
        return self::API_BASE_URL.'ncaptcha.bin?key='.rawurlencode($key);
    }

    public function getName(): string
    {
        return '네이버 이미지 CAPTCHA';
    }

    public function getDescription(): string
    {
        return '네이버 Open API를 사용한 이미지 기반 CAPTCHA입니다.';
    }

    private function apiIssueUrl(): string
    {
        return self::API_BASE_URL.'nkey';
    }

    private function extractErrorEntry(array $body, string $codeKey = 'errorCode', string $messageKey = 'errorMessage'): ?array
    {
        $code = $body[$codeKey] ?? null;
        $message = $body[$messageKey] ?? null;

        if (! is_int($code) && ! is_string($code)) {
            return null;
        }

        if (! is_string($message) || $message === '') {
            return null;
        }

        return [
            'code' => $code,
            'message' => $message,
        ];
    }

    private function resolveStringInput(string $key): string
    {
        $value = $this->request->input($key, '');

        return is_scalar($value) ? (string) $value : '';
    }
}
