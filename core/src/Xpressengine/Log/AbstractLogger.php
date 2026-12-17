<?php
/**
 *  This file is part of the Xpressengine package.
 *
 * PHP version 7
 *
 * @category    Log
 * @package     Xpressengine\Log
 * @author      XE Team (developers) <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        http://www.xpressengine.com
 */

namespace Xpressengine\Log;

use Illuminate\Contracts\Foundation\Application;
use Xpressengine\Http\Request;
use Xpressengine\Log\Models\Log;

/**
 * @category    Log
 * @package     Xpressengine\Log
 * @author      XE Team (developers) <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        http://www.xpressengine.com
 */
abstract class AbstractLogger
{
    const ID = '';

    const TITLE = '';

    /**
     * @var LogHandler
     */
    protected $handler;

    protected $maskKeys = [];

    protected $maskValue = '[REDACTED]';

    private const MASK_KEYS = [
        'password', 'password_confirmation', 'current_password', 'token',
        'access_token', 'refresh_token', 'api_token', 'secret', 'client_secret',
        'authorization',
    ];

    private const PARAMETER_LIMIT = 65535;

    /**
     * AbstractLogger constructor.
     *
     * @param LogHandler $handler loghandler
     */
    public function __construct(LogHandler $handler)
    {
        $this->handler = $handler;
    }

    /**
     * logger가 등록될 때 해야될 작업 작성
     *
     * @param Application $app app
     *
     * @return void
     */
    abstract public function initLogger(Application $app);

    /**
     * render log entity to html
     *
     * @param Log $log log entity
     *
     * @return string|null
     */
    abstract public function renderDetail(Log $log);

    /**
     * 관리자 여부 확인
     *
     * @param Request $request request
     *
     * @return bool
     */
    protected function isAdmin(Request $request)
    {
        $user = $request->user();

        if ($user == null) {
            return false;
        }

        return $user->isManager();
    }

    /**
     * store log to database
     *
     * @param array $data log information
     *
     * @return void
     */
    protected function log($data)
    {
        $this->handler->log($data);
    }

    /**
     * make log data from request
     *
     * @param Request $request imcoming request
     *
     * @return array
     */
    protected function loadRequest(Request $request)
    {
        $maskKeys = array_fill_keys(array_map('strtolower', array_merge(self::MASK_KEYS, $this->maskKeys)), true);
        $parameters = $this->maskParameters($request->except('_method', '_token'), $maskKeys);
        $json = json_encode($parameters);
        if ($json === false || strlen($json) > self::PARAMETER_LIMIT) {
            $truncated = [
                '__system_truncated__' => true,
                '__message__' => $json === false
                    ? 'Payload truncated because parameters could not be encoded safely.'
                    : 'Payload truncated due to excessive size ('.strlen($json).' bytes).',
                'parameter_count' => count($parameters),
                'retained_keys' => [],
            ];
            $size = strlen(json_encode($truncated));
            foreach ($parameters as $key => $value) {
                $encodedKey = json_encode($key);
                if ($encodedKey === false) {
                    continue;
                }
                $extra = strlen($encodedKey) + ($truncated['retained_keys'] === [] ? 0 : 1);
                if ($size + $extra > self::PARAMETER_LIMIT) {
                    break;
                }
                $truncated['retained_keys'][] = $key;
                $size += $extra;
            }
            $parameters = $truncated;
        }

        return [
            'type' => static::ID,
            'user_id' => $request->user()?->getId(),
            'method' => $request->method(),
            'url' => $request->fullUrl(),
            'parameters' => $parameters,
            'summary' => '',
            'data' => ['route' => $request->route()?->getName()],
            'target_id' => $this->getTargetId($request),
            'ipaddress' => $request->ip()
        ];
    }

    /**
     * Get targetId by log type
     *
     * @param Request $request request
     *
     * @return string
     */
    private function maskParameters(array $parameters, array $maskKeys): array
    {
        foreach ($parameters as $key => $value) {
            if (is_string($key) && isset($maskKeys[strtolower($key)])) {
                $parameters[$key] = $this->maskValue;
            } elseif (is_array($value)) {
                $parameters[$key] = $this->maskParameters($value, $maskKeys);
            }
        }

        return $parameters;
    }

    protected function getTargetId(Request $request)
    {
        return '';
    }
}
