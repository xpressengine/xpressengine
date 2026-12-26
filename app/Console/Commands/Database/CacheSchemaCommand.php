<?php

/**
 * Class CacheSchemaCommand
 *
 * @category    Commands
 * @package     App\Console\Commands\Database
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Console\Commands\Database;

use App\Console\Commands\Concerns\UsesDoctorPreflight;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Xpressengine\Database\DatabaseHandler;
use Xpressengine\Database\VirtualConnectionInterface;

/**
 * Class CacheSchemaCommand
 *
 * 지정한 테이블의 XE database schema cache를 생성한다.
 *
 * - 명령 tables 옵션을 캐싱 대상 테이블명 목록으로 해석한다.
 * - 테이블이 어느 connection에 있는지 모르므로 모든 XE database connection을 순회한다.
 * - 캐시 생성에 성공한 테이블명을 사용자에게 출력한다.
 *
 * @category    Commands
 * @package     App\Console\Commands
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[Signature('db:schema-cache
    {--tables= : Destination table name. Separated by a comma(,) you can specify multiple names.}')]
#[Description('Cache database table schema')]
final class CacheSchemaCommand extends Command
{
    use UsesDoctorPreflight;

    /**
     * schema cache 명령에 필요한 협력자를 주입한다.
     */
    public function __construct(
        /**
         * XE database connection 설정과 connection 인스턴스를 제공한다.
         */
        private DatabaseHandler $databaseHandler,
    ) {
        parent::__construct();
    }

    /**
     * 지정한 테이블의 schema cache를 생성한다.
     */
    public function handle(): int
    {
        if (! $this->runDoctorPreflight(
            checkDatabase: true,
            failureMessage: 'Database schema cache preflight failed. Resolve doctor errors and retry.',
            throwOnFailure: false,
        )) {
            return self::FAILURE;
        }

        $tableNames = $this->resolveTableNamesInput();

        if (blank($tableNames)) {
            $this->components->error('Cannot find table name.');

            return self::FAILURE;
        }

        $cachedTableNames = [];

        $this->components->task(
            'Cache database table schemas',
            function () use ($tableNames, &$cachedTableNames): void {
                $cachedTableNames = $this->cacheTableSchemas(
                    $tableNames,
                );
            },
        );

        return $this->displaySchemaCacheResult(
            $cachedTableNames,
        );
    }

    /**
     * tables 옵션을 중복과 빈 값을 제거한 테이블명 목록으로 변환한다.
     */
    private function resolveTableNamesInput(): array
    {
        $tableNamesOption = $this->option('tables');

        if (! $tableNamesOption) {
            return [];
        }

        $tableNames = explode(',', $tableNamesOption);
        $trimmedTableNames = array_map('trim', $tableNames);
        $filteredTableNames = array_filter($trimmedTableNames, static fn (string $name): bool => $name !== '');
        $uniqueTableNames = array_unique($filteredTableNames);

        return array_values($uniqueTableNames);
    }

    /**
     * 모든 XE database connection에서 대상 테이블의 schema cache 생성을 시도한다.
     */
    private function cacheTableSchemas(array $tableNames): array
    {
        $cachedTableNames = [];

        foreach ($this->resolveDatabaseConnections() as $connection) {
            foreach ($tableNames as $tableName) {
                if (in_array($tableName, $cachedTableNames, strict: true)) {
                    continue;
                }

                if ($this->cacheTableSchema($connection, $tableName)) {
                    $cachedTableNames[] = $tableName;
                }
            }
        }

        return $cachedTableNames;
    }

    /**
     * database 설정에 등록된 모든 XE connection 인스턴스를 반환한다.
     */
    private function resolveDatabaseConnections(): array
    {
        $names = [$this->databaseHandler->getDefaultConnection() => null]
            + $this->databaseHandler->getConnections();
        $connections = [];

        foreach ($names as $name => $connection) {
            $connections[] = $this->databaseHandler->connection($name);
        }

        return $connections;
    }

    /**
     * 지정한 connection에서 테이블 schema cache 생성을 시도한다.
     */
    private function cacheTableSchema(VirtualConnectionInterface $connection, string $tableName): bool
    {
        return $connection->setSchemaCache($tableName, true) === true;
    }

    /**
     * schema cache 생성 결과를 사용자에게 출력한다.
     */
    private function displaySchemaCacheResult(array $cachedTableNames): int
    {
        if (blank($cachedTableNames)) {
            $this->components->error(
                'Cannot find table name. Please check database table name',
            );

            return self::FAILURE;
        }

        $this->components->info(
            implode(',', $cachedTableNames).' database tables cached.',
        );

        return self::SUCCESS;
    }
}
