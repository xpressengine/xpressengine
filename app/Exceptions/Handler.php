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
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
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
    protected function prepareException(Throwable $e): Throwable
    {
        if ($e instanceof AuthorizationException && !$e->hasStatus()) {
            $e = new AccessDeniedHttpException(previous: $e);
        } elseif ($e instanceof TokenMismatchException) {
            $e = new HttpException(419, 'xe::tokenMismatch', $e);
        } else {
            $e = parent::prepareException($e);
        }

        return $this->normalizeException($e);
    }

    /**
     * exception filter for send xpressengine message
     *
     * @param Throwable $e
     * @return Throwable
     */
    private function normalizeException(Throwable $e): Throwable
    {
        // 뷰 예외로 감싸진 경우에도 HTTP 상태와 헤더는 원인 예외에서 가져온다.
        $http = $e instanceof HttpExceptionInterface ? $e : $e->getPrevious();

        if (!$http instanceof HttpExceptionInterface) {
            return $e;
        }

        $status = $http->getStatusCode();

        if ($status === 500 && !config('app.debug')) {
            $message = xe_trans('xe::systemError');
        } elseif ($http instanceof HttpXpressengineException) {
            $message = xe_trans($http->getMessage(), $http->getArgs());

            if ($http === $e) {
                $http->setMessage($message);

                return $http;
            }
        } elseif ($http instanceof NotFoundHttpException) {
            $message = xe_trans('xe::pageNotFound');
        } else {
            $message = xe_trans($http->getMessage());
        }

        if ($message === '') {
            $message = SymfonyResponse::$statusTexts[$status] ?? xe_trans('xe::systemError');
        }

        $class = $http instanceof HttpXpressengineException ? $http::class : HttpXpressengineException::class;

        return $class::withMessage($message, previous: $e, headers: $http->getHeaders(), statusCode: $status);
    }

    /**
     * Convert the given exception to an array.
     *
     * @param  Throwable  $e
     * @return array
     */
    protected function convertExceptionToArray(Throwable $e): array
    {
        $arr = parent::convertExceptionToArray($e);

        if ($arr['message'] === 'Server Error') {
            $arr['message'] = xe_trans('xe::systemError');
        }

        return $arr;
    }

    protected function unauthenticated($request, AuthenticationException $exception): SymfonyResponse
    {
        // 안전 모드에서는 일반 로그인 라우트를 등록하지 않는다.
        if ($request->routeIs('__safe_mode.*') && !$this->shouldReturnJson($request, $exception)) {
            return redirect()->guest(route('__safe_mode.auth'))->prepare($request);
        }

        return parent::unauthenticated($request, $exception)->prepare($request);
    }

    /**
     * 라우터 밖에서 발생한 예외도 HEAD 요청이면 본문을 보내지 않는다.
     */
    protected function prepareJsonResponse($request, Throwable $e): SymfonyResponse
    {
        return parent::prepareJsonResponse($request, $e)->withException($e)->prepare($request);
    }

    /**
     * Prepare a response for the given exception.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  Throwable $e
     * @return \Symfony\Component\HttpFoundation\Response
     */
    protected function prepareResponse($request, Throwable $e): SymfonyResponse
    {
        if (!$this->isHttpException($e) && config('app.debug')) {
            return parent::prepareResponse($request, $e);
        }

        if (!$this->isHttpException($e)) {
            $e = HttpXpressengineException::withMessage(xe_trans('xe::systemError'), previous: $e);
        }

        // Maintenance can run before installation, without an encryption key or a session.
        if ($e->getStatusCode() === 503) {
            return $this->buildViewResponse($e)->withException($e)->prepare($request);
        }

        return $this->runExceptionRenderingPipeline($request, $e)->prepare($request);
    }

    /**
     * 세션이 아직 시작되지 않았으면 쿠키와 세션 미들웨어를 선행해 오류 뷰가 정상 렌더링되도록 한다.
     *
     * @return \Symfony\Component\HttpFoundation\Response
     */
    private function runExceptionRenderingPipeline(Request $request, HttpExceptionInterface $e): SymfonyResponse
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
            ->then(function () use ($e) {
                return $this->renderErrorView($e)->withException($e);
            });
    }

    private function renderErrorView(HttpExceptionInterface $e): Response
    {
        if ($this->withTheme() && !$e->getPrevious() instanceof \Symfony\Component\ErrorHandler\Error\FatalError) {
            try {
                return $this->buildThemeResponse($e);
            } catch (Throwable) {
                return $this->buildViewResponse($e);
            }
        }

        return $this->buildViewResponse($e);
    }

    /**
     * XE presenter를 사용해 테마가 적용된 오류 뷰를 구성한다.
     *
     * @return \Illuminate\Http\Response
     */
    private function buildThemeResponse(HttpExceptionInterface $e): Response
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
    private function buildViewResponse(HttpExceptionInterface $e): Response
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
