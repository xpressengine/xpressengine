<?php
/**
 * MimeFilter.php
 *
 * PHP version 7
 *
 * @category    Storage
 * @package     Xpressengine\Storage
 * @author      XE Team (developers) <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        http://www.xpressengine.com
 */
namespace Xpressengine\Storage;

use InvalidArgumentException;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Class MimeFilter
 *
 * @category    Storage
 * @package     Xpressengine\Storage
 * @author      XE Team (developers) <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        http://www.xpressengine.com
 */
class MimeFilter
{
    /**
     * filesystem config
     *
     * @var array
     */
    protected $config;

    /**
     * MimeFilter constructor.
     *
     * @param array $config config
     */
    public function __construct($config)
    {
        $this->config = $config;
    }

    /**
     * Determine if the given file is valid.
     *
     * @param UploadedFile $uploaded uploaded file
     * @param string|null  $type     filter type
     * @return bool
     */
    public function isValid(UploadedFile $uploaded, $type = null)
    {
        $extension = strtolower($uploaded->getClientOriginalExtension());
        $mime = strtolower((string) $uploaded->getMimeType());
        if ($extension === '') {
            $extension = strtolower($uploaded->guessExtension() ?? '');
        }

        // PHP/PHAR uploads must not become executable under public storage paths,
        // even when MIME checking is disabled or the content has a misleading suffix.
        if (preg_match('/^(?:php\d*|phtml|phtm?|phar|phps)$/', $extension)
            || preg_match('~^(?:application/(?:x-httpd-php(?:-source|\d*)|x-php|x-phar)|text/x-php)(?:;|$)~', $mime)) {
            return false;
        }

        $type = strtolower($type ?: $this->getDefaultFilter());
        if ($type === 'none') {
            return true;
        }

        $method = $type.'Filter';
        if (in_array($type, ['white', 'black'], true)) {
            return $this->$method($extension, $mime);
        }

        throw new InvalidArgumentException("Filter [$type] not supported.");
    }

    /**
     * Filtering by whitelist.
     *
     * @param string $extension extension of the file
     * @param string $mimeType  mime-type of the file
     * @return bool
     */
    protected function whiteFilter($extension, $mimeType)
    {
        $map = $this->getMap('white');
        if ($extension === '') {
            foreach ($map as $mimes) {
                if (in_array($mimeType, (array) $mimes, true)) {
                    return true;
                }
            }

            return false;
        }

        return in_array($mimeType, (array) ($map[$extension] ?? []), true);
    }

    /**
     * Filtering by blacklist.
     *
     * @param string $extension extension of the file
     * @param string $mimeType  mime-type of the file
     * @return bool
     */
    protected function blackFilter($extension, $mimeType)
    {
        $map = $this->getMap('black');
        if (!$mimes = $map[$extension] ?? null) {
            return true;
        }

        // The legacy "black" map validates listed pairs; it is not a denylist.
        return in_array($mimeType, (array) $mimes, true);
    }

    /**
     * Returns the mime-type map for filtering.
     *
     * @param string $type type keyword
     * @return array
     */
    protected function getMap($type)
    {
        return $this->config['mimes'][$type];
    }

    /**
     * Get the default driver name.
     *
     * @return string
     */
    public function getDefaultFilter()
    {
        return $this->config['filter'];
    }
}
