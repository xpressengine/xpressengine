<?php

/**
 * Class ThemeMigration
 *
 * @category    Migrations
 * @package     Xpressengine\Migrations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Migrations;

use App\Facades\XeLang;
use App\Facades\XeMedia;
use App\Facades\XeMenu;
use App\Facades\XeSite;
use App\Facades\XeStorage;
use App\Facades\XeTheme;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Spatie\Html\Html;
use Xpressengine\Plugins\Banner\Models\Group;
use Xpressengine\Plugins\Banner\Widgets\Widget;
use Xpressengine\Plugins\Board\Components\Widgets\ArticleList\ArticleListWidget;
use Xpressengine\Plugins\Together\Components\Skins\ArticleList\Gallery\GallerySkin;
use Xpressengine\Plugins\Together\Components\Skins\ArticleList\Latest\LatestSkin;
use Xpressengine\Plugins\Together\Components\Skins\ArticleList\Media\MediaSkin;
use Xpressengine\Plugins\Together\Components\Skins\ArticleList\Notice\NoticeSkin;
use Xpressengine\Plugins\Together\Components\Skins\Banner\Category\CategorySkin;
use Xpressengine\Plugins\Together\Components\Skins\Banner\Dday\DdaySkin;
use Xpressengine\Plugins\Together\Plugin as TogetherPlugin;
use Xpressengine\Support\Migration;
use Xpressengine\User\UserInterface;
use Xpressengine\Widget\WidgetBoxHandler;

/**
 * Class ThemeMigration
 *
 * @category    Migrations
 * @package     Xpressengine\Migrations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class ThemeMigration extends Migration
{
    private const string NOTICE_TYPE = 'notice';

    private const string BLOG_TYPE = 'blog';

    private const string BOARD_TYPE = 'board';

    private const string GALLERY_TYPE = 'gallery';

    public function installed(string $site_key = 'default'): void
    {
        DB::table(table: 'config')->insertOrIgnore(
            [
                [
                    'name' => 'theme',
                    'vars' => '[]',
                    'site_key' => $site_key,
                ],
                [
                    'name' => 'theme.settings',
                    'vars' => '[]',
                    'site_key' => $site_key,
                ],
            ],
        );

        if ($site_key === 'default') {
            DB::table(table: 'config')->insertOrIgnore([
                'name' => 'theme.settings.theme/together@together',
                'vars' => '[]',
                'site_key' => $site_key,
            ]);
        }
    }

    public function initialized(): void
    {
        if (
            XeTheme::hasThemeInstance('theme/together@together.0')
            && XeTheme::hasThemeInstance('theme/together@together.1')
        ) {
            return;
        }

        foreach ([
            'desktop',
            'mobile',
        ] as $mode) {
            if (! XeTheme::getSiteThemeId($mode)) {
                XeTheme::setSiteTheme('theme/together@together.0', $mode);
            }
        }

        $this->setTogetherTheme();

        $siteKey = XeSite::getCurrentSiteKey();

        $menus = XeMenu::menus()
            ->fetchBySiteKey($siteKey, 'items')
            ->getDictionary();

        $widgetpageId = '';
        $noticeBoardId = '';
        $blogBoardId = '';
        $boardBoardId = '';
        $galleryBoardId = '';

        foreach ($menus as $menu) {
            foreach ($menu->items as $menuItem) {
                if ($menuItem->type == 'board@board') {
                    switch ($menuItem->url) {
                        case self::NOTICE_TYPE:
                            $noticeBoardId = $menuItem->id;

                            break;

                        case self::BLOG_TYPE:
                            $blogBoardId = $menuItem->id;

                            break;

                        case self::BOARD_TYPE:
                            $boardBoardId = $menuItem->id;

                            break;

                        case self::GALLERY_TYPE:
                            $galleryBoardId = $menuItem->id;

                            break;
                    }
                } elseif ($menuItem->type == 'widgetpage@widgetpage') {
                    $widgetpageId = $menuItem->id;
                }
            }
        }

        $this->storeBoardContents(self::NOTICE_TYPE, $noticeBoardId);
        $this->storeBoardContents(self::BLOG_TYPE, $blogBoardId);
        $this->storeBoardContents(self::BOARD_TYPE, $boardBoardId);
        $this->storeBoardContents(self::GALLERY_TYPE, $galleryBoardId);

        $boardIds = [
            'notice' => $noticeBoardId,
            'blog' => $blogBoardId,
            'board' => $boardBoardId,
            'gallery' => $galleryBoardId,
        ];

        $this->settingWidgetpage(
            $widgetpageId,
            $boardIds,
        );
    }

    public function setTogetherTheme(): void
    {
        $hasDefault = XeTheme::hasThemeInstance('theme/together@together.0');
        $hasMain = XeTheme::hasThemeInstance('theme/together@together.1');

        if ($hasDefault && $hasMain) {
            return;
        }

        $multiLines = [
            'headerTitle' => [
                'ko' => 'Welcome!'.PHP_EOL.'XE3 Theme Together',
                'en' => 'Welcome!'.PHP_EOL.'XE3 Theme Together',
            ],
            'headerDescription' => [
                'ko' => 'XE3에 오신걸 환영합니다.'.PHP_EOL.'XE3와 함께 손쉬운 나만의 웹사이트를 만들어보세요.',
                'en' => 'Welcome to XE3.'.PHP_EOL.'Create your personalized website with XE3.',
            ],
        ];

        foreach ($multiLines as $key => $lang) {
            $langKey = XeLang::genUserKey();

            foreach ($lang as $locale => $value) {
                XeLang::save($langKey, $locale, $value, true);
            }

            $multiLines[$key] = $langKey;
        }

        $singleLines = [
            'logoText' => [
                'ko' => 'Together',
                'en' => 'Together',
            ],
            'slogan' => [
                'ko' => 'Welcome! XE3 Theme Together',
                'en' => 'Welcome! XE3 Theme Together',
            ],
        ];

        foreach ($singleLines as $key => $lang) {
            $langKey = XeLang::genUserKey();

            foreach ($lang as $locale => $value) {
                XeLang::save($langKey, $locale, $value, false);
            }

            $singleLines[$key] = $langKey;
        }

        $default = [
            '_configId' => 'theme/together@together.0',
            '_configTitle' => '기본',
            'layoutType' => 'sub',
            'logoType' => 'text',
            'logoImage' => ['path' => null],
            'useMainHeader' => 'N',
            'useSnb' => 'Y',
            'socialTwitter' => '',
            'socialYoutube' => '',
            'socialInstagram' => '',
            'socialFacebook' => '',
            'useCopyright' => 'Y',
            'copyrightContent' => '',
        ];

        if (! $hasDefault) {
            XeTheme::setThemeInstance(
                'theme/together@together.0',
                array_merge($default, $multiLines, $singleLines),
            );
        }

        if ($hasMain) {
            return;
        }

        $imgInfo = $this->storeImage(
            TogetherPlugin::path('assets/images/demo_images/main_img.jpg'),
            name: 'main_image.jpg',
        );

        $main = [
            '_configId' => 'theme/together@together.1',
            '_configTitle' => '메인페이지용',
            'layoutType' => 'main',
            'useMainHeader' => 'Y',
            'headerImage' => [
                'id' => $imgInfo['id'],
                'path' => $imgInfo['path'],
                'filename' => $imgInfo['filename'],
            ],
        ];

        XeTheme::setThemeInstance(
            'theme/together@together.1',
            array_merge($default, $main, $multiLines, $singleLines),
        );
    }

    public function storeBoardContents(string $boardType, string $boardId): void
    {

        $config = app('xe.board.config')->get($boardId);

        if ($config === null || DB::table('documents')->where('instance_id', $boardId)->exists()) {
            return;
        }

        $user = Auth::user();

        if (! $user instanceof UserInterface) {
            throw new RuntimeException(
                '초기 게시글을 등록하려면 인증된 XE 사용자가 필요합니다.',
            );
        }

        $contents = [];

        switch ($boardType) {
            case self::NOTICE_TYPE:
                $contents = $this->getNoticeBoardContents();

                break;

            case self::BLOG_TYPE:
                $contents = $this->getBlogBoardContents();

                break;

            case self::BOARD_TYPE:
                $contents = $this->getBoardBoardContents();

                break;

            case self::GALLERY_TYPE:
                $contents = $this->getGalleryBoardContents();

                break;
        }

        $startTime = time();
        $contentCount = 0;

        foreach ($contents as $content) {
            $content['instance_id'] = $boardId;

            $boardItem = app('xe.board.handler')->add($content, $user, $config);

            $newWriteTimeTimestamp = strtotime('+'.$contentCount++.' minutes', $startTime);
            $newWriteTimeString = date('Y-m-d H:i:s', $newWriteTimeTimestamp);

            $boardItem->setAttribute('head', $newWriteTimeTimestamp.'-'.$boardItem->id);
            $boardItem->setAttribute('created_at', $newWriteTimeString);
            $boardItem->setAttribute('updated_at', $newWriteTimeString);

            $boardItem->save();
        }
    }

    public function getNoticeBoardContents(): array
    {
        return [
            $this->buildDdayNoticeBanner(),
            $this->buildPermissionNoticeBanner(),
        ];
    }

    private function buildDdayNoticeBanner(): array
    {
        $firstExampleImageInfo = $this->storeImage(
            TogetherPlugin::path('assets/images/demo_images/board_banner_setting_first_ex.png'),
            name: 'board_banner_setting_first_ex.png',
        );

        $secondExampleImageInfo = $this->storeImage(
            TogetherPlugin::path('assets/images/demo_images/board_banner_setting_second_ex.png'),
            name: 'board_banner_setting_second_ex.png',
        );

        $bannerSettingLink = $this->settingsLink(
            routeName: 'settings.setting.permissions',
            label: '사이트관리 > 플러그인 > 설치된 플러그인 > 배너 설정',
        );

        $bannerContent = <<<HTML
            {$this->demoImage($firstExampleImageInfo)}<br/>
            {$this->demoImage($secondExampleImageInfo)}
            <p>
                메인 페이지의 D-Day 배너를 설정하세요.<br/>
                배너 설정은 {$bannerSettingLink}에서 설정할 수 있습니다.
            </p>
        HTML;

        return [
            'title' => 'D-Day 배너 설정하기',
            'slug' => 'D-Day 배너 설정하기',
            'content' => $bannerContent,
            '_coverId' => '',
            'allow_comment' => '1',
            'use_alarm' => '1',
            'file' => null,
            'format' => 10,
            '_files' => [],
            '_hashTags' => [],
        ];
    }

    private function buildPermissionNoticeBanner(): array
    {
        $exampleImageInfo = $this->storeImage(
            TogetherPlugin::path('assets/images/demo_images/board_site_permission_ex.png'),
            name: 'board_site_permission_ex.png',
        );

        $permissionSettingLink = $this->settingsLink(
            routeName: 'settings.setting.permissions',
            label: '사이트관리 > 설정 > 관리페이지 권한 설정',
        );

        $permissionContent = <<<HTML
            {$this->demoImage($exampleImageInfo)}
            <p>
                사이트의 관리 권한을 설정하세요.<br/>
                권한 설정은 {$permissionSettingLink}에서 수정할 수 있습니다.
            </p>
        HTML;

        return [
            'title' => '관리페이지 권한 설정하기',
            'slug' => '관리페이지 권한 설정하기',
            'content' => $permissionContent,
            '_coverId' => '',
            'allow_comment' => '1',
            'use_alarm' => '1',
            'file' => null,
            'format' => 10,
            '_files' => [],
            '_hashTags' => [],
        ];
    }

    public function getBlogBoardContents(): array
    {
        return [
            $this->buildPluginManagementBanner(),
            $this->makeThemeDesignBlogContent(),
            $this->makeMenuStructureBlogContent(),
            $this->makeHomeSettingBlogContent(),
            $this->makeSiteSettingBlogContent(),
            $this->makeTogetherIntroBlogContent(),
        ];
    }

    private function buildPluginManagementBanner(): array
    {
        $thumbNailInfo = $this->storeImage(
            TogetherPlugin::path('assets/images/demo_images/blog6_thumb.jpg'),
            name: 'blog6_thumb.jpg',
        );

        $themeImageInfo = $this->storeImage(
            TogetherPlugin::path('assets/images/demo_images/theme_install.png'),
            name: 'theme_install.png',
        );

        $extensionImageInfo = $this->storeImage(
            TogetherPlugin::path('assets/images/demo_images/extension_install.png'),
            name: 'extension_install.png',
        );

        $themeInstallLink = $this->settingsLink(
            routeName: 'settings.theme.install',
            label: '사이트관리 > 테마 > 테마 추가',
        );

        $extensionInstallLink = $this->settingsLink(
            routeName: 'settings.extension.install',
            label: '사이트관리 > 익스텐션 > 익스텐션 추가',
        );

        $pluginManagementContent = <<<HTML
            <p>
                스토어에서 플러그인을 설치하여 사이트를 풍성하게 만들어보세요.<br/>
                {$this->demoImage($themeImageInfo)}
                <br/>테마는 {$themeInstallLink}에서 추가 할 수 있습니다.<br/><br/>
                {$this->demoImage($extensionImageInfo)}
                <br/>익스텐션은 {$extensionInstallLink}에서 추가 할 수 있습니다.
            </p>
        HTML;

        return [
            'title' => '플러그인 관리하기',
            'slug' => '플러그인 관리하기',
            'content' => $pluginManagementContent,
            '_coverId' => $thumbNailInfo['id'],
            'allow_comment' => '1',
            'use_alarm' => '1',
            'file' => null,
            'format' => 10,
            '_files' => [],
            '_hashTags' => [],
        ];
    }

    private function makeThemeDesignBlogContent(): array
    {
        $thumbNailInfo = $this->storeImage(
            TogetherPlugin::path('assets/images/demo_images/blog5_thumb.jpg'),
            name: 'blog5_thumb.jpg',
        );

        $exampleImageInfo = $this->storeImage(
            TogetherPlugin::path('assets/images/demo_images/board_theme_ex.png'),
            name: 'board_theme_ex.png',
        );

        $themeSettingLink = $this->settingsLink(
            routeName: 'settings.edit.theme',
            label: '사이트관리 > 테마 > 테마 설정',
        );

        $themeDesignContent = <<<HTML
            {$this->demoImage($exampleImageInfo)}
            <p>
                다른 테마가 필요하신가요? 내가 만든 테마를 적용하고 싶으신가요?<br/>
                {$themeSettingLink}에서 변경할 수 있습니다.
            </p>
        HTML;

        return [
            'title' => '테마 디자인 변경하기',
            'slug' => '테마 디자인 변경하기',
            'content' => $themeDesignContent,
            '_coverId' => $thumbNailInfo['id'],
            'allow_comment' => '1',
            'use_alarm' => '1',
            'file' => null,
            'format' => 10,
            '_files' => [],
            '_hashTags' => [],
        ];
    }

    private function makeMenuStructureBlogContent(): array
    {
        $thumbNailInfo = $this->storeImage(
            TogetherPlugin::path('assets/images/demo_images/blog4_thumb.jpg'),
            name: 'blog4_thumb.jpg',
        );

        $exampleImageInfo = $this->storeImage(
            TogetherPlugin::path('assets/images/demo_images/board_sitemap_menu_ex.png'),
            name: 'board_sitemap_menu_ex.png',
        );

        $menuSettingLink = $this->settingsLink(
            routeName: 'settings.menu.index',
            label: '사이트 관리 > 사이트맵 > 사이트메뉴 편집',
        );

        $menuStructureContent = <<<HTML
            {$this->demoImage($exampleImageInfo)}
            <p>
                메뉴를 만들어 사이트맵을 구성해보세요.<br/>
                {$menuSettingLink}에서 메뉴를 설정합니다.
            </p>
        HTML;

        return [
            'title' => '메뉴 구조 구성하기',
            'slug' => '메뉴 구조 구성하기',
            'content' => $menuStructureContent,
            '_coverId' => $thumbNailInfo['id'],
            'allow_comment' => '1',
            'use_alarm' => '1',
            'file' => null,
            'format' => 10,
            '_files' => [],
            '_hashTags' => [],
        ];
    }

    private function makeHomeSettingBlogContent(): array
    {
        $thumbNailInfo = $this->storeImage(
            TogetherPlugin::path('assets/images/demo_images/blog3_thumb.jpg'),
            name: 'blog3_thumb.jpg',
        );

        $exampleImageInfo = $this->storeImage(
            TogetherPlugin::path('assets/images/demo_images/board_sitemap_home_ex.png'),
            name: 'board_sitemap_home_ex.png',
        );

        $homeSettingLink = $this->settingsLink(
            routeName: 'settings.menu.index',
            label: '사이트 관리 > 사이트맵 > 사이트 메뉴 편집',
        );

        $homeContent = <<<HTML
            {$this->demoImage($exampleImageInfo)}
            <p>
                사이트 홈을 설정해 보세요.<br/>
                {$homeSettingLink}에서 홈을 설정합니다.
            </p>
        HTML;

        return [
            'title' => '홈 화면 변경하기',
            'slug' => '홈 화면 변경하기',
            'content' => $homeContent,
            '_coverId' => $thumbNailInfo['id'],
            'allow_comment' => '1',
            'use_alarm' => '1',
            'file' => null,
            'format' => 10,
            '_files' => [],
            '_hashTags' => [],
        ];
    }

    private function makeSiteSettingBlogContent(): array
    {
        $thumbNailInfo = $this->storeImage(
            TogetherPlugin::path('assets/images/demo_images/blog2_thumb.jpg'),
            name: 'blog2_thumb.jpg',
        );

        $exampleImageInfo = $this->storeImage(
            TogetherPlugin::path('assets/images/demo_images/board_site_setting_ex.png'),
            name: 'board_site_setting_ex.png',
        );

        $siteSettingLink = $this->settingsLink(
            routeName: 'settings.setting.edit',
            label: '사이트 관리 > 설정 > 사이트 기본설정',
        );

        $siteSettingContent = <<<HTML
            {$this->demoImage($exampleImageInfo)}
            <p>
                홈페이지 기본 설정을 변경해 보세요.<br/>
                {$siteSettingLink}에서 사이트 제목을 설정할 수 있습니다.
            </p>
        HTML;

        return [
            'title' => '사이트 기본 설정을 확인해보세요',
            'slug' => '사이트 기본 설정을 확인해보세요',
            'content' => $siteSettingContent,
            '_coverId' => $thumbNailInfo['id'],
            'allow_comment' => '1',
            'use_alarm' => '1',
            'file' => null,
            'format' => 10,
            '_files' => [],
            '_hashTags' => [],
        ];
    }

    private function makeTogetherIntroBlogContent(): array
    {
        $thumbNailInfo = $this->storeImage(
            TogetherPlugin::path('assets/images/demo_images/blog1_thumb.jpg'),
            name: 'blog1_thumb.jpg',
        );

        $defaultSkinImageInfo = $this->storeImage(
            TogetherPlugin::path('assets/images/demo_images/default_skin.png'),
            name: 'default_skin.png',
        );

        $gallerySkinImageInfo = $this->storeImage(
            TogetherPlugin::path('assets/images/demo_images/gallery_skin.png'),
            name: 'gallery_skin.png',
        );

        $blogSkinImageInfo = $this->storeImage(
            TogetherPlugin::path('assets/images/demo_images/blog_skin.png'),
            name: 'blog_skin.png',
        );

        $ddaySampleImageInfo = $this->storeImage(
            TogetherPlugin::path('assets/images/demo_images/dday_sample.png'),
            name: 'dday_sample.png',
        );

        $togetherIntroContent = <<<HTML
            <p>
                XE3 공식테마 Together를 설치해주셔서 감사합니다.<br/>
                다양한 게시판 위젯과 디데이, 카테고리 위젯을 제공하고 있습니다.<br/>
                Together theme로 개성있는 나만의 웹 사이트를 제작해보세요.<br/>
            </p>
            <p><span style="font-size:16px;"><b>◆ 원하는 형태의 게시판을 게시판 스킨 변경으로 자유롭게 배치해보세요</b></span></p>
            {$this->demoImage($defaultSkinImageInfo)}
            <p>리스트형 게시판 (기본)</p>
            {$this->demoImage($gallerySkinImageInfo)}
            <p>갤러리형 게시판</p>
            {$this->demoImage($blogSkinImageInfo)}
            <p>블로그형 게시판</p>
            <p><span style="font-size:16px;"><b>◆ D day 위젯을 통해 중요 알림을 공지해보세요</b></span></p>
            {$this->demoImage($ddaySampleImageInfo)}
        HTML;

        return [
            'title' => 'XE Theme Together를 소개합니다',
            'slug' => 'XE Theme Together를 소개합니다',
            'content' => $togetherIntroContent,
            '_coverId' => $thumbNailInfo['id'],
            'allow_comment' => '1',
            'use_alarm' => '1',
            'file' => null,
            'format' => 10,
            '_files' => [],
            '_hashTags' => [],
        ];
    }

    public function getBoardBoardContents(): array
    {
        return [
            $this->makeStoreBetaBoardContent(),
            $this->buildCreatorSupportBoard(),
            $this->makeCreatorIntroBoardContent(),
            $this->makeStoreIntroBoardContent(),
        ];
    }

    private function makeStoreBetaBoardContent(): array
    {
        $exampleImageInfo = $this->storeImage(
            TogetherPlugin::path('assets/images/demo_images/board4.png'),
            name: 'board4.png',
        );

        $storeBetaContent = <<<HTML
            {$this->demoImage($exampleImageInfo)}
            <p>
                베타 기간동안 창작자를 위해 플랫폼 수수료를 대폭 낮추고 XEHub에서 기술지원을 드리려고 합니다.<br/>
                무료, 유료 플러그인이 유통되기 시작하면 정식 오픈을 할 예정이니, 창작자로서 참여하고 싶다면 서두르세요!
            </p>
        HTML;

        return [
            'title' => '스토어는 왜 베타인가요?',
            'slug' => '스토어는 왜 베타인가요?',
            'content' => $storeBetaContent,
            '_coverId' => '',
            'allow_comment' => '1',
            'use_alarm' => '1',
            'file' => null,
            'format' => 10,
            '_files' => [],
            '_hashTags' => [],
        ];
    }

    private function buildCreatorSupportBoard(): array
    {
        $exampleImageInfo = $this->storeImage(
            TogetherPlugin::path('assets/images/demo_images/board3.png'),
            name: 'board3.png',
        );

        $creatorSupportContent = <<<HTML
            {$this->demoImage($exampleImageInfo)}
            <p>
                XEHub는 창작자분들의 창의성을 응원하고 다양한 프로그램을 통해 열심히 도움을 드립니다.<br/>
                XE Study에 참여하여 창작자가 될 수 있고, 초기 판매자가 되어 XE의 플러그인 시장을 확보할 수도 있습니다.
            </p>
        HTML;

        return [
            'title' => '창작자를 위해 준비했어요!',
            'slug' => '창작자를 위해 준비했어요!',
            'content' => $creatorSupportContent,
            '_coverId' => '',
            'allow_comment' => '1',
            'use_alarm' => '1',
            'file' => null,
            'format' => 10,
            '_files' => [],
            '_hashTags' => [],
        ];
    }

    private function makeCreatorIntroBoardContent(): array
    {
        $exampleImageInfo = $this->storeImage(
            TogetherPlugin::path('assets/images/demo_images/board2.png'),
            name: 'board2.png',
        );

        $creatorIntroContent = <<<HTML
            {$this->demoImage($exampleImageInfo)}
            <p>
                XE Store에서 창작자는 무료로 개발한 플러그인을 오픈소스로 공개하여 사용자의 피드백을 받아볼 수 있고,<br/>
                유료 플러그인을 게시하여 창작자가 만든 제품의 가치만큼 수익을 얻을 수 있습니다.<br/>
                여러분의 번뜩이는 아이디어와 지식으로 아직 부족한 XE Store를 가득 채우기를 고대하고 있어요.
            </p>
        HTML;

        return [
            'title' => 'XE창작자는 무엇인가요?',
            'slug' => 'XE창작자는 무엇인가요?',
            'content' => $creatorIntroContent,
            '_coverId' => '',
            'allow_comment' => '1',
            'use_alarm' => '1',
            'file' => null,
            'format' => 10,
            '_files' => [],
            '_hashTags' => [],
        ];
    }

    private function makeStoreIntroBoardContent(): array
    {
        $exampleImageInfo = $this->storeImage(
            TogetherPlugin::path('assets/images/demo_images/board1.png'),
            name: 'board1.png',
        );

        $storeIntroContent = <<<HTML
            {$this->demoImage($exampleImageInfo)}
            <p>
                창작자는 자신이 만든 플러그인을 공개하거나 판매할 수 있고,<br/>
                XE3 사용자는 Store를 통해 마음에 드는 플러그인을 골라 웹사이트의 기능을 확장하고 아름답게 꾸밀 수 있습니다.
            </p>
        HTML;

        return [
            'title' => '스토어는 어떤 공간인가요?',
            'slug' => '스토어는 어떤 공간인가요?',
            'content' => $storeIntroContent,
            '_coverId' => '',
            'allow_comment' => '1',
            'use_alarm' => '1',
            'file' => null,
            'format' => 10,
            '_files' => [],
            '_hashTags' => [],
        ];
    }

    public function getGalleryBoardContents(): array
    {
        return [
            $this->makeFirstGalleryBoardContent(),
            $this->makeSecondGalleryBoardContent(),
            $this->makeThirdGalleryBoardContent(),
            $this->makeFourthGalleryBoardContent(),
            $this->makeFifthGalleryBoardContent(),
            $this->makeSixthGalleryBoardContent(),
        ];
    }

    private function makeFirstGalleryBoardContent(): array
    {
        $thumbNailInfo = $this->storeImage(
            TogetherPlugin::path('assets/images/demo_images/gallery1.jpg'),
            name: 'gallery1.jpg',
        );

        return [
            'title' => 'gallery1',
            'slug' => 'gallery1',
            'content' => '<p></p>',
            '_coverId' => $thumbNailInfo['id'],
            'allow_comment' => '1',
            'use_alarm' => '1',
            'file' => null,
            'format' => 10,
            '_files' => [],
            '_hashTags' => [],
        ];
    }

    private function makeSecondGalleryBoardContent(): array
    {
        $thumbNailInfo = $this->storeImage(
            TogetherPlugin::path('assets/images/demo_images/gallery2.jpg'),
            name: 'gallery2.jpg',
        );

        return [
            'title' => 'gallery2',
            'slug' => 'gallery2',
            'content' => '<p></p>',
            '_coverId' => $thumbNailInfo['id'],
            'allow_comment' => '1',
            'use_alarm' => '1',
            'file' => null,
            'format' => 10,
            '_files' => [],
            '_hashTags' => [],
        ];
    }

    private function makeThirdGalleryBoardContent(): array
    {
        $thumbNailInfo = $this->storeImage(
            TogetherPlugin::path('assets/images/demo_images/gallery3.jpg'),
            name: 'gallery3.jpg',
        );

        return [
            'title' => 'gallery3',
            'slug' => 'gallery3',
            'content' => '<p></p>',
            '_coverId' => $thumbNailInfo['id'],
            'allow_comment' => '1',
            'use_alarm' => '1',
            'file' => null,
            'format' => 10,
            '_files' => [],
            '_hashTags' => [],
        ];
    }

    private function makeFourthGalleryBoardContent(): array
    {
        $thumbNailInfo = $this->storeImage(
            TogetherPlugin::path('assets/images/demo_images/gallery4.jpg'),
            name: 'gallery4.jpg',
        );

        return [
            'title' => 'gallery4',
            'slug' => 'gallery4',
            'content' => '<p></p>',
            '_coverId' => $thumbNailInfo['id'],
            'allow_comment' => '1',
            'use_alarm' => '1',
            'file' => null,
            'format' => 10,
            '_files' => [],
            '_hashTags' => [],
        ];
    }

    private function makeFifthGalleryBoardContent(): array
    {
        $thumbNailInfo = $this->storeImage(
            TogetherPlugin::path('assets/images/demo_images/gallery5.jpg'),
            name: 'gallery5.jpg',
        );

        return [
            'title' => 'gallery5',
            'slug' => 'gallery5',
            'content' => '<p></p>',
            '_coverId' => $thumbNailInfo['id'],
            'allow_comment' => '1',
            'use_alarm' => '1',
            'file' => null,
            'format' => 10,
            '_files' => [],
            '_hashTags' => [],
        ];
    }

    private function makeSixthGalleryBoardContent(): array
    {
        $thumbNailInfo = $this->storeImage(
            TogetherPlugin::path('assets/images/demo_images/gallery6.jpg'),
            name: 'gallery6.jpg',
        );

        return [
            'title' => 'gallery6',
            'slug' => 'gallery6',
            'content' => '<p></p>',
            '_coverId' => $thumbNailInfo['id'],
            'allow_comment' => '1',
            'use_alarm' => '1',
            'file' => null,
            'format' => 10,
            '_files' => [],
            '_hashTags' => [],
        ];
    }

    public function settingWidgetpage(string $widgetpageId, array $boardIds): void
    {
        if ($widgetpageId === '') {
            return;
        }

        $group = $this->createBanner(
            '카테고리 배너',
            CategorySkin::getId(),
        );

        $this->storeBannerItem(
            $group,
            $this->getCategoryBannerContents(),
        );

        $ddayBanner = $this->createBanner(
            '디데이 배너',
            DdaySkin::getId(),
        );

        $this->storeBannerItem(
            $ddayBanner,
            $this->getDdayBannerContents(),
        );

        $mediaWidget = [
            'board_id' => $boardIds['blog'],
            'take' => '2',
            'recent_date' => 0,
            'order_type' => '',
            '@attributes' => [
                'id' => ArticleListWidget::getId(),
                'title' => '미디어 위젯',
                'skin-id' => MediaSkin::getId(),
            ],
        ];

        $categoryBannerWidget = [
            'group_id' => $group->getKey(),
            '@attributes' => [
                'id' => Widget::getId(),
                'title' => '카테고리 배너 위젯',
                'skin-id' => CategorySkin::getId(),
            ],
        ];

        $ddayBannerWidget = [
            'group_id' => $ddayBanner->getKey(),
            '@attributes' => [
                'id' => Widget::getId(),
                'title' => '디데이 배너 위젯',
                'skin-id' => DdaySkin::getId(),
            ],
        ];

        $boardWidget = [
            'board_id' => $boardIds['board'],
            'take' => '4',
            'recent_date' => 0,
            'order_type' => '',
            '@attributes' => [
                'id' => ArticleListWidget::getId(),
                'title' => '최신글 위젯',
                'skin-id' => LatestSkin::getId(),
            ],
        ];

        $noticeWidget = [
            'board_id' => $boardIds['notice'],
            'take' => '2',
            'recent_date' => 0,
            'order_type' => '',
            '@attributes' => [
                'id' => ArticleListWidget::getId(),
                'title' => 'NOTICE',
                'skin-id' => NoticeSkin::getId(),
            ],
        ];

        $galleryWidget = [
            'board_id' => $boardIds['gallery'],
            'take' => '6',
            'recent_date' => 0,
            'order_type' => '',
            '@attributes' => [
                'id' => ArticleListWidget::getId(),
                'title' => 'Gallery',
                'skin-id' => GallerySkin::getId(),
            ],
        ];

        app(WidgetBoxHandler::class)->update('widgetpage-'.$widgetpageId, [
            'content' => [
                [
                    [
                        'grid' => [
                            'md' => '12',
                        ],
                        'rows' => [],
                        'widgets' => [
                            $mediaWidget,
                        ],
                    ],
                ],

                [
                    [
                        'grid' => [
                            'md' => '12',
                        ],
                        'rows' => [],
                        'widgets' => [
                            $categoryBannerWidget,
                        ],
                    ],
                ],
                [
                    [
                        'grid' => [
                            'md' => '9',
                        ],
                        'rows' => [],
                        'widgets' => [
                            $ddayBannerWidget,
                        ],
                    ],
                    [
                        'grid' => [
                            'md' => '3',
                        ],
                        'rows' => [],
                        'widgets' => [
                            $boardWidget,
                        ],
                    ],
                ],
                [
                    [
                        'grid' => [
                            'md' => '12',
                        ],
                        'rows' => [],
                        'widgets' => [
                            $noticeWidget,
                        ],
                    ],
                ],

                [
                    [
                        'grid' => [
                            'md' => '12',
                        ],
                        'rows' => [],
                        'widgets' => [
                            $galleryWidget,
                        ],
                    ],
                ],
            ],
        ]);
    }

    public function createBanner(string $title, string $skin): Group
    {
        return app('xe.banner')->createGroup([
            'title' => $title,
            'skin' => $skin,
        ]);
    }

    public function storeBannerItem(Group $group, array $contents): void
    {
        foreach ($contents as $content) {
            app('xe.banner')->createItem($group, $content);
        }
    }

    private function getCategoryBannerContents(): array
    {
        return [
            $this->buildHomeCategoryBanner(),
            $this->buildMenuCategoryBanner(),
            $this->buildThemeCategoryBanner(),
            $this->buildPluginCategoryBanner(),
        ];
    }

    private function buildHomeCategoryBanner(): array
    {
        $imageInfo = $this->storeImage(
            TogetherPlugin::path('assets/images/demo_images/banner1.jpg'),
            name: 'banner1.jpg',
        );

        return [
            'status' => 'show',
            'title' => '홈 화면 변경하기',
            'content' => '사이트 홈을 설정해보세요',
            'link' => '/blog/홈-화면-변경하기',
            'image' => $imageInfo,
            'link_target' => '_blank',
        ];
    }

    private function buildMenuCategoryBanner(): array
    {
        $imageInfo = $this->storeImage(
            TogetherPlugin::path('assets/images/demo_images/banner2.jpg'),
            name: 'banner2.jpg',
        );

        return [
            'status' => 'show',
            'title' => '메뉴 구조 구성하기',
            'content' => '메뉴를 만들어 보세요',
            'link' => '/blog/메뉴-구조-구성하기',
            'image' => $imageInfo,
            'link_target' => '_blank',
        ];
    }

    private function buildThemeCategoryBanner(): array
    {
        $imageInfo = $this->storeImage(
            TogetherPlugin::path('assets/images/demo_images/banner3.jpg'),
            name: 'banner3.jpg',
        );

        return [
            'status' => 'show',
            'title' => '테마 디자인 변경하기',
            'content' => '다른 테마로 변경해보세요',
            'link' => '/blog/테마-디자인-변경하기',
            'image' => $imageInfo,
            'link_target' => '_blank',
        ];
    }

    private function buildPluginCategoryBanner(): array
    {
        $imageInfo = $this->storeImage(
            TogetherPlugin::path('assets/images/demo_images/banner4.jpg'),
            name: 'banner4.jpg',
        );

        return [
            'status' => 'show',
            'title' => '플러그인 관리하기',
            'content' => '새로운 플러그인을 설치해보세요',
            'link' => '/blog/플러그인-관리하기',
            'image' => $imageInfo,
            'link_target' => '_blank',
        ];
    }

    private function getDdayBannerContents(): array
    {
        $imageInfo = $this->storeImage(
            TogetherPlugin::path('assets/images/demo_images/dday.jpg'),
            name: 'dday.jpg',
        );

        $ddayBannerContent = 'XE의 멋진 익스텐션과 테마를 만나보세요!'.PHP_EOL.
            '마음에 드는 플러그인을 골라 웹사이트의 기능을 확장하고 아름답게 꾸며보세요!';

        $contents[] = [
            'status' => 'show',
            'title' => 'XE Store Beta Open',
            'content' => $ddayBannerContent,
            'link' => 'https://store.xehub.io',
            'image' => $imageInfo,
            'link_target' => '_blank',
            'etc' => ['dday_at' => '2019-02-27'],
        ];

        return $contents;
    }

    private function demoImage(array $imageInfo): string
    {
        $fileId = (string) $imageInfo['id'];

        return (new Html())->img((string) $imageInfo['path'], (string) $imageInfo['filename'])
            ->class('__xe_image')
            ->attribute('data-id', $fileId)
            ->attribute('xe-file-id', $fileId)
            ->toHtml();
    }

    private function settingsLink(string $routeName, string $label): string
    {
        return (new Html())->a(route(name: $routeName, absolute: false), $label)
            ->attribute('target', '_blank')
            ->toHtml();
    }

    private function storeImage(string $path, string $name): array
    {
        $file = file_get_contents($path);

        $imgFile = XeStorage::create($file, 'public/together/widget/sample', $name);
        $image = XeMedia::make($imgFile);

        return [
            'id' => $imgFile->getKey(),
            'filename' => $imgFile->clientname,
            'path' => $this->toRelativeUrl($image->url()),
        ];
    }

    private function toRelativeUrl(string $url): string
    {
        $path = parse_url($url, PHP_URL_PATH) ?? '';
        $query = parse_url($url, PHP_URL_QUERY);

        return is_string($query) ? $path.'?'.$query : $path;
    }
}
