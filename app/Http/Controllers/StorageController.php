<?php

/**
 * Class StorageController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Xpressengine\Storage\Storage;
use Xpressengine\Storage\Stores\FilesystemConfigStore;

/**
 * Class StorageController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class StorageController extends Controller
{
    public function __construct(
        private readonly Storage $storage,
        private readonly FilesystemConfigStore $filesystems,
    ) {
    }

    public function file(string $id): Response
    {
        $file = $this->storage->find($id) ?? throw new NotFoundHttpException;
        $this->authorize('view', $file);

        $public = $file->isPublicPath($this->filesystems)
            && ($file->origin_id === null || $file->origin->isPublicPath($this->filesystems));

        $inlineMime = self::inlineMime((string) $file->mime);

        if (! $public) {
            $editorImage = str_starts_with($file->getPathname(), 'editor/')
                && str_starts_with($inlineMime ?? '', 'image/');

            if (! $editorImage) {
                $inlineMime = null;
            }
        }

        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => $public ? 'private, no-cache' : 'private, no-store',
        ];

        if ($inlineMime !== null) {
            $headers['Content-Type'] = $inlineMime;
        } else {
            $headers += [
                'Content-Type' => 'application/octet-stream',
                'Content-Disposition' => 'attachment',
                'X-Frame-Options' => 'DENY',
                'Content-Security-Policy' => "default-src 'none'; frame-ancestors 'none'; sandbox",
            ];
        }

        return response($file->getContent(), Response::HTTP_OK, $headers);
    }

    private static function inlineMime(string $mime): ?string
    {
        $mime = strtolower(trim(explode(';', $mime, 2)[0]));

        // SVG and other active documents must be served as downloads, even on public disks.
        return match ($mime) {
            'text/plain', 'image/jpeg', 'image/png', 'image/gif', 'image/webp',
            'image/avif', 'image/bmp', 'image/tiff', 'image/x-icon', 'image/vnd.microsoft.icon' => $mime,
            default => preg_match('~\A(?:audio|video)/[a-z0-9._-]+\z~', $mime) ? $mime : null,
        };
    }
}
