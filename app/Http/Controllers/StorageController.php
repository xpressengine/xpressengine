<?php

/**
 * Class StorageController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Facades\XeSite;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Xpressengine\Storage\Storage;
use Xpressengine\Storage\Stores\FilesystemConfigStore;
use Xpressengine\User\Rating;

/**
 * Class StorageController
 *
 * @category    Controllers
 * @package     App\Http\Controllers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class StorageController extends Controller
{
    public function __construct(private readonly Storage $storage)
    {
    }

    public function file(string $id): Response
    {
        $file = $this->storage->find($id);

        if ($file === null || $file->site_key !== XeSite::getCurrentSiteKey()) {
            throw new NotFoundHttpException;
        }

        $disk = $file->disk;
        $public = $disk !== null && $disk !== ''
            && app(FilesystemConfigStore::class)->isPublicPath($disk, $file->getPathname());
        if (! $public) {
            $auth = auth();
            $user = $auth->user();
            if (! $auth->check() || ($user->getRating() !== Rating::SUPER
                && (! $file->user_id || $file->user_id !== $user->getId()))) {
                throw new NotFoundHttpException;
            }
        }

        return response(
            content: $file->getContent(),
            status: Response::HTTP_OK,
            headers: [
                'Content-Type' => $file->mime,
                'X-Content-Type-Options' => 'nosniff',
                ...($public ? [] : [
                    'Content-Disposition' => 'attachment',
                    'Cache-Control' => 'private, no-store',
                ]),
            ],
        );
    }
}
