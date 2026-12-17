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
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\ErrorHandler\Error\FatalError;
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
    private bool $dispatchingPrepareEvent = false;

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
     * @param Throwable $e
     * @return Throwable
     */
    protected function prepareException(Throwable $e): Throwable
    {
        $this->dispatchPrepareEvent('exception.handler:prepare.before', $e);

        if ($e instanceof AuthorizationException && ! $e->hasStatus()) {
            $e = new AccessDeniedHttpException(previous: $e);
        } elseif ($e instanceof TokenMismatchException) {
            $e = new HttpException(419, 'xe::tokenMismatch', $e);
        } else {
            $e = parent::prepareException($e);
        }

        $e = $this->normalizeException($e);
        $this->dispatchPrepareEvent('exception.handler:prepare.after', $e);

        return $e;
    }

    /**
     * Convert the given exception to an array.
     *
     * @param Throwable $e
     * @return array
     */
    protected function convertExceptionToArray(Throwable $e): array
    {
        if ($this->debugEnabled()) {
            return parent::convertExceptionToArray($e);
        }

        return ['message' => $this->isHttpException($e) ? $e->getMessage() : $this->systemErrorMessage()];
    }

    protected function unauthenticated($request, AuthenticationException $exception): SymfonyResponse
    {
        // 안전 모드에서는 일반 로그인 라우트를 등록하지 않는다.
        if (
            $request->routeIs('__safe_mode.*')
            && ! $this->shouldReturnJson($request, $exception)
        ) {
            return redirect()->guest(route('__safe_mode.auth'));
        }

        return parent::unauthenticated($request, $exception);
    }

    /**
     * 초기 부팅 중에는 응답 팩터리가 의존하는 뷰 서비스가 아직 없다.
     */
    protected function prepareJsonResponse($request, Throwable $e): JsonResponse
    {
        $http = $e instanceof HttpExceptionInterface;

        return (new JsonResponse(
            $this->convertExceptionToArray($e),
            $http ? $e->getStatusCode() : 500,
            $http ? $e->getHeaders() : [],
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES,
        ))->withException($e);
    }

    /**
     * 라우터 밖에서 발생한 예외도 최종 응답이 HEAD 요청이면 본문을 보내지 않는다.
     */
    protected function finalizeRenderedResponse($request, $response, Throwable $e): SymfonyResponse
    {
        return parent::finalizeRenderedResponse($request, $response, $e)->prepare($request);
    }

    /**
     * Prepare a response for the given exception.
     *
     * @param \Illuminate\Http\Request $request
     * @param Throwable $e
     * @return \Symfony\Component\HttpFoundation\Response
     */
    protected function prepareResponse($request, Throwable $e): SymfonyResponse
    {
        if (! $this->isHttpException($e)) {
            if ($this->debugEnabled()) {
                return parent::prepareResponse($request, $e);
            }

            $e = HttpXpressengineException::withMessage($this->systemErrorMessage(), previous: $e);
        }

        // 초기 부팅과 치명적 오류에서는 뷰나 세션을 새로 만들지 않는다.
        if ($e->getPrevious() instanceof FatalError
            || ! $this->container->bound('config')
            || ! $this->container->bound('session')
            || ! $this->container->bound('view')
            || ! config('session.driver')) {
            return (new Response($this->renderExceptionWithSymfony($e, false), $e->getStatusCode(), $e->getHeaders()))
                ->withException($e);
        }

        // 설치 전 점검 화면은 암호화 키가 없어도 열려야 한다.
        if ($e->getStatusCode() === 503 || ! config('app.key')) {
            return $this->buildViewResponse($e)->withException($e);
        }

        return $this->runExceptionRenderingPipeline($request, $e);
    }

    private function dispatchPrepareEvent(string $event, Throwable $e): void
    {
        if ($this->dispatchingPrepareEvent || ! $this->container->bound('events')) {
            return;
        }

        $this->dispatchingPrepareEvent = true;

        try {
            $this->container->make('events')->dispatch($event, [$e]);
        } catch (Throwable) {
            // 예외 처리 중 구독자 오류로 원래 응답을 덮어쓰지 않는다.
        } finally {
            $this->dispatchingPrepareEvent = false;
        }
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

        if (! $http instanceof HttpExceptionInterface) {
            return $e;
        }

        $status = $http->getStatusCode();

        if ($status >= 500 && ! $this->debugEnabled()) {
            $message = $status === 500
                ? $this->systemErrorMessage()
                : (SymfonyResponse::$statusTexts[$status] ?? 'Server Error');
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

    private function debugEnabled(): bool
    {
        return $this->container->bound('config') && config('app.debug');
    }

    private function systemErrorMessage(): string
    {
        return $this->container->bound('xe.translator') ? xe_trans('xe::systemError') : 'Server Error';
    }

    /**
     * 세션이 아직 시작되지 않았으면 쿠키와 세션 미들웨어를 선행해 오류 뷰가 정상 렌더링되도록 한다.
     *
     * @return \Symfony\Component\HttpFoundation\Response
     */
    private function runExceptionRenderingPipeline(Request $request, HttpExceptionInterface $e): SymfonyResponse
    {
        $session = $request->hasSession() ? $request->session() : $this->container->make('session');

        if ($session->isStarted()) {
            return $this->renderErrorView($e)->withException($e);
        }

        return (new \Illuminate\Pipeline\Pipeline($this->container))
            ->send($request)
            ->through([
                \App\Http\Middleware\EncryptCookies::class,
                \Illuminate\Session\Middleware\StartSession::class,
            ])
            ->then(function () use ($e) {
                return $this->renderErrorView($e)->withException($e);
            });
    }

    private function renderErrorView(HttpExceptionInterface $e): Response
    {
        if ($this->withTheme()) {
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
            $e->getHeaders(),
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
            $e->getHeaders(),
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
