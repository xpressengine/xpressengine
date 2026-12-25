<?php

/**
 * Class ContentInfo
 *
 * @category    Widgets
 * @package     Xpressengine\Widget\Components\Widgets
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
declare(strict_types=1);

namespace Xpressengine\Widget\Components\Widgets;

use Illuminate\Support\Facades\Auth;
use XeSite;
use Xpressengine\Document\Models\Document;
use Xpressengine\User\Models\User;
use Xpressengine\User\Rating;
use Xpressengine\User\UserInterface;
use Xpressengine\Widget\Constructs\AbstractWidget;

/**
 * Class ContentInfo
 *
 * @category    Widgets
 * @package     App\Widgets
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ContentInfo extends AbstractWidget
{
    private const string COMPONENT_ID = 'widget/xpressengine@contentInfo';

    private const string TITLE = '콘텐츠 현황 위젯';

    public static array $ratingWhiteList = [
        Rating::SUPER,
        Rating::MANAGER,
    ];

    protected static string $id = self::COMPONENT_ID;

    public static function getTitle(): string
    {
        return self::TITLE;
    }

    public function render(): string
    {
        $user = Auth::user();

        if (
            ! $user instanceof UserInterface
            || ! in_array($user->getRating(), self::$ratingWhiteList, true)
        ) {
            return '';
        }

        $viewData = [
            'totalDocument' => $this->countDocuments(),
            'totalUser' => $this->countUsers(),
        ];

        return $this->renderSkin(['viewData' => $viewData]);
    }

    private function countDocuments(): int
    {
        $document = new Document();

        return $document->newQuery()->where(
            $document->qualifyColumn('site_key'),
            XeSite::getCurrentSiteKey(),
        )->count();
    }

    private function countUsers(): int
    {
        return User::query()->whereHas('allSiteGroups', static function ($query): void {
            $query->where(
                $query->getModel()->qualifyColumn('site_key'),
                XeSite::getCurrentSiteKey()
            );
        })->count();
    }
}
