<?php

/**
 * Class TranslationTestCase
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Translation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Translation;

use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery as m;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use Xpressengine\Database\VirtualConnectionInterface;
use Xpressengine\Keygen\Keygen;
use Xpressengine\Translation\LangData;
use Xpressengine\Translation\Loaders\LoaderInterface;
use Xpressengine\Translation\Repository;
use Xpressengine\Translation\Translator;

/**
 * Class TranslationTestCase
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Translation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class TranslationTestCase extends TestCase
{
    use MockeryPHPUnitIntegration;

    protected function createTranslator(array $config, array $files)
    {
        $fileLoader = $this->getLoader();

        foreach ($files as $fileName => $data) {
            $langData = $this->getLangData($data);

            $fileLoader->shouldReceive('load')
                ->with($fileName)
                ->andReturn($langData);
        }

        return new Translator(
            $config,
            $this->getKeyGen(),
            $this->getRepo(),
            $fileLoader,
            $this->getLoader(),
        );
    }

    protected function getKeyGen()
    {
        return new Keygen();
    }

    protected function getLangData($data)
    {
        $langData = new LangData();
        $langData->setData($data);

        return $langData;
    }

    /**
     * @return LoaderInterface&MockInterface
     */
    protected function getLoader()
    {
        return m::mock(LoaderInterface::class);
    }

    protected function getRepo()
    {
        return new RepositoryMock();
    }

    /**
     * @return VirtualConnectionInterface&MockInterface
     */
    protected function getConn()
    {
        return m::mock(VirtualConnectionInterface::class);
    }
}

/**
 * Class RepositoryMock
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Translation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class RepositoryMock implements Repository
{
    private $cache = [];

    public function putLangData($namespace, LangData $langData, $force = false)
    {
        $langData->each(function ($item, $locale, $value) use ($namespace, $force) {
            $this->putLine($namespace, $item, $locale, $value, false, $force);
        });
    }

    public function putLine(
        $namespace,
        $item,
        $locale,
        $value,
        $multiLine = false,
        $force = false,
    ) {
        $this->cache[$namespace][$item][$locale] = $value;
    }

    public function getLine($namespace, $item, $locale)
    {
        if (isset($this->cache[$namespace][$item][$locale])) {
            return $this->cache[$namespace][$item][$locale];
        }

        return null;
    }
}
