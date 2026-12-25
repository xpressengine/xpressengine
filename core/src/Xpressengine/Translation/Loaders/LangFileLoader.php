<?php

/**
 * Class LangFileLoader
 *
 * @category    Translation
 * @package     Xpressengine\Translation\Loaders
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Translation\Loaders;

use Illuminate\Filesystem\Filesystem;
use InvalidArgumentException;
use UnexpectedValueException;
use Xpressengine\Translation\LangData;

/**
 * Class LangFileLoader
 *
 * @category    Translation
 * @package     Xpressengine\Translation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class LangFileLoader implements LoaderInterface
{
    private $files;

    public function __construct(Filesystem $files)
    {
        $this->files = $files;
    }

    public function load($source)
    {
        if (strtolower(pathinfo(
            $source,
            PATHINFO_EXTENSION
        )) !== 'php' || ! $this->files->isFile($source)) {
            throw new InvalidArgumentException('Invalid language file.');
        }

        $data = $this->files->getRequire($source);

        if (! is_array($data)) {
            throw new UnexpectedValueException('Language file must return an array.');
        }

        $langData = new LangData();
        $langData->setData($data);

        return $langData;
    }
}
