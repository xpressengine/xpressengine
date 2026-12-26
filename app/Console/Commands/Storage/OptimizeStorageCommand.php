<?php

/**
 * Class OptimizeStorageCommand
 *
 * @category    Commands
 * @package     App\Console\Commands\Storage
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace App\Console\Commands\Storage;

use App\Console\Commands\Concerns\UsesDoctorPreflight;
use Exception;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Console\Output\OutputInterface;
use Xpressengine\Storage\Models\File;
use Xpressengine\Storage\Storage;
use Xpressengine\Theme\Values\ThemeInstanceName;

/**
 * Class OptimizeStorageCommand
 *
 * 사용되지 않는 XE storage 파일을 정리한다.
 *
 * - 참조 수가 없고 원본 파일인 storage 항목을 반복 조회해 삭제한다.
 * - 상세 출력 모드에서는 삭제된 파일을 추적해 콘솔에 표시한다.
 * - 삭제 루프가 비정상적으로 길어지는 상황을 방어한다.
 *
 * @category    Commands
 * @package     App\Console\Commands
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
#[Signature('storage:optimize')]
#[Description('Delete the unused files')]
final class OptimizeStorageCommand extends Command
{
    use UsesDoctorPreflight;

    /**
     * 한 번의 조회에서 삭제 대상으로 가져올 storage 파일 수.
     */
    private const int DELETE_CHUNK_SIZE = 20;

    /**
     * 파일명 중심의 삭제 로그를 출력하는 verbose 단계.
     */
    private const int VERBOSITY_VERBOSE = OutputInterface::VERBOSITY_VERBOSE;

    /**
     * 원본 파일의 디스크, 파일명, 크기 정보를 출력하는 very verbose 단계.
     */
    private const int VERBOSITY_VERY_VERBOSE = OutputInterface::VERBOSITY_VERY_VERBOSE;

    /**
     * 원본 여부와 관계없이 삭제된 모든 파일 상세 정보를 출력하는 debug 단계.
     */
    private const int VERBOSITY_DEBUG = OutputInterface::VERBOSITY_DEBUG;

    /**
     * 상세 출력 모드에서 삭제된 파일을 임시 보관한다.
     *
     * @var File[]
     */
    private ?array $deletedFiles = null;

    private bool $intercepted = false;

    /**
     * storage 정리 명령에 필요한 협력자를 주입한다.
     */
    public function __construct(
        /**
         * Storage file 조회와 삭제를 담당하는 협력자.
         */
        private Storage $storage,
    ) {
        parent::__construct();
    }

    /**
     * 사용되지 않는 storage 파일을 삭제한다.
     *
     * @throws Exception
     */
    public function handle(): int
    {
        if (! $this->runDoctorPreflight(
            checkDatabase: true,
            failureMessage: 'Storage optimize preflight failed. Resolve doctor errors and retry.',
            throwOnFailure: false,
        )) {
            return self::FAILURE;
        }

        // 상세 출력 모드에서만 삭제 파일 목록을 추적해 기본 실행 비용을 줄인다.
        if ($this->shouldRecordDeletedFiles()) {
            $this->deletedFiles = [];

            if (! $this->intercepted) {
                $this->registerDeletedFileLogger();
                $this->intercepted = true;
            }
        }

        try {
            $this->components->task(
                'Delete unused storage files',
                fn () => $this->deleteUnusedFiles(),
            );

            $this->components->info('Done..');

        } catch (Exception $e) {

            $this->components->error(
                'Process error, stopped command',
            );

            throw $e;
        } finally {
            if ($this->deletedFiles !== null) {
                $this->outputDeletedFiles();
                $this->deletedFiles = null;
            }
        }

        return self::SUCCESS;
    }

    /**
     * 상세 출력 모드에서는 삭제된 파일 정보를 intercept로 수집한다.
     */
    private function shouldRecordDeletedFiles(): bool
    {
        return $this->getOutput()->isVerbose();
    }

    /**
     * XE storage 삭제 호출을 가로채 상세 출력에 필요한 파일 정보를 보관한다.
     */
    private function registerDeletedFileLogger(): void
    {
        intercept(
            pointCut: 'XeStorage@delete',
            name: 'storage.optimize.log',
            advice: function (callable $target, File $file): bool {
                $deleted = $target($file);

                if ($deleted && $this->deletedFiles !== null) {
                    $this->deletedFiles[] = $file;
                }

                return $deleted;
            },
        );
    }

    /**
     * 사용되지 않는 원본 storage 파일을 작은 단위로 반복 삭제한다.
     *
     * @throws Exception
     */
    private function deleteUnusedFiles(): void
    {
        $references = $this->legacyReferences();
        $query = $this->storage->whereUnusedOriginal()
            ->whereNotIn('id', DB::table((new File)->getFileableTable())->select('file_id')->whereNotNull('file_id'));

        foreach ($query->lazyById(self::DELETE_CHUNK_SIZE) as $file) {
            if (! isset($references[$file->getKey()])) {
                $this->storage->delete($file);
            }
        }
    }

    /**
     * Legacy theme uploads and demo content can reference files without a fileable row.
     *
     * @return array<array-key, true>
     */
    private function legacyReferences(): array
    {
        $ids = [];
        $sources = [DB::table('config')->where('name', 'like', ThemeInstanceName::prefix().'%')->select('vars')];

        if (Schema::hasColumn('banner_item', 'image')) {
            $sources[] = DB::table('banner_item')->select('image as vars');
        }

        foreach ($sources as $source) {
            foreach ($source->cursor() as $row) {
                $payload = json_decode($row->vars ?: '{}', true, 512, JSON_THROW_ON_ERROR);

                if (is_array($payload)) {
                    array_walk_recursive($payload, static function ($value, $key) use (&$ids): void {
                        if ($key === 'id' && is_scalar($value)) {
                            $ids[$value] = true;
                        }
                    });
                }
            }
        }

        if (Schema::hasColumn('board_gallery_thumbs', 'board_thumbnail_file_id')) {
            foreach (DB::table('board_gallery_thumbs')->select('board_thumbnail_file_id')->cursor() as $row) {
                $ids[$row->board_thumbnail_file_id] = true;
            }
        }

        foreach (DB::table('documents')->select('content')->where('content', 'like', '%xe-file-id%')->cursor() as $row) {
            preg_match_all('/\bxe-file-id\s*=\s*["\']([^"\']+)["\']/i', $row->content, $matches);

            foreach ($matches[1] as $id) {
                $ids[$id] = true;
            }
        }

        // Deleting an original also deletes its derivatives.
        $derived = DB::table('files')->whereNotNull('origin_id')->select('id', 'origin_id', 'use_count');
        $bound = DB::table((new File)->getFileableTable())->select('file_id');

        foreach ((clone $derived)->whereIn('id', $bound)->pluck('origin_id') as $origin) {
            $ids[$origin] = true;
        }

        foreach ($derived->cursor() as $row) {
            if (isset($ids[$row->id]) || $row->use_count > 0) {
                $ids[$row->origin_id] = true;
            }
        }

        return $ids;
    }

    /**
     * 상세 출력 모드에 맞춰 삭제 파일 목록을 출력한다.
     */
    private function outputDeletedFiles(): void
    {
        $verbosity = $this->resolveOutputVerbosity();

        if ($verbosity > self::VERBOSITY_VERBOSE - 1) {
            $this->comment('Deleted:');
        }

        foreach ($this->deletedFiles as $file) {
            $this->outputDeletedFile($file, $verbosity);
        }
    }

    /**
     * 현재 콘솔 출력 상세도를 반환한다.
     */
    private function resolveOutputVerbosity(): int
    {
        return $this->getOutput()->getVerbosity();
    }

    /**
     * 출력 상세도에 맞춰 삭제된 파일의 표시 항목을 조정한다.
     */
    private function outputDeletedFile(File $file, int $verbosity): void
    {
        switch ($verbosity) {
            case self::VERBOSITY_VERBOSE:
                $this->outputDeletedOriginalFileName($file);

                break;

            case self::VERBOSITY_VERY_VERBOSE:
                $this->outputDeletedOriginalFileDetail($file);

                break;

            case self::VERBOSITY_DEBUG:
                $this->outputDeletedFileDetail($file);

                break;
        }
    }

    /**
     * 원본 파일만 파일명으로 출력한다.
     */
    private function outputDeletedOriginalFileName(File $file): void
    {
        if ($file->origin_id !== null) {
            return;
        }

        $this->info("\t".$file->clientname);
    }

    /**
     * 원본 파일만 디스크, 파일명, 크기 정보로 출력한다.
     */
    private function outputDeletedOriginalFileDetail(File $file): void
    {
        if ($file->origin_id !== null) {
            return;
        }

        $this->outputDeletedFileDetail($file);
    }

    /**
     * 삭제된 파일의 디스크, 파일명, 크기 정보를 출력한다.
     */
    private function outputDeletedFileDetail(File $file): void
    {
        $this->line(
            "\t".implode("\t", [
                $file->disk,
                '<info>'.$file->clientname.'</info>',
                bytes($file->size),
            ]),
        );
    }
}
