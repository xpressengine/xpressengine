<?php

/**
 * Presenter
 *
 * PHP version 7
 *
 * @category  Presenter
 * @package   Xpressengine\Presenter
 * @author    XE Developers <developers@xpressengine.com>
 * @copyright 2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license   http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link      https://xpressengine.io
 */
namespace Xpressengine\Presenter;

use Illuminate\Http\RedirectResponse as BaseRedirectResponse;
use Illuminate\Http\Request as LaravelRequest;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Request;

/**
 * RedirectResponse
 *
 * @category  Presenter
 * @package   Xpressengine\Presenter
 * @author    XE Developers <developers@xpressengine.com>
 * @copyright 2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license   http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link      https://xpressengine.io
 */
class RedirectResponse extends BaseRedirectResponse
{
    /** @var array data */
    protected $data = [];

    /**
     * set data
     *
     * @param array $data data
     * @return $this
     */
    public function setData(array $data = [])
    {
        $this->data = array_merge($data, $this->data);

        return $this;
    }

    /**
     * 요청 포멧이 html 이 아닐 경우 redirect 하지 않고 데이터 형식으로 결과 출력
     *
     * @param Request $request request
     * @return static
     */
    public function prepare(Request $request): static
    {
        $format = $request instanceof LaravelRequest ? $request->format() : $request->getPreferredFormat();

        if ($format === 'json') {
            $data = array_merge($this->data, [
                'links' => [
                    'rel' => 'self',
                    'href' => $this->targetUrl,
                ],
            ]);

            $content = json_encode($data);

            if ($content === false) {
                throw new InvalidArgumentException(json_last_error_msg());
            }

            $this->original = $data;
            $this->setStatusCode(self::HTTP_OK);
            $this->headers->remove('Location');
            $this->headers->remove('Content-Length');
            $this->headers->set('Content-Type', 'application/json');
            $this->setContent($content);
        }

        return parent::prepare($request);
    }
}
