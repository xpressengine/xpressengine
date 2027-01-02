<?php

/**
 * Class ResolveAttachedFilesAction
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Editor\Actions;

use Xpressengine\Editor\EditorHandler;
use Xpressengine\Http\Request;
use Xpressengine\Media\MediaManager;
use Xpressengine\Media\Models\Media;
use Xpressengine\Media\Repositories\ImageRepository;
use Xpressengine\Storage\Models\File;
use Xpressengine\Storage\Repositories\FileRepository;

/**
 * Class ResolveAttachedFilesAction
 *
 * Resolves attached files and their editor presentation metadata.
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class ResolveAttachedFilesAction
{
    private const string MOBILE_THUMBNAIL_DIMENSION = 'S';

    private const string DEFAULT_THUMBNAIL_DIMENSION = 'M';

    public function __construct(
        private FileRepository $fileRepository,
        private MediaManager $mediaManager,
        private ImageRepository $imageRepository,
    ) {
    }

    public function resolve(string $targetId, ?string $instanceId = null): array
    {
        $fileableFiles = $this->fileRepository->fetchAttachmentLinks($targetId);

        $attachedFiles = [];

        foreach ($fileableFiles as $fileableFile) {
            if (! FileRepository::belongsToEditor($fileableFile, $instanceId)) {
                continue;
            }
            $fileableFile->makeHidden('attachment_editor');
            $thumbnail = $this->resolveThumbnail(
                file: $fileableFile,
            );

            $thumbnailUrl = $thumbnail?->url() ?: null;

            $fileableFile->setAttribute('url', $thumbnailUrl)->syncOriginalAttribute('url');
            $fileableFile->makeVisible('url');

            $attachedFiles[] = $fileableFile;
        }

        return $attachedFiles;
    }

    private function resolveThumbnail(File $file): ?Media
    {
        if (! $this->mediaManager->is($file)) {
            return null;
        }

        $dimension = app(Request::class)->isMobileByAgent()
            ? self::MOBILE_THUMBNAIL_DIMENSION
            : self::DEFAULT_THUMBNAIL_DIMENSION;

        return $this->imageRepository->getThumbnail(
            $this->mediaManager->make($file),
            type: EditorHandler::THUMBNAIL_TYPE,
            dimension: $dimension,
        );
    }
}
