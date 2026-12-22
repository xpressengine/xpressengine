<?php

/**
 * Class Handler
 *
 * @category    Exceptions
 * @package     App\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

/*
 * Original attribution and license notices:
 * @license https://opensource.org/licenses/MIT MIT
 * @link https://laravel.com
 */

namespace App\Exceptions;

use App\Facades\XePresenter;

use App\Http\Middleware\EncryptCookies;

use Illuminate\Auth\Access\AuthorizationException;

use Illuminate\Auth\AuthenticationException;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pipeline\Pipeline;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\ErrorHandler\Error\FatalError;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;
use Xpressengine\Interception\Debug\ProxyTraceFilter;
use Xpressengine\Support\Exceptions\AccessDeniedHttpException;
use Xpressengine\Support\Exceptions\HttpXpressengineException;

/**
 * Class Handler
 *
 * @category    Exceptions
 * @package     App\Exceptions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class Handler extends ExceptionHandler
{
    private bool $dispatchingPrepareEvent = false;

    protected $dontFlash = [
        'current_password', 'password', 'password_confirmation',
        'apis.google.secret', 'apis.naver.secret',
    ];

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

        $e = $this->prepareXpressengineException($e, parent::prepareException($e));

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
            return parent::convertExceptionToArray((new ProxyTraceFilter)->filter($e));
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
        $http = $e instanceof HttpExceptionInterface ? $e : null;

        return (new JsonResponse(
            $this->convertExceptionToArray($e),
            $http?->getStatusCode() ?? 500,
            $http?->getHeaders() ?? [],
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
     * @param Request $request
     * @param Throwable $e
     * @return SymfonyResponse
     */
    protected function prepareResponse($request, Throwable $e): SymfonyResponse
    {
        if (! $this->isHttpException($e)) {
            if ($this->debugEnabled()) {
                return parent::prepareResponse(
                    $request,
                    (new ProxyTraceFilter)->filter($e),
                );
            }

            $e = HttpXpressengineException::withMessage($this->systemErrorMessage(), previous: $e);
        }

        /** @var Throwable&HttpExceptionInterface $e */
        // 초기 부팅과 치명적 오류에서는 뷰나 세션을 새로 만들지 않는다.
        if (
            $this->isFatalError($e)
            || ! $this->container->bound('config')
            || ! $this->container->bound('session')
            || ! $this->container->bound('view')
            || ! config('session.driver')
        ) {
            return (new Response($this->renderExceptionWithSymfony($e, false), $e->getStatusCode(), $e->getHeaders()))
                ->withException($e);
        }

        if ($this->debugEnabled() && $e->getStatusCode() !== 503) {
            return (new Response(
                $this->renderExceptionContent((new ProxyTraceFilter)->filter($e)),
                $e->getStatusCode(),
                $e->getHeaders(),
            ))->withException($e);
        }

        // 설치 전 점검 화면은 암호화 키가 없어도 열려야 한다.
        if ($e->getStatusCode() === 503 || ! config('app.key')) {
            return $this->buildViewResponse($e, $request)->withException($e);
        }

        return $this->runExceptionRenderingPipeline($request, $e);
    }

    protected function convertExceptionToResponse(Throwable $e): SymfonyResponse
    {
        return parent::convertExceptionToResponse(
            (new ProxyTraceFilter)->filter($e),
        );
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
        $http = $e;

        while (! $http instanceof HttpExceptionInterface && $http->getPrevious() !== null) {
            $http = $http->getPrevious();
        }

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
        return $this->container->bound('config') && config('app.debug') === true;
    }

    private function systemErrorMessage(): string
    {
        return $this->container->bound('xe.translator') ? xe_trans('xe::systemError') : 'Server Error';
    }

    /**
     * 세션이 아직 시작되지 않았으면 쿠키와 세션 미들웨어를 선행해 오류 뷰가 정상 렌더링되도록 한다.
     *
     * @return SymfonyResponse
     */
    private function runExceptionRenderingPipeline(Request $request, HttpExceptionInterface $e): SymfonyResponse
    {
        return (new Pipeline($this->container))
            ->send($request)
            ->through($this->exceptionRenderingMiddleware($e))
            ->then(function (Request $request) use ($e): SymfonyResponse {
                // 치명적 오류이거나 테마를 사용할 수 없는 상태에서는 기본 오류 뷰로 안전하게 응답한다.
                $response = $this->isFatalError($e) || ! $this->withTheme()
                    ? $this->renderWithoutTheme($e, $request)
                    : $this->renderWithTheme($e, $request);

                return $response->withException($e);
            });
    }

    /**
     * XE presenter를 사용해 테마가 적용된 오류 뷰를 구성한다.
     *
     * @return Response
     */
    private function buildThemeResponse(HttpExceptionInterface $e, Request $request): Response
    {
        $status = $e->getStatusCode();

        $errorViewName = $this->resolveErrorView($status);

        XePresenter::resetSkinTargetId();

        $view = XePresenter::make(
            $errorViewName,
            $this->buildErrorViewData($e, $request, xe: true),
        );

        return response(
            $view->render(),
            $status,
            $e->getHeaders(),
        );
    }

    /**
     * 테마를 적용하지 않는 기본 오류 뷰를 구성한다.
     *
     * @return Response
     */
    private function buildViewResponse(HttpExceptionInterface $e, Request $request): Response
    {
        $status = $e->getStatusCode();

        return response()->view(
            $this->resolveErrorView($status),
            $this->buildErrorViewData($e, $request, xe: false),
            $status,
            $e->getHeaders(),
        );
    }

    /**
     * 존재하지 않는 상태 코드는 500 오류 뷰로 되돌린다.
     */
    private function resolveErrorView(int $status): string
    {
        $errorViewBasePath = $this->errorViewPath();

        if (view()->exists("{$errorViewBasePath}.{$status}") === false) {
            $status = 500;
        }

        return "{$errorViewBasePath}.{$status}";
    }

    /**
     * Get view path for errors
     *
     * @return string
     */
    private function errorViewPath(): string
    {
        return (string) config('view.error.path');
    }

    /**
     * Determine if use theme with error view
     *
     * @return bool
     */
    private function withTheme(): bool
    {
        return (bool) config('view.error.theme', true);
    }

    private function prepareXpressengineException(Throwable $original, Throwable $prepared): Throwable
    {
        if ($original instanceof ModelNotFoundException || $original instanceof NotFoundHttpException) {
            return new NotFoundHttpException('xe::pageNotFound', $original);
        }

        if ($original instanceof AuthorizationException && $original->hasStatus()) {
            return $this->prepareAuthorizationHttpException($original);
        }

        if ($original instanceof AuthorizationException) {
            return new AccessDeniedHttpException(previous: $original);
        }

        if ($original instanceof TokenMismatchException) {
            return new HttpException(
                statusCode: 419,
                message: 'xe::tokenMismatch',
                previous: $original,
            );
        }

        return $prepared;
    }

    private function prepareAuthorizationHttpException(AuthorizationException $e): HttpException
    {
        $status = $e->status();
        $responseMessage = $e->response()?->message();

        $defaultMessage = SymfonyResponse::$statusTexts[$status] ?? 'xe::accessDenied';
        $message = $responseMessage ?: $defaultMessage;

        return new HttpException(
            $status,
            $message,
            $e,
        );
    }

    private function exceptionRenderingMiddleware(HttpExceptionInterface $e): array
    {
        if ($this->isFatalError($e) || $this->container->bound('session') === false) {
            return [];
        }

        try {
            if (session()->isStarted()) {
                return [];
            }
        } catch (Throwable) {
            return [];
        }

        // 테마 오류 뷰가 session/flash 상태를 기대하므로, 세션이 없으면 최소 미들웨어를 먼저 통과시킨다.
        return [
            EncryptCookies::class,
            StartSession::class,
        ];
    }

    private function isFatalError(Throwable $e): bool
    {
        return $e instanceof FatalError
            || ($e->getPrevious() !== null && $this->isFatalError($e->getPrevious()));
    }

    private function renderWithoutTheme(HttpExceptionInterface $e, Request $request): Response
    {
        return $this->buildViewResponse($e, $request);
    }

    private function renderWithTheme(HttpExceptionInterface $e, Request $request): Response|JsonResponse
    {
        $status = $e->getStatusCode();

        try {
            // JSON 응답은 테마 렌더링을 우회해 API 계약을 유지한다.
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $e->getMessage(),
                ], $status, $e->getHeaders())->withException($e);
            }

            if ($status === SymfonyResponse::HTTP_SERVICE_UNAVAILABLE) {
                // 503은 유지보수 화면을 우선 노출한다.
                $view = $this->buildViewResponse($e, $request);
            } else {
                $view = $this->buildThemeResponse($e, $request);
            }
        } catch (Throwable) {
            $view = $this->buildViewResponse($e, $request);
        }

        $view->setStatusCode(
            $e->getStatusCode(),
        );

        return $view;
    }

    private function buildErrorViewData(HttpExceptionInterface $e, Request $request, bool $xe): array
    {
        $navigation = $this->resolveErrorBackNavigation($request);

        return [
            'exception' => $e,
            'path' => $this->errorViewPath(),
            'xe' => $xe,
            'errorBackUrl' => $navigation['url'],
            'errorBackLabelKey' => $navigation['useHomeLabel'] ? 'xe::goToHome' : 'xe::back',
        ];
    }

    private function resolveErrorBackNavigation(Request $request): array
    {
        $previousUrl = $this->resolvePreviousUrl($request);

        if ($previousUrl === null) {
            return [
                'url' => $this->errorHomeUrl($request),
                'useHomeLabel' => true,
            ];
        }

        $currentPath = $this->resolveUrlPath($request->fullUrl());
        $previousPath = $this->resolveUrlPath($previousUrl);
        $shouldGoHome = $currentPath === null || $previousPath === null || $currentPath === $previousPath;

        return [
            'url' => $shouldGoHome ? $this->errorHomeUrl($request) : $previousUrl,
            'useHomeLabel' => $shouldGoHome,
        ];
    }

    private function resolvePreviousUrl(Request $request): ?string
    {
        $previousUrl = trim((string) $request->headers->get('referer'));

        return $previousUrl !== '' ? $previousUrl : null;
    }

    private function resolveUrlPath(string $url): ?string
    {
        $path = parse_url($url, PHP_URL_PATH);

        return is_string($path) && $path !== '' ? $path : null;
    }

    private function errorHomeUrl(Request $request): string
    {
        $root = trim($request->root());

        return $root !== '' ? $root : '/';
    }
}
