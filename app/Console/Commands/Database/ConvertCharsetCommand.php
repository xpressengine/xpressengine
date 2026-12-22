<?php

/**
 * Class ConvertCharsetCommand
 *
 * @category    Console
 * @package     App\Console\Commands\Database
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Console\Commands\Database;

use App\Console\Commands\Concerns\UsesDoctorPreflight;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use RuntimeException;
use Xpressengine\Database\DatabaseHandler;

/**
 * XE가 사용하는 데이터베이스와 테이블의 문자셋/Collation을 변환한다.
 *
 * - 현재 기본 DB connection의 database 이름을 해석한다.
 * - 명령 인자로 전달된 charset/collation 값을 SQL에 사용할 수 있는 형태로 검증한다.
 * - database 기본 문자셋과 소속 테이블 문자셋을 같은 값으로 변환한다.
 *
 * @category    Console
 * @package     App\Console\Commands\Database
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://xpressengine.io
 */
#[Signature('xe:convert-charset
    {charset=utf8mb4 : Specify the charset for converting}
    {collation=utf8mb4_unicode_ci : Specify the collation for converting}')]
#[Description('Convert database character set and collation')]
final class ConvertCharsetCommand extends Command
{
    use UsesDoctorPreflight;



    /**
     * XE database connection과 raw query 실행을 담당한다.
     */
    private DatabaseHandler $databaseHandler;

    /**
     * database connection 설정을 조회한다.
     */
    private ConfigRepository $config;

    /**
     * 문자셋 변환 명령에 필요한 Laravel/XE 협력자를 주입한다.
     */
    public function __construct(DatabaseHandler $databaseHandler, ConfigRepository $config)
    {
        parent::__construct();

        $this->databaseHandler = $databaseHandler;
        $this->config = $config;
    }

    /**
     * 현재 기본 connection의 database와 테이블 문자셋을 변환한다.
     */
    public function handle(): int
    {
        $charset = $this->resolveCharsetInput();
        $collation = $this->resolveCollationInput();

        if (! $this->runDoctorPreflight(
            checkDatabase: true,
            failureMessage: 'Database charset conversion preflight failed. Resolve doctor errors and retry.',
            throwOnFailure: false,
        )) {
            return self::FAILURE;
        }

        $databaseName = $this->resolveDatabaseName();

        $this->convertDatabaseCharset($databaseName, $charset, $collation);
        $this->convertDatabaseTablesCharset($databaseName, $charset, $collation);

        return self::SUCCESS;
    }

    /**
     * Laravel 기본 connection에 설정된 database 이름을 반환한다.
     */
    private function resolveDatabaseName(): string
    {
        $connectionName = (string) $this->config->get('database.default');
        $databaseName = $this->config->get("database.connections.{$connectionName}.database");

        if (! $databaseName) {
            throw new RuntimeException(
                "Database name is not configured for connection [{$connectionName}].",
            );
        }

        return (string) $databaseName;
    }

    /**
     * 명령 charset 인자를 SQL character set 이름으로 사용할 수 있게 검증한다.
     */
    private function resolveCharsetInput(): string
    {
        return $this->sanitizeSqlName(
            (string) $this->argument('charset'),
            'charset',
        );
    }

    /**
     * 명령 collation 인자를 SQL collation 이름으로 사용할 수 있게 검증한다.
     */
    private function resolveCollationInput(): string
    {
        return $this->sanitizeSqlName(
            (string) $this->argument('collation'),
            'collation',
        );
    }

    /**
     * SQL keyword 위치에 들어가는 charset/collation 이름은 식별자 문자만 허용한다.
     */
    private function sanitizeSqlName(string $value, string $label): string
    {
        if (preg_match('/\A[A-Za-z0-9_]+\z/D', $value) === 1) {
            return $value;
        }

        throw new RuntimeException(
            "Invalid {$label} value [{$value}].",
        );
    }

    /**
     * SQL 식별자를 backtick으로 감싸 안전하게 사용할 수 있는 형태로 만든다.
     */
    private function quoteSqlIdentifier(string $identifier): string
    {
        return '`'.str_replace('`', '``', $identifier).'`';
    }

    /**
     * database 기본 문자셋과 collation을 변경한다.
     */
    private function convertDatabaseCharset(string $databaseName, string $charset, string $collation): void
    {
        $quotedDatabaseName = $this->quoteSqlIdentifier($databaseName);

        $this->databaseHandler->unprepared(
            "ALTER SCHEMA {$quotedDatabaseName} DEFAULT CHARACTER SET {$charset} DEFAULT COLLATE {$collation};",
        );
    }

    /**
     * database에 속한 모든 테이블 문자셋과 collation을 변경한다.
     */
    private function convertDatabaseTablesCharset(string $databaseName, string $charset, string $collation): void
    {
        foreach ($this->resolveDatabaseTableNames($databaseName) as $tableName) {
            $quotedTableName = $this->quoteSqlIdentifier($tableName);

            $this->databaseHandler->unprepared(
                "ALTER TABLE {$quotedTableName} CONVERT TO CHARACTER SET {$charset} COLLATE {$collation};",
            );
        }
    }

    /**
     * information_schema에서 대상 database에 속한 테이블 이름만 조회한다.
     */
    private function resolveDatabaseTableNames(string $databaseName): array
    {
        $tables = $this->databaseHandler->select(
            'SELECT TABLE_NAME FROM information_schema.tables WHERE table_schema = ?',
            [$databaseName],
        );

        return array_map(function ($table): string {
            return (string) $table->TABLE_NAME;
        }, $tables);
    }
}
