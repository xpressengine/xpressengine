<?php
/**
 * ArtisanBackgroundHelper.php
 *
 * PHP version 7
 *
 * @category    Commands
 * @package     App\Console\Commands
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */

namespace App\Http\Controllers;

use Illuminate\Console\Application;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Arr;
use Illuminate\Support\ProcessUtils;
use Illuminate\Support\Str;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

/**
 * Trait ArtisanBackgroundHelper
 *
 * @category    Commands
 * @package     App\Console\Commands
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
trait ArtisanBackgroundHelper
{
    /**
     * Determine if the php binary is available
     *
     * @return bool
     */
    public function availableProcess(): bool
    {
        return $this->hasPhpBinary()
            && $this->allowsConsoleUrlFopen();
    }

    /**
     * Artisan 백그라운드 실행에 사용할 PHP 바이너리 탐색 결과를 확인한다.
     */
    private function hasPhpBinary(): bool
    {
        return Application::phpBinary() != false;
    }

    /**
     * 콘솔 명령의 url_fopen 기반 프로세스 실행 허용 여부를 설정에서 조회한다.
     */
    private function allowsConsoleUrlFopen(): bool
    {
        return (bool) config('xe.console_allow_url_fopen');
    }

    /**
     * Run artisan command
     *
     * @param string   $command    artisan command
     * @param array    $parameters parameters
     * @param callable|null $callback callback
     * @return void
     */
    public function runArtisan(string $command, array $parameters = [], ?callable $callback = null): void
    {
        app()->terminating(
            function () use ($command, $parameters, $callback) {
                $result = $this->runArtisanCommand($command, $parameters);

                $this->callArtisanCallback(
                    $callback,
                    $result,
                    $command,
                    $parameters
                );
            }
        );
    }

    /**
     * 실행 환경에 맞는 Artisan 실행 경로를 선택한다.
     */
    private function runArtisanCommand(string $command, array $parameters): int
    {
        if ($this->availableProcess()) {
            return $this->runByProcess($command, $parameters);
        }

        return $this->runByApp($command, $parameters);
    }

    /**
     * Artisan 실행 결과를 호출자 콜백에 전달한다.
     */
    private function callArtisanCallback(?callable $callback, int $result, string $command, array $parameters): void
    {
        if ($callback === null) {
            return;
        }

        call_user_func($callback, $result, $command, $parameters);
    }

    /**
     * Run artisan command on application
     *
     * @param string $command    artisan command
     * @param array  $parameters parameters
     * @return int
     */
    protected function runByApp(string $command, array $parameters): int
    {
        ignore_user_abort(true);

        return Artisan::call($command, $parameters);
    }

    /**
     * Run artisan command by the process
     *
     * @param string $command    artisan command
     * @param array  $parameters parameters
     * @return int
     */
    protected function runByProcess(string $command, array $parameters): int
    {
        $commandLine = $this->buildBackgroundCommandLine(
            $command,
            $parameters
        );

        try {
            // 백그라운드 명령 시작 여부만 확인하므로 Symfony Process 대기 시간은 짧게 제한한다.
            return Process::fromShellCommandline($commandLine, base_path(), getenv(), null, 3)->run();
        } catch (ProcessTimedOutException $e) {
            // 백그라운드 실행 타임아웃은 호출자에게 예외로 전파하지 않는다.
            return 0;
        }
    }

    /**
     * OS별 백그라운드 실행 형식을 적용한 Artisan 명령 문자열을 구성한다.
     */
    private function buildBackgroundCommandLine(string $command, array $parameters): string
    {
        $commandLine = $this->buildArtisanCommandLine($command, $parameters);

        if (windows_os()) {
            // Windows에서는 start 명령으로 새 프로세스에서 Artisan을 실행한다.
            return 'start "" '.$commandLine;
        }

        // Unix 계열에서는 출력을 병합하고 백그라운드로 실행한다.
        return $commandLine.' 2>&1 &';
    }

    /**
     * Artisan 실행 파일과 인자를 하나의 셸 명령 문자열로 조합한다.
     */
    private function buildArtisanCommandLine(string $command, array $parameters): string
    {
        $processArguments = array_filter(
            $this->buildProcessArguments($command, $parameters)
        );

        return Application::formatCommandString(
            implode(' ', $processArguments)
        );
    }

    /**
     * Artisan 명령과 파라미터 목록을 셸 인자 배열로 펼친다.
     */
    private function buildProcessArguments(string $command, array $parameters): array
    {
        $arguments = [$command];

        foreach ($parameters as $key => $value) {
            foreach (Arr::wrap($value) as $item) {
                $arguments[] = $this->buildProcessParameter($key, $item);
            }
        }

        return $arguments;
    }

    /**
     * Build the parameter for the process
     *
     * @param string $key   parameter key
     * @param mixed  $value parameter value
     * @return int|null|string
     */
    private function buildProcessParameter(string $key, $value)
    {
        if (is_bool($value)) {
            return $value === true ? $key : null;
        }

        // 숫자 인자는 그대로 유지하고 문자열 인자만 셸 실행에 맞게 이스케이프한다.
        $escapedValue = is_int($value)
            ? $value
            : ProcessUtils::escapeArgument($value);

        // 옵션 키가 아니면 값을 위치 인자로 전달한다.
        if (!Str::startsWith($key, '-')) {
            return $escapedValue;
        }

        return $key.'='.$escapedValue;
    }
}
