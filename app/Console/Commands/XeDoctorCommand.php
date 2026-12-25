<?php

/**
 * Class XeDoctorCommand
 *
 * @category    Console
 * @package     App\Console\Commands
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Contracts\Filesystem\FileNotFoundException;
use JsonException;
use Xpressengine\Doctor\Diagnostics\Doctor;
use Xpressengine\Doctor\Diagnostics\DoctorCheck;
use Xpressengine\Doctor\Diagnostics\DoctorReport;
use Xpressengine\Foundation\Operator;

/**
 * Class XeDoctorCommand
 *
 * XE 설치와 운영에 필요한 로컬 런타임 요구사항을 진단한다.
 *
 * - Artisan 입출력 옵션을 Doctor 모듈의 진단 서비스 호출로 변환한다.
 * - 진단 규칙 자체는 Diagnostics 계층에 두고, 이 클래스는 표현 형식과 종료 코드만 결정한다.
 *
 * @category    Console
 * @package     App\Console\Commands
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[Signature('xe:doctor
    {--json : Output the report as JSON}
    {--no-database : Skip the database connection check}
    {--check-plugin-repository : Check outbound HTTPS access to the plugin repository}
    {--check-release-server : Check outbound HTTPS access to the core release server}
    {--check-disk-space : Check whether the project filesystem has enough free space}
    {--check-database-engine : Check whether InnoDB support is available}
    {--fail-on-warning : Return a failure exit code when warnings are found}')]
#[Description('Diagnose XpressEngine installation and runtime requirements')]
final class XeDoctorCommand extends Command
{
    /**
     * Doctor 진단 규칙 구현을 커맨드 입출력 경계에 주입한다.
     */
    public function __construct(
        private readonly Doctor $doctor,
    ) {
        parent::__construct();
    }

    /**
     * @throws JsonException JSON 출력 계약을 직렬화할 수 없는 비정상 상태일 때 발생한다.
     * @throws FileNotFoundException
     */
    public function handle(Operator $operator): int
    {
        $doctorReport = $this->doctor->inspect(
            checkDatabase: $this->shouldCheckDatabase(),
            checkPluginRepository: $this->shouldCheckPluginRepository(),
            checkReleaseServer: $this->shouldCheckReleaseServer(),
            checkDiskSpace: $this->shouldCheckDiskSpace(),
            checkDatabaseEngine: $this->shouldCheckDatabaseEngine(),
            operator: $operator,
        );

        if ($this->option('json')) {
            $this->line($this->encodeJson($doctorReport));
        } else {
            $this->renderTable($doctorReport);
        }

        return $this->exitCode($doctorReport);
    }

    /**
     * 데이터베이스 연결 진단을 실행할지 옵션에서 해석한다.
     */
    private function shouldCheckDatabase(): bool
    {
        return ! $this->option('no-database');
    }

    /**
     * 플러그인 저장소 외부 통신 진단 실행 여부를 옵션에서 해석한다.
     */
    private function shouldCheckPluginRepository(): bool
    {
        return (bool) $this->option('check-plugin-repository');
    }

    /**
     * 코어 릴리즈 서버 외부 통신 진단 실행 여부를 옵션에서 해석한다.
     */
    private function shouldCheckReleaseServer(): bool
    {
        return (bool) $this->option('check-release-server');
    }

    /**
     * 디스크 여유 공간 진단 실행 여부를 옵션에서 해석한다.
     */
    private function shouldCheckDiskSpace(): bool
    {
        return (bool) $this->option('check-disk-space');
    }

    /**
     * InnoDB 지원 진단 실행 여부를 옵션에서 해석한다.
     */
    private function shouldCheckDatabaseEngine(): bool
    {
        return (bool) $this->option('check-database-engine');
    }

    /**
     * Command와 테스트가 공유하는 DoctorReport 직렬화 계약을 JSON 문자열로 변환한다.
     *
     * @throws JsonException
     */
    private function encodeJson(DoctorReport $doctorReport): string
    {
        return json_encode(
            $doctorReport->toArray(),
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
        );
    }

    /**
     * 표 형태 출력에서 상태/상세/권장 조치를 고정 순서로 보여준다.
     */
    private function renderTable(DoctorReport $doctorReport): void
    {
        $this->components->info('XpressEngine doctor');

        $this->table(
            [
                'Status',
                'Check',
                'Detail',
                'Recommendation',
            ],
            array_map(
                static fn (DoctorCheck $doctorCheck): array => [
                    $doctorCheck->status->label(),
                    $doctorCheck->name,
                    $doctorCheck->detail,
                    $doctorCheck->recommendation ?? '',
                ],
                $doctorReport->checks(),
            ),
        );

        $summary = $doctorReport->summary();

        $this->line(sprintf(
            'Summary: %d ok, %d warning, %d error, %d skipped',
            $summary['ok'],
            $summary['warning'],
            $summary['error'],
            $summary['skipped'],
        ));
    }

    /**
     * 실패/경고 정책을 종료 코드로 정규화한다.
     */
    private function exitCode(DoctorReport $doctorReport): int
    {
        if ($doctorReport->hasErrors()) {
            return self::FAILURE;
        }

        if ($this->option('fail-on-warning') && $doctorReport->hasWarnings()) {
            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
