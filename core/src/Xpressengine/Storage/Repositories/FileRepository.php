<?php

/**
 * Class FileRepository
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Repositories
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Storage\Repositories;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Expression;
use UnexpectedValueException;
use Xpressengine\Database\Eloquent\Builder;
use Xpressengine\Storage\Models\Builders\FileBuilder;
use Xpressengine\Storage\Models\File;

/**
 * Class FileRepository
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Repositories
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 *
 * @template TFile of File = File
 * @method FileBuilder<TFile> whereUnusedOriginal()
 */
class FileRepository
{
    public function __call($name, $arguments): mixed
    {
        $model = $this->createModel();

        return call_user_func_array([$model, $name], $arguments);
    }

    public function create(array $data = [], ?string $id = null): File
    {
        $file = $this->createModel();
        $file->fill($data);

        if (filled($id)) {
            $file->setAttribute($file->getKeyName(), $id);
        }

        $file->save();

        return $file;
    }

    /**
     * @return Collection<int, File>
     */
    public function fetchIn(
        array $ids,
        array $columns = ['*'],
    ): Collection {
        return $this->fileCollection(
            $this->fileQuery()->whereKey($ids)->get($columns),
        );
    }

    /**
     * @return Collection<int, File>
     */
    public function fetchByFileable(
        string $fileableId,
        array $columns = ['*'],
    ): Collection {
        return $this->fileCollection(
            $this->fileQuery()->whereFileableAttached($fileableId, $columns)->get(),
        );
    }

    public function bytesByMime(?callable $scope = null): array
    {
        $query = $this->query()->getQuery();

        if ($scope) {
            call_user_func($scope, $query);
        }

        $mimeAggregates = $query->groupBy('mime')
            ->select(['mime', new Expression('sum(`size`) as amount')])
            ->get();

        $bytesByMime = [];

        foreach ($mimeAggregates as $mimeAggregate) {
            $mimeAggregate = (array) $mimeAggregate;
            $bytesByMime[$mimeAggregate['mime']] = $mimeAggregate['amount'];
        }

        return $bytesByMime;
    }

    public function countByMime(?callable $scope = null): array
    {
        $query = $this->query()->getQuery();

        if ($scope) {
            call_user_func($scope, $query);
        }

        $mimeAggregates = $query->groupBy('mime')
            ->select(['mime', new Expression('count(*) as cnt')])
            ->get();

        $countByMime = [];

        foreach ($mimeAggregates as $mimeAggregate) {
            $mimeAggregate = (array) $mimeAggregate;
            $countByMime[$mimeAggregate['mime']] = $mimeAggregate['cnt'];
        }

        return $countByMime;
    }

    public function find(
        $id,
        $columns = ['*'],
    ): ?File {
        $file = $this->query()->find($id, $columns);

        if ($file === null) {
            return null;
        }

        return $this->ensureFile($file);
    }

    public function latestStoredFile(): ?File
    {
        $file = $this->fileQuery()->latestStored()->first();

        if ($file === null) {
            return null;
        }

        return $this->ensureFile($file);
    }

    public function delete(Model $item): bool
    {
        return $item->delete();
    }

    public function update(Model $item, array $data = []): Model
    {
        $item->update($data);

        return $item;
    }

    public function increment(Model $item, $column, $amount = 1): int
    {
        /** @noinspection PhpUndefinedMethodInspection */
        return $item->increment($column, $amount);
    }

    public function decrement(Model $item, $column, $amount = 1): int
    {
        /** @noinspection PhpUndefinedMethodInspection */
        return $item->decrement($column, $amount);
    }

    /**
     * @return class-string<TFile>
     */
    public function getModel(): string
    {
        return $this->modelClass();
    }

    /**
     * @return TFile
     */
    public function createModel(): File
    {
        $class = $this->getModel();

        return new $class;
    }

    /**
     * @return Builder<TFile>
     */
    public function query(): Builder
    {
        return $this->createModel()->newQuery();
    }

    protected function modelClass(): string
    {
        return File::class;
    }

    /**
     * @return FileBuilder<TFile>
     */
    protected function fileQuery(): FileBuilder
    {
        $query = $this->query();

        if (! $query instanceof FileBuilder) {
            throw new UnexpectedValueException(
                sprintf('Expected [%s], [%s] given.', FileBuilder::class, $query::class),
            );
        }

        return $query;
    }

    /**
     * @return Collection<int, File>
     */
    private function fileCollection(Collection $files): Collection
    {
        $storageFiles = [];

        foreach ($files as $file) {
            $storageFiles[] = $this->ensureFile($file);
        }

        return new Collection($storageFiles);
    }

    private function ensureFile(Model $file): File
    {
        if (! $file instanceof File) {
            throw new UnexpectedValueException(
                sprintf('Expected [%s], [%s] given.', File::class, $file::class),
            );
        }

        return $file;
    }
}
