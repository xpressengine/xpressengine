<?php
/**
 * VerifyCsrfToken.php
 *
 * PHP version 7
 *
 * @category    Middleware
 * @package     App\Http\Middleware
 * @license     https://opensource.org/licenses/MIT MIT
 * @link        https://laravel.com
 */
namespace App\Http\Middleware;

use Closure;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

/**
 * Class VerifyCsrfToken
 *
 * @category    Middleware
 * @package     App\Http\Middleware
 * @license     https://opensource.org/licenses/MIT MIT
 * @link        https://laravel.com
 */
class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array
     */
    protected $except = [
      '/plugin/pos/api/login',
    ];

    /**
     * Excepted routes
     *
     * @var array
     */
    protected static $additionalExcept = [];

    /**
     * Handle an incoming request.
     *
     * @param \Illuminate\Http\Request $request request
     * @param Closure                  $next    to be called next
     * @return \Symfony\Component\HttpFoundation\Response
     * @throws \Illuminate\Session\TokenMismatchException
     */
    public function handle($request, Closure $next)
    {
        $originalExcept = $this->except;

        $this->except = array_values(array_unique(array_merge(
            $originalExcept,
            static::$additionalExcept
        )));

        try {
            return parent::handle($request, $next);
        } finally {
            $this->except = $originalExcept;
        }
    }

    /**
     * Register the route for excepted.
     *
     * @param string $path route path
     * @return void
     */
    public static function setExcept($path)
    {
        if (empty($path)) {
            return;
        }

        static::$additionalExcept = array_values(array_unique(array_merge(
            static::$additionalExcept,
            [$path]
        )));
    }

    /**
     * Unregister the route for excepted.
     *
     * @param string $path route path
     * @return void
     */
    public static function unsetExcept($path)
    {
        static::$additionalExcept = array_values(array_filter(
            static::$additionalExcept,
            function ($exceptPath) use ($path) {
                return $exceptPath !== $path;
            }
        ));
    }
}
