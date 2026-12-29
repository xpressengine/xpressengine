<?php

/**
 * Class ThemeErrorResponseAction
 *
 * @category    Theme
 * @package     Xpressengine\Theme\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Theme\Actions;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Throwable;
use Xpressengine\AppConfig\Facades\DebugConfig;
use Xpressengine\Theme\Stores\ThemeErrorDisplayRatingStore;
use Xpressengine\User\UserInterface;

/**
 * Class ThemeErrorResponseAction
 *
 * @category    Theme
 * @package     Xpressengine\Theme\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class ThemeErrorResponseAction
{
    private const string ERROR_VIEW = 'theme.error';

    public function __construct(
        private ExceptionHandler $exceptionHandler,
        private ViewFactory $viewFactory,
        private ThemeErrorDisplayRatingStore $displayRatingStore,
    ) {
    }

    public function toResponse(Throwable $throwable, UserInterface $user): string
    {
        try {
            $this->exceptionHandler->report($throwable);
        } catch (Throwable) {
            return '';
        }

        if (! DebugConfig::isDebugEnabled() || ! $this->passesDisplayPolicy($user->getRating())) {
            return '';
        }

        $errorView = $this->viewFactory->make(
            self::ERROR_VIEW,
            ['message' => $throwable->getMessage()],
        );

        return $errorView->render();
    }

    private function passesDisplayPolicy(mixed $rating): bool
    {
        if (! is_string($rating) || ($normalizedRating = trim($rating)) === '') {
            return false;
        }

        $resolvedDisplayRatings = $this->displayRatingStore->resolveDisplayRatings();

        return in_array($normalizedRating, $resolvedDisplayRatings, strict: true);
    }
}
