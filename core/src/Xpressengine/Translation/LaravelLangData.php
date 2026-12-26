<?php

/**
 * Class LaravelLangData
 *
 * @category    Translation
 * @package     Xpressengine\Translation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Translation;

use Xpressengine\Translation\Exceptions\InvalidLocaleException;

/**
 * Class LaravelLangData
 *
 * @category    Translation
 * @package     Xpressengine\Translation
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class LaravelLangData extends LangData
{
    protected $locale;

    /**
     * @param array $data 다국어 데이터
     *
     * @return void
     */
    public function setData($data)
    {
        if (! $this->locale) {
            throw new InvalidLocaleException;
        }

        foreach (array_dot($data) as $key => $value) {
            $this->setLine($key, $this->locale, $value);
        }
    }

    /**
     * Set current locale.
     *
     * @param string $locale locale
     *
     * @return $this
     */
    public function setLocale($locale)
    {
        $this->locale = $locale;

        return $this;
    }
}
