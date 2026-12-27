<?php

/**
 * Class StoragePlacement
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Values
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Storage\Values;

use Xpressengine\Storage\Distributors\Constructs\Distributor;

/**
 * Class StoragePlacement
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Values
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class StoragePlacement
{
    private function __construct(
        public Distributor $distributor,
        public string $basePath,
        public ?string $diskName,
        public array $options,
    ) {
    }

    public static function make(
        Distributor $distributor,
        string $basePath,
        ?string $diskName = null,
        array|string $options = [],
    ): self {
        if (is_string($options)) {
            $options = ['visibility' => $options];
        }

        // Persist the private policy in the file's disk, not just in a transient write option.
        if (($options['visibility'] ?? null) === 'private') {
            $diskName = 'private';
        }

        if ($diskName === 'private') {
            $options['visibility'] = 'private';
        }

        return new self(
            distributor: $distributor,
            basePath: $basePath,
            diskName: $diskName,
            options: $options,
        );
    }
}
