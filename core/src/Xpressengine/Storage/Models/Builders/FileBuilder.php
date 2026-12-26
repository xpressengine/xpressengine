<?php

/**
 * Class FileBuilder
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Models\Builders
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Storage\Models\Builders;

use UnexpectedValueException;
use Xpressengine\Database\Eloquent\Builder;
use Xpressengine\Storage\Models\File;

/**
 * Class FileBuilder
 *
 * Storage 파일 조회에서 반복되는 파생 파일 조건을 표현하는 Eloquent builder다.
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Models\Builders
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @template TFile of \Illuminate\Database\Eloquent\Model = \Illuminate\Database\Eloquent\Model
 * @extends Builder<TFile>
 */
final class FileBuilder extends Builder
{
    /**
     * fileable 대상에 연결된 파일을 연결 순서대로 조회한다.
     *
     * @param array<int, string> $columns
     */
    public function whereFileableAttached(
        string $fileableId,
        array $columns = ['*'],
    ): self {
        $file = $this->fileModel();

        $fileTable = $file->getTable();
        $fileableTable = $file->getFileableTable();
        $fileKeyColumn = $fileTable.'.id';
        $fileableFileKeyColumn = $fileableTable.'.file_id';
        $fileableIdColumn = $fileableTable.'.fileable_id';
        $fileableCreatedAtColumn = $fileableTable.'.created_at';

        // join 이후에도 조회 대상 컬럼이 files 테이블 컬럼임을 명확히 지정한다.
        $fileColumns = array_map(
            static fn (string $column): string => $fileTable.'.'.$column,
            $columns,
        );

        $this
            ->rightJoin($fileableTable, $fileKeyColumn, '=', $fileableFileKeyColumn)
            ->where($fileableIdColumn, '=', $fileableId)
            ->select($fileColumns)
            ->orderBy($fileableCreatedAtColumn);

        return $this;
    }

    /**
     * Eloquent scope처럼 짧게 호출할 수 있도록 파생 파일 조회 조건을 적용한다.
     *
     * @return static
     */
    public function derives(File $file): self
    {
        return $this->whereDerivedFrom($file);
    }

    /**
     * 주어진 파일 ID를 origin_id로 가진 파생 파일만 조회한다.
     *
     * @return static
     */
    public function whereDerivedFrom(File $file): self
    {
        return $this->where('origin_id', '=', $file->getKey());
    }

    /**
     * 파생 파일이 아닌 원본 파일만 조회한다.
     */
    public function whereOriginal(): self
    {
        return $this->whereNull('origin_id');
    }

    /**
     * 어떤 fileable 대상에도 사용되지 않는 원본 파일만 조회한다.
     *
     * @noinspection PhpUnused
     */
    public function whereUnusedOriginal(): self
    {
        return $this
            ->where('use_count', '=', 0)
            ->whereOriginal();
    }

    /**
     * 가장 최근에 저장된 파일이 먼저 오도록 정렬한다.
     */
    public function latestStored(): self
    {
        return $this->orderBy('created_at', 'desc');
    }

    /**
     * 현재 builder의 모델이 Storage File 모델인지 확인한다.
     */
    private function fileModel(): File
    {
        $model = $this->getModel();

        if (! $model instanceof File) {
            throw new UnexpectedValueException(
                sprintf('Expected [%s], [%s] given.', File::class, $model::class),
            );
        }

        return $model;
    }
}
