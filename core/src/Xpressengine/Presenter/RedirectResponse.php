<?php

/**
 * Class RedirectResponse
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Presenter;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse as BaseRedirectResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Class RedirectResponse
 *
 * XE Presenter에서 redirect 응답과 JSON 데이터 응답의 경계를 조정한다.
 *
 * @category    Presenter
 * @package     Xpressengine\Presenter
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class RedirectResponse extends BaseRedirectResponse
{
    /**
     * JSON 응답으로 변환할 presenter 데이터다.
     *
     * @var array<string, mixed>
     */
    protected array $presenterData = [];

    /**
     * redirect 응답에 함께 전달할 presenter 데이터를 병합한다.
     *
     * @param array<string, mixed> $data presenter data
     *
     * @return $this
     */
    public function setData(array $data = []): static
    {
        $this->presenterData = array_merge(
            $data,
            $this->presenterData,
        );

        return $this;
    }

    /**
     * 요청 포맷에 맞춰 redirect 응답을 최종 전송 가능한 상태로 준비한다.
     *
     * JSON 요청에서는 HTTP redirect를 수행하지 않고 self link와 presenter 데이터를 JSON 본문으로 노출한다.
     *
     * @return $this
     */
    public function prepare(Request $request): static
    {
        if ($this->resolveRequestFormat($request) === 'json') {
            $this->prepareJsonRedirectResponse();
        }

        parent::prepare($request);

        return $this;
    }

    /**
     * JSON 요청에서 redirect 위치와 presenter 데이터를 현재 응답 객체의 JSON 본문으로 옮긴다.
     */
    private function prepareJsonRedirectResponse(): self
    {
        $jsonResponse = new JsonResponse(
            $this->jsonRedirectData(),
        );

        $this->setContent(
            $jsonResponse->getContent(),
        );

        $this->setStatusCode(
            $jsonResponse->getStatusCode(),
        );

        $this->headers->replace(
            $jsonResponse->headers->all(),
        );

        return $this;
    }

    /**
     * JSON redirect 응답에 노출할 presenter 데이터와 self link를 조합한다.
     *
     * @return array<string, mixed>
     */
    private function jsonRedirectData(): array
    {
        return array_merge(
            $this->presenterData,
            [
                'links' => [
                    'rel' => 'self',
                    'href' => $this->getTargetUrl(),
                ],
            ],
        );
    }

    /**
     * Laravel Request와 Symfony Request 양쪽에서 요청 포맷을 안전하게 판별한다.
     *
     * 컨트롤러에서 생성한 응답은 Laravel Request의 format()을 사용할 수 있지만,
     * Symfony 6 HttpKernel이 Response::prepare()를 호출하는 단계에서는
     * Symfony 기본 Request가 그대로 전달될 수 있다. 두 요청 객체의 API 차이를 흡수해
     * JSON redirect 변환이 프레임워크 준비 단계에서도 동일하게 동작하도록 한다.
     */
    private function resolveRequestFormat(Request $request): string
    {
        // Laravel Request는 format(), Symfony 기본 Request는 getRequestFormat()을 제공한다.
        if (method_exists($request, method: 'format')) {
            return $request->format();
        }

        return $request->getRequestFormat(null) ?? $request->getPreferredFormat('html');
    }
}
