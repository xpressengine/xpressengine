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

use App\Facades\XeSite;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Xpressengine\Storage\Storage;
use Xpressengine\Storage\Stores\FilesystemConfigStore;
use Xpressengine\User\Rating;
use Xpressengine\User\UserInterface;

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
        private readonly FilesystemConfigStore $filesystemConfig,
        private readonly AuthFactory $auth,
    ) {
    }

    public function file(string $id): Response
    {
        /** @var \Xpressengine\Storage\Models\File|null $file */
        $file = $this->storage->find($id);

        if ($file === null || $file->site_key !== XeSite::getCurrentSiteKey()) {
            throw new NotFoundHttpException();
        }

        $disk = $file->disk;

        $public = $disk !== null && $disk !== ''
            && $this->filesystemConfig->isPublicPath($disk, $file->getPathname());

        if (! $public) {
            /** @var UserInterface|null $user */
            $user = $this->auth->guard()->user();

            if ($user === null) {
                throw new NotFoundHttpException();
            }

            $isSuper = $user->getRating() === Rating::SUPER;
            $isOwner = $file->user_id && $file->user_id === $user->getId();

            if (! $isSuper && ! $isOwner) {
                throw new NotFoundHttpException();
            }
        }

        $inlineMime = $public ? self::inlineMime((string) $file->mime) : null;

        $headers = [
            'X-Content-Type-Options' => 'nosniff',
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

        if (! $public) {
            $headers['Cache-Control'] = 'private, no-store';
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
