<?php

/**
 * Class LangPreprocessor
 *
 * @category    Middleware
 * @package     App\Http\Middleware
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Response;
use Xpressengine\Http\Request;
use Xpressengine\Translation\Translator;
use Xpressengine\User\Rating;

/**
 * Class LangPreprocessor
 *
 * @category    Middleware
 * @package     App\Http\Middleware
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class LangPreprocessor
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
     * @param Closure $next to be called next
     *
     * @return Response
     *
     * @throws BindingResolutionException
     */
    public function handle(Request $request, Closure $next)
    {
        if (! $this->available($request)) {
            return $next($request);
        }

        // LangRequired and getPreprocessorValues still need the editor fields during dispatch.
        $editors = $this->prepare($request);
        $response = $next($request);

        $this->conduct($request, $editors);

        return $response;
    }

    /**
     * Indicate it is available.
     *
     * @return bool
     *
     * @throws BindingResolutionException
     */
    private function available(Request $request)
    {
        if (! $request->has(Translator::PREPROCESSOR_FLAG)) {
            return false;
        }

        return in_array($this->app->make('auth')->user()->getRating(), [
            Rating::SUPER,
            Rating::MANAGER,
        ]);
    }

    /**
     * Pair the editor fields by sequence before merging their persistent keys.
     *
     * @return array
     *
     * @throws BindingResolutionException
     */
    private function prepare(Request $request)
    {
        $translator = $this->app->make(Translator::class);
        $editors = [];

        foreach ($request->all() as $fieldName => $value) {
            $segments = $translator->parsePreprocessor($fieldName);

            if (! isset($segments[2])) {
                continue;
            }

            [, $sequence, $command] = $segments;

            if ($command === 'locale' && isset($segments[3])) {
                $editors[$sequence]['locales'][$segments[3]] = $fieldName;
            } elseif (in_array($command, [
                'name',
                'key',
                'multiline',
            ], true)) {
                $editors[$sequence][$command] = $value;
            }
        }

        $translationKeys = [];

        foreach ($editors as $sequence => $editor) {
            if (! isset($editor['name'], $editor['locales'])) {
                unset($editors[$sequence]);

                continue;
            }

            $key = ! empty($editor['key']) ? $editor['key'] : $translator->genUserKey();
            $editors[$sequence]['key'] = $key;
            $translationKeys[$editor['name']] = $key;
        }
        $request->merge($translationKeys);

        return $editors;
    }

    /**
     * Read the translated text after downstream input purification.
     *
     * @throws BindingResolutionException
     */
    private function conduct(Request $request, array $editors)
    {
        // Dispatch can consume the flag or change the authenticated user.
        if (! $this->available($request)) {
            return;
        }

        $requestFields = $request->all();

        foreach ($editors as $editor) {
            foreach ($editor['locales'] as $locale => $fieldName) {
                if (array_key_exists($fieldName, $requestFields)) {
                    $this->app->make(Translator::class)->save(
                        $editor['key'],
                        $locale,
                        $requestFields[$fieldName],
                        isset($editor['multiline']),
                    );
                }
            }
        }
    }
}
