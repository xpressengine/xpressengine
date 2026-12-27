<?php

/**
 * Class SkinErrorResponseAction
 *
 * @category    Skin
 * @package     Xpressengine\Skin\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Skin\Actions;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Throwable;
use Xpressengine\AppConfig\Facades\DebugConfig;
use Xpressengine\Skin\Stores\SkinErrorDisplayRatingStore;
use Xpressengine\User\Models\Guest;
use Xpressengine\User\Rating;
use Xpressengine\User\UserInterface;

/**
 * Class SkinErrorResponseAction
 *
 * @category    Skin
 * @package     Xpressengine\Skin\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class SkinErrorResponseAction
{
    public function __construct(
        private ExceptionHandler $exceptionHandler,
        private ViewFactory $viewFactory,
        private SkinErrorDisplayRatingStore $displayRatingStore,
    ) {
    }

    public function toResponse(Throwable $throwable, UserInterface $user): string
    {
        try {
            $this->exceptionHandler->report($throwable);
        } catch (Throwable) {
            return '';
        }

        if (
            ! DebugConfig::isDebugEnabled()
            || $user instanceof Guest
            || ! $this->passesDisplayPolicy($user->getRating())
        ) {
            return '';
        }

        try {
            return $this->viewFactory->make(
                'skin.error',
                ['message' => $throwable->getMessage()],
            )->render();
        } catch (Throwable) {
            return '';
        }
    }

    private function passesDisplayPolicy(mixed $rating): bool
    {
        if (! is_string($rating)) {
            return false;
        }

        $rating = trim($rating);

        return $rating !== '' && $rating !== Rating::GUEST
            && in_array($rating, $this->displayRatingStore->resolveDisplayRatings(), true);
    }
}
