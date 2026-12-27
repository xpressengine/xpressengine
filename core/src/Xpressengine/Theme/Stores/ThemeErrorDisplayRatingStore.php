<?php

/**
 * Class ThemeErrorDisplayRatingStore
 *
 * @category    Theme
 * @package     Xpressengine\Theme\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Theme\Stores;

use Xpressengine\Register\Container;
use Xpressengine\User\Rating;

/**
 * Class ThemeErrorDisplayRatingStore
 *
 * @category    Theme
 * @package     Xpressengine\Theme\Stores
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class ThemeErrorDisplayRatingStore
{
    private const string REGISTER_KEY = 'theme.error.display_ratings';

    private const array DEFAULT_DISPLAY_ERROR_RATINGS = [Rating::SUPER, Rating::MANAGER];

    private array $configuredDisplayRatings;

    public function __construct(private Container $container, array $configuredDisplayRatings = [])
    {
        $this->configuredDisplayRatings = $this->normalizeRatings($configuredDisplayRatings);
    }

    public function addDisplayRating(string $rating): void
    {
        $normalizedRating = trim($rating);

        if ($normalizedRating === '') {
            return;
        }

        $this->container->push(self::REGISTER_KEY, $normalizedRating);
    }

    public function replaceDisplayRatings(array $ratings): void
    {
        $this->container->set(self::REGISTER_KEY, $this->normalizeRatings($ratings));
    }

    public function resolveDisplayRatings(): array
    {
        $runtime = $this->container->get(self::REGISTER_KEY, []);

        return $this->normalizeRatings(array_merge(
            self::DEFAULT_DISPLAY_ERROR_RATINGS,
            $this->configuredDisplayRatings,
            is_array($runtime) ? $runtime : [],
        ));
    }

    private function normalizeRatings(array $ratings): array
    {
        $normalized = [];

        foreach ($ratings as $rating) {
            if (! is_string($rating)) {
                continue;
            }

            $normalizedRating = trim($rating);

            if ($normalizedRating === '' || isset($normalized[$normalizedRating])) {
                continue;
            }

            $normalized[$normalizedRating] = true;
        }

        return array_keys($normalized);
    }
}
