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

use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Xpressengine\Storage\Storage;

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

        if ($file === null) {
            throw new NotFoundHttpException;
        }

        return response(
            content: $file->getContent(),
            status: Response::HTTP_OK,
            headers: [
                'Content-Type' => $file->mime,
                'X-Content-Type-Options' => 'nosniff',
            ],
        );
    }
}
