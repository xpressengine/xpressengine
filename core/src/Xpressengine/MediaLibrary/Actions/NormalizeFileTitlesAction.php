<?php

/**
 * Class NormalizeFileTitlesAction
 *
 * @category    MediaLibrary
 * @package     Xpressengine\MediaLibrary\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\MediaLibrary\Actions;

use Normalizer;
use RuntimeException;
use Xpressengine\MediaLibrary\Models\MediaLibraryFile;

/**
 * Class NormalizeFileTitlesAction
 *
 * @category    MediaLibrary
 * @package     Xpressengine\MediaLibrary\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class NormalizeFileTitlesAction
{
    private const int CHUNK_SIZE = 100;

    public function execute(bool $dryRun = false): array
    {
        if (! class_exists(Normalizer::class)) {
            throw new RuntimeException(message: 'A Normalizer implementation from ext-intl or symfony/polyfill-intl-normalizer is required to normalize media library file titles.');
        }

        $scannedCount = 0;
        $updatedCount = 0;

        MediaLibraryFile::query()->whereTitleFilled()->chunkById(
            self::CHUNK_SIZE,
            function ($mediaLibraryFiles) use ($dryRun, &$scannedCount, &$updatedCount): void {
                foreach ($mediaLibraryFiles as $mediaLibraryFile) {
                    $scannedCount++;
                    $originalTitle = (string) $mediaLibraryFile->getRawOriginal('title');

                    if (Normalizer::isNormalized($originalTitle, Normalizer::FORM_C)) {
                        continue;
                    }

                    $normalizedTitle = Normalizer::normalize($originalTitle, Normalizer::FORM_C);

                    if ($normalizedTitle === false || $normalizedTitle === $originalTitle) {
                        continue;
                    }

                    $updatedCount++;

                    if ($dryRun) {
                        continue;
                    }

                    $mediaLibraryFile->forceFill(['title' => $normalizedTitle])->save();
                }
            },
        );

        return [
            'scanned' => $scannedCount,
            'updated' => $updatedCount,
        ];
    }
}
