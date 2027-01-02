<?php

/**
 * Class ImageSwapRollback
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

use Closure;
use PDO;
use Throwable;
use WeakMap;
use Xpressengine\Storage\Models\File;

final class ImageSwapRollback
{
    /** @var WeakMap<PDO, self>|null */
    private static ?WeakMap $pending = null;

    /** @var list<Closure(): void> */
    private array $undo = [];

    public static function record(File $file, Closure $undo): void
    {
        $connection = $file->getConnection();
        // XE returns a new VirtualConnection wrapper for each lookup.
        $pdo = $connection->getPdo();
        self::$pending ??= new WeakMap;
        $stack = self::$pending[$pdo] ??= new self;
        $checkpoint = count($stack->undo);

        if ($checkpoint === 0) {
            $connection->afterCommit(static function () use ($pdo): void {
                unset(self::$pending[$pdo]);
            });
        }

        // Laravel calls sibling rollbacks in registration order. Undo repeated edits
        // to the same path newest first, stopping at this savepoint.
        $stack->undo[] = $undo;
        $connection->afterRollBack(static function () use ($pdo, $stack, $checkpoint): void {
            while (count($stack->undo) > $checkpoint) {
                $restore = array_pop($stack->undo);

                try {
                    $restore();
                } catch (Throwable $error) {
                    report($error);
                }
            }

            if ($checkpoint === 0) {
                unset(self::$pending[$pdo]);
            }
        });
    }
}
