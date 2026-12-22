<?php
/**
 * Handler.php
 *
 * PHP version 7
 *
 * @category    Exceptions
 * @package     App\Exceptions
 * @license     https://opensource.org/licenses/MIT MIT
 * @link        https://laravel.com
 */
namespace App\Exceptions;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;
use XePresenter;
use Xpressengine\Support\Exceptions\AccessDeniedHttpException;
use Xpressengine\Support\Exceptions\HttpXpressengineException;

/**
 * Class Handler
 *
 * @category    Exceptions
 * @package     App\Exceptions
 * @license     https://opensource.org/licenses/MIT MIT
 * @link        https://laravel.com
 */
final class Handler extends ExceptionHandler
{
    /**
     * A list of the exception types that are not reported.
     *
     * @var array
     */
    protected $dontReport = [
        HttpException::class,
        HttpXpressengineException::class,
        ModelNotFoundException::class,
    ];

    /**
     * Prepare exception for rendering.
     *
     * @param  Throwable  $e
     * @return Throwable
     */
    protected function prepareException(Throwable $e)
    {
        $original = $e;
        $e = parent::prepareException($e);

        if ($original instanceof ModelNotFoundException || $original instanceof NotFoundHttpException) {
            $e = new NotFoundHttpException('xe::pageNotFound', $original);
        } elseif ($original instanceof AuthorizationException) {
            $e = new AccessDeniedHttpException();
        } elseif ($original instanceof TokenMismatchException) {
            $e = new HttpException(419, 'xe::tokenMismatch', $original);
        }

        return $this->normalizeException($e);
    }

    /**
     * exception filter for send xpressengine message
     *
     * @param Throwable $e
     * @return Throwable
     */
    private function normalizeException(Throwable $e)
    {
        if ($e instanceof HttpXpressengineException) {
            $e->setMessage(
                xe_trans($e->getMessage(), $e->getArgs())
            );

            return $e;
        }

        if ($e instanceof HttpException) {
            $message = xe_trans($e->getMessage());

            if ($message === '') {
                $message = get_class($e);
            }

            return HttpXpressengineException::withMessage(
                $message,
                [],
                0,
                $e,
                $e->getHeaders(),
                $e->getStatusCode()
            );
        }

        if ($e->getPrevious() && $this->isHttpException($e->getPrevious())) {
            return $this->normalizeException(
                $e->getPrevious()
            );
        }

        return $e;
    }

    /**
     * Convert the given exception to an array.
     *
     * @param  Throwable  $e
     * @return array
     */
    protected function convertExceptionToArray(Throwable $e)
    {
        $arr = parent::convertExceptionToArray($e);

        if ($arr['message'] === 'Server Error') {
            $arr['message'] = xe_trans('xe::systemError');
        }

        return $arr;
    }

    /**
     * Prepare a response for the given exception.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  Throwable $e
     * @return \Symfony\Component\HttpFoundation\Response
     */
    protected function prepareResponse($request, Throwable $e)
    {
        if (!$this->isHttpException($e) && config('app.debug')) {
            return $this->toIlluminateResponse(
                $this->convertExceptionToResponse($e),
                $e
            );
        }

        if (!$this->isHttpException($e)) {
            $e = HttpXpressengineException::withMessage(
                xe_trans('xe::systemError'),
                [],
                0,
                $e,
                [],
                500
            );
        }

        return $this->runExceptionRenderingPipeline($request, $e);
    }

    /**
     * 세션이 아직 시작되지 않았으면 쿠키와 세션 미들웨어를 선행해 오류 뷰가 정상 렌더링되도록 한다.
     *
     * @return \Symfony\Component\HttpFoundation\Response
     */
    private function runExceptionRenderingPipeline(Request $request, HttpExceptionInterface $e)
    {
        // 테마 오류 뷰가 session/flash 상태를 기대하므로, 세션이 없으면 최소 미들웨어를 먼저 통과시킨다.
        $middleware = !session()->isStarted()
            ? [
                \App\Http\Middleware\EncryptCookies::class,
                \Illuminate\Session\Middleware\StartSession::class,
            ]
            : [];

        return (new \Illuminate\Pipeline\Pipeline($this->container))
            ->send($request)
            ->through($middleware)
            ->then(
                function ($request) use ($e) {
                    $response = $this->isFatalError($e) || !$this->withTheme()
                        ? $this->renderWithoutTheme($e)
                        : $this->renderWithTheme($e, $request);

                    return $this->toIlluminateResponse(
                        $response,
                        $e
                    );
                }
            );
    }

    /**
     * is fatal error
     *
     * @param Throwable $e
     * @return bool
     */
    private function isFatalError(Throwable $e): bool
    {
        return $e instanceof \Symfony\Component\ErrorHandler\Error\FatalError;
    }

    /**
     * Render the given HttpExceptionInterface.
     *
     * @param  HttpExceptionInterface  $e
     * @return \Symfony\Component\HttpFoundation\Response
     */
    private function renderWithoutTheme(HttpExceptionInterface $e)
    {
        return $this->buildViewResponse($e);
    }

    /**
     * Render the given HttpExceptionInterface.
     *
     * @param  HttpExceptionInterface $e
     * @param  Request $request
     * @return \Symfony\Component\HttpFoundation\Response
     */
    private function renderWithTheme(HttpExceptionInterface $e, Request $request)
    {
        $status = $e->getStatusCode();

        try {
            // JSON 응답은 테마 렌더링을 우회해 API 계약을 유지한다.
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $e->getMessage(),
                ], $status);
            }

            if ($status == 503) {
                // 503은 유지보수 화면을 우선 노출한다.
                $view = $this->buildViewResponse($e);
            } else {
                $view = $this->buildThemeResponse($e);
            }
        } catch (Throwable $renderError) {
            $view = $this->buildViewResponse($e);
        }

        $view->setStatusCode(
            $e->getStatusCode()
        );

        return $view;
    }

    /**
     * XE presenter를 사용해 테마가 적용된 오류 뷰를 구성한다.
     *
     * @return \Illuminate\Http\Response
     */
    private function buildThemeResponse(HttpExceptionInterface $e)
    {
        $status = $e->getStatusCode();
        $viewPath = $this->resolveErrorView($status);
        $path = $this->errorViewPath();

        XePresenter::setSkinTargetId(null);

        $view = XePresenter::make($viewPath, [
            'exception' => $e,
            'path' => $path,
            'xe' => true,
        ]);

        return response(
            $view,
            $status,
            $e->getHeaders()
        );
    }

    /**
     * 테마를 적용하지 않는 기본 오류 뷰를 구성한다.
     *
     * @return \Illuminate\Http\Response
     */
    private function buildViewResponse(HttpExceptionInterface $e)
    {
        $status = $e->getStatusCode();
        $viewPath = $this->resolveErrorView($status);
        $path = $this->errorViewPath();

        return response()->view(
            $viewPath,
            [
                'exception' => $e,
                'path' => $path,
                'xe' => false,
            ],
            $status,
            $e->getHeaders()
        );
    }

    /**
     * 존재하지 않는 상태 코드는 500 오류 뷰로 되돌린다.
     */
    private function resolveErrorView(int $status): string
    {
        $path = $this->errorViewPath();

        if (view()->exists("{$path}.{$status}") === false) {
            $status = 500;
        }

        return "{$path}.{$status}";
    }

    /**
     * Get view path for errors
     *
     * @return string
     */
    private function errorViewPath(): string
    {
        return config('view.error.path');
    }

    /**
     * Determine if use theme with error view
     *
     * @return bool
     */
    private function withTheme(): bool
    {
        return config('view.error.theme', true);
    }
}
