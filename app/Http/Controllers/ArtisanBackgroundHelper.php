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

use Illuminate\Process\Exceptions\ProcessTimedOutException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use LogicException;
use RuntimeException;
use Symfony\Component\Process\Exception\ProcessTimedOutException as SymfonyTimeoutException;
use Symfony\Component\Process\PhpExecutableFinder;
use ValueError;
use Xpressengine\Foundation\Operator;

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
        return config('xe.console_allow_url_fopen')
            && (new PhpExecutableFinder)->find(false) !== false;
    }

    /**
     * Run artisan command
     *
     * @param string $command artisan command
     * @param array $parameters parameters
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
                    $parameters,
                );
            },
        );
    }

    /**
     * Run artisan command on application
     *
     * @param string $command artisan command
     * @param array $parameters parameters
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
     * @param string $command artisan command
     * @param array $parameters parameters
     * @return int
     */
    protected function runByProcess(string $command, array $parameters): int
    {
        $php = (new PhpExecutableFinder)->find(false);
        $artisan = defined('ARTISAN_BINARY') ? ARTISAN_BINARY : 'artisan';

        if (! preg_match('~^(?:[A-Za-z]:)?[/\\\\]~', $artisan)) {
            $artisan = base_path($artisan);
        }

        if (! $php || ! is_file($artisan) || ! is_readable($artisan)) {
            Log::error('Artisan executable unavailable.', ['command' => $command]);

            return 1;
        }

        try {
            // 입출력을 분리하고 요청 종료 시 Symfony가 자식 프로세스를 중단하지 않도록 한다.
            $process = Process::path(base_path())
                ->quietly()
                ->options(['create_new_console' => true])
                ->timeout(3)
                ->start($this->buildProcessArguments($php, $artisan, $command, $parameters));

            if ($process->running()) {
                return 0;
            }

            // 이미 종료된 프로세스의 결과만 수집한다.
            $result = $process->wait()->exitCode() ?? 1;

            if ($result !== 0) {
                Log::error('Artisan exited at startup.', [
                    'command' => $command,
                    'exit' => $result,
                ]);
            }

            return $result;
        } catch (ProcessTimedOutException|SymfonyTimeoutException $e) {
            // start()는 Symfony 예외를 직접 던진다. 시작 여부가 불확실하므로 재시도하지 않는다.
            Log::warning('Artisan startup timed out.', ['command' => $command]);

            return 124;
        } catch (RuntimeException|LogicException|ValueError $e) {
            Log::error('Unable to start Artisan.', [
                'command' => $command,
                'error' => $e::class,
            ]);

            return 1;
        }
    }

    /**
     * 시작에 실패한 대기 작업만 종료하고 자식 프로세스가 잡은 잠금은 유지한다.
     */
    private function runArtisanOperation(Operator $operator, string $command, array $parameters): void
    {
        $operator->save();
        $id = $operator->getId();
        $parameters['--operation-id'] = $id;

        $this->runArtisan($command, $parameters, function (int $result) use ($operator, $id, $command) {
            if ($result === 0) {
                return;
            }

            $logFile = 'logs/operation-'.now()->format('YmdHis-u').'-'.$id.'.log';

            if ($operator->failPending($id, $logFile)) {
                file_put_contents(
                    storage_path($logFile),
                    "Unable to start Artisan command [{$command}] (exit {$result}).\n",
                );
            }
        });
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
    private function callArtisanCallback(
        ?callable $callback,
        int $result,
        string $command,
        array $parameters,
    ): void {
        if ($callback === null) {
            return;
        }

        call_user_func($callback, $result, $command, $parameters);
    }

    /**
     * 셸을 거치지 않고 빈 문자열과 0을 포함한 인자를 그대로 전달한다.
     */
    private function buildProcessArguments(
        string $php,
        string $artisan,
        string $command,
        array $parameters,
    ): array {
        $arguments = [
            $php,
            $artisan,
            $command,
        ];

        $trailing = [];

        foreach ($parameters as $key => $value) {
            foreach (Arr::wrap($value) as $item) {
                if ($item === false) {
                    continue;
                }

                if ($item === true) {
                    $arguments[] = $key;
                } elseif (str_starts_with($key, '-')) {
                    $arguments[] = $key.'='.$item;
                } elseif ($trailing || str_starts_with($item, '-')) {
                    // 대시로 시작하는 위치 인자부터는 모든 옵션 뒤로 보낸다.
                    $trailing[] = (string) $item;
                } else {
                    $arguments[] = (string) $item;
                }
            }
        }

        if ($trailing) {
            array_push($arguments, '--', ...$trailing);
        }

        return $arguments;
    }
}
