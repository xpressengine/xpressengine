<?php

/**
 * Class WriteLogAction
 *
 * @category    Log
 * @package     Xpressengine\Log\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Log\Actions;

use Illuminate\Http\Request;
use Xpressengine\Log\Models\Log;
use Xpressengine\Log\Stores\LogStore;

/**
 * Class WriteLogAction
 *
 * LogStore 경계에서 로그 payload를 생성(저장)한다.
 *
 * @category    Log
 * @package     Xpressengine\Log\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class WriteLogAction
{
    /**
     * 로그 저장 Store 의존성을 주입한다.
     */
    public function __construct(
        private LogStore $logStore,
    ) {
    }

    /**
     * 신뢰 가능한 로그 payload를 보정한 뒤 저장한다.
     *
     * @param array<string, mixed> $data
     */
    public function execute(array $data, ?Request $request = null): Log
    {
        $data['ipaddress'] = $this->secureIp($request);

        return $this->logStore->create($this->securityContext(
            $data,
            $request,
        ));
    }

    /**
     * 요청 컨텍스트에서 감사 로그에 남길 안전한 IP를 계산한다.
     */
    private function secureIp(?Request $request): string
    {
        if (! $request instanceof Request) {
            return '127.0.0.1';
        }

        $ip = $request->ip();

        if (! is_string($ip) || $ip === '') {
            return '0.0.0.0';
        }

        return $ip;
    }

    /**
     * 원천 네트워크 값을 payload data 안에 보조 증거로 남긴다.
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function securityContext(array $data, ?Request $request): array
    {
        if (! $request instanceof Request) {
            return $data;
        }

        // 감사 로그의 ipaddress는 안전값만 저장하되,
        // 포렌식 검증을 위해 원천 네트워크 흔적은 보조 증거로 함께 남긴다.
        $dataBlock = $data['data'] ?? [];
        $dataBlock = is_array($dataBlock) ? $dataBlock : [];

        $dataBlock['_security_context'] = [
            'remote_addr' => $request->server('REMOTE_ADDR'),
            'http_x_forwarded_for' => $request->header('X-Forwarded-For'),
        ];

        $data['data'] = $dataBlock;

        return $data;
    }
}
