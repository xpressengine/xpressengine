<?php

/**
 * Class UIObjectErrorResponseAction
 *
 * @category    UIObject
 * @package     Xpressengine\UIObject\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\UIObject\Actions;

use Illuminate\Contracts\Auth\Guard;
use Illuminate\Support\HtmlString;
use Throwable;
use Xpressengine\AppConfig\Facades\DebugConfig;
use Xpressengine\UIObject\Exceptions\UIObjectNotFoundException;
use Xpressengine\UIObject\Stores\UIObjectErrorDisplayRatingStore;
use Xpressengine\User\Models\Guest;
use Xpressengine\User\Rating;
use Xpressengine\User\UserInterface;

/**
 * Class UIObjectErrorResponseAction
 *
 * @category    UIObject
 * @package     Xpressengine\UIObject\Actions
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class UIObjectErrorResponseAction
{
    public function __construct(
        private UIObjectErrorDisplayRatingStore $errorDisplayRatingStore,
        private Guard $guard,
    ) {
    }

    public function canDisplayErrors(): bool
    {
        if (! DebugConfig::isDebugEnabled()) {
            return false;
        }

        $user = $this->guard->user();

        if (! $user instanceof UserInterface || $user instanceof Guest) {
            return false;
        }

        $rating = $user->getRating();

        if (! is_string($rating)) {
            return false;
        }

        $rating = trim($rating);

        return $rating !== '' && $rating !== Rating::GUEST
            && in_array($rating, $this->errorDisplayRatingStore->resolveDisplayRatings(), true);
    }

    public function toResponse(Throwable $throwable, string $id): HtmlString
    {
        if (! $throwable instanceof UIObjectNotFoundException) {
            throw $throwable;
        }

        if ($this->canDisplayErrors()) {
            return new HtmlString('UI오브젝트['.e($id).']를 찾을 수 없습니다');
        }

        return new HtmlString('');
    }
}
