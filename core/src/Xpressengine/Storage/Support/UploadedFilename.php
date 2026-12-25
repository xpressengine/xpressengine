<?php

/**
 * Class UploadedFilename
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Storage\Support;

use Normalizer;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Class UploadedFilename
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Support
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UploadedFilename
{
    private function __construct()
    {
    }

    public static function storedName(UploadedFile $uploadedFile): string
    {
        $filename = self::baseName($uploadedFile);
        $extension = self::extension($uploadedFile);

        if ($extension !== '') {
            $filename .= '.'.$extension;
        }

        return StorageFilename::ensureSafe($filename);
    }

    public static function clientName(UploadedFile $uploadedFile): string
    {
        $clientName = $uploadedFile->getClientOriginalName();

        if ($uploadedFile->getClientOriginalExtension() === '') {
            $extension = self::extension($uploadedFile);

            if ($extension !== '') {
                $clientName .= '.'.$extension;
            }
        }

        if (class_exists(Normalizer::class) && ! Normalizer::isNormalized($clientName)) {
            $normalized = Normalizer::normalize($clientName);

            if ($normalized !== false) {
                $clientName = $normalized;
            }
        }

        return $clientName;
    }

    private static function baseName(UploadedFile $uploadedFile): string
    {
        return date('YmdHis').hash('sha1', $uploadedFile->getClientOriginalName());
    }

    private static function extension(UploadedFile $uploadedFile): string
    {
        $clientOriginalExtension = trim($uploadedFile->getClientOriginalExtension(), '.');

        if ($clientOriginalExtension !== '') {
            return $clientOriginalExtension;
        }

        $extension = trim($uploadedFile->getExtension(), '.');

        if ($extension !== '') {
            return $extension;
        }

        return trim((string) $uploadedFile->guessExtension(), '.');
    }
}
