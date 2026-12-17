<?php
/**
 * LangPreprocessor.php
 *
 * PHP version 7
 *
 * @category    Middleware
 * @package     App\Http\Middleware
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */

namespace App\Http\Middleware;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Response;
use Closure;
use Xpressengine\Http\Request;
use Xpressengine\Translation\Translator;
use Xpressengine\User\Rating;

/**
 * Class LangPreprocessor
 *
 * @category    Middleware
 * @package     App\Http\Middleware
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
class LangPreprocessor
{
    /**
     * Application instance
     *
     * @var Application
     */
    private $app;

    /**
     * LangPreprocessor constructor.
     *
     * @param Application $app Application instance
     */
    public function __construct(Application $app)
    {
        $this->app = $app;
    }

    /**
     * Handle an incoming request.
     *
     * @param Request $request request
     * @param Closure $next    to be called next
     * @return Response
     */
    public function handle(Request $request, Closure $next)
    {
        if (!$request->has(Translator::PREPROCESSOR_FLAG) || !$this->available()) {
            return $next($request);
        }

        // LangRequired and getPreprocessorValues still need the editor fields during dispatch.
        $editors = $this->prepare($request);
        $response = $next($request);

        if ($request->has(Translator::PREPROCESSOR_FLAG) && $this->available()) {
            $this->conduct($request, $editors);
        }

        return $response;
    }

    /**
     * Indicate it is available.
     *
     * @return bool
     */
    private function available()
    {
        return in_array($this->app['auth']->user()->getRating(), [Rating::SUPER, Rating::MANAGER]);
    }

    /**
     * Pair the editor fields by sequence before merging their persistent keys.
     *
     * @return array
     */
    private function prepare(Request $request)
    {
        $translator = $this->app['xe.translator'];
        $editors = [];
        foreach ($request->all() as $field => $value) {
            $params = $translator->parsePreprocessor($field);
            if (!isset($params[2])) {
                continue;
            }

            [, $seq, $command] = $params;
            if ($command === 'locale' && isset($params[3])) {
                $editors[$seq]['locales'][$params[3]] = $field;
            } elseif (in_array($command, ['name', 'key', 'multiline'], true)) {
                $editors[$seq][$command] = $value;
            }
        }

        $keys = [];
        foreach ($editors as $seq => $editor) {
            if (!isset($editor['name'], $editor['locales'])) {
                unset($editors[$seq]);
                continue;
            }

            $key = !empty($editor['key']) ? $editor['key'] : $translator->genUserKey();
            $editors[$seq]['key'] = $key;
            $keys[$editor['name']] = $key;
        }
        $request->merge($keys);

        return $editors;
    }

    /**
     * Read the translated text after downstream input purification.
     */
    private function conduct(Request $request, array $editors)
    {
        $fields = $request->all();
        foreach ($editors as $editor) {
            foreach ($editor['locales'] as $locale => $field) {
                if (array_key_exists($field, $fields)) {
                    $this->app['xe.translator']->save(
                        $editor['key'],
                        $locale,
                        $fields[$field],
                        isset($editor['multiline'])
                    );
                }
            }
        }
    }
}
