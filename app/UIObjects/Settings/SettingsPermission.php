<?php

/**
 * Class SettingsPermission
 *
 * @category    UIObjects
 * @package     App\UIObjects\Settings
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\UIObjects\Settings;

use App\UIObjects\Concerns\BuildsHtmlElements;
use Exception;
use Illuminate\Support\Arr;
use XeSite;
use Xpressengine\Permission\Grant;
use Xpressengine\UIObject\AbstractUIObject;
use Xpressengine\User\Repositories\UserGroupRepository;
use Xpressengine\User\Repositories\UserGroupRepositoryInterface;

/**
 * Class SettingsPermission
 *
 * 설정 화면에서 Permission UIObject를 감싸는 wrapper UIObject.
 *
 * @category    UIObjects
 * @package     App\UIObjects\Settings
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SettingsPermission extends AbstractUIObject
{
    use BuildsHtmlElements;

    /**
     * permission 인자를 가져오기 위한 키.
     */
    private const string ARG_PERMISSION = 'permission';

    /**
     * site_key 인자를 가져오기 위한 키.
     */
    private const string ARG_SITE_KEY = 'site_key';

    /**
     * permission payload 내부 제목 키.
     */
    private const string KEY_TITLE = 'title';

    /**
     * permission payload 내부 권한 키.
     */
    private const string KEY_ACCESS = 'access';

    /**
     * permission UIObject 생성 시 사용되는 mode.
     */
    private const string PERMISSION_MODE = '';

    /**
     * permission UIObject 생성 시 사용되는 기본 title.
     */
    private const string PERMISSION_TITLE = 'access';

    /**
     * permission UIObject 식별자.
     */
    private const string PERMISSION_UI_OBJECT_ID = 'permission';

    /**
     * wrapper class.
     */
    private const string WRAPPER_CLASS = 'form-group';

    /**
     * 기본 grant 구조.
     *
     * @var array<string, mixed>
     */
    private const array DEFAULT_GRANT = [
        Grant::RATING_TYPE => '',
        Grant::GROUP_TYPE => [],
        Grant::USER_TYPE => [],
        Grant::EXCEPT_TYPE => [],
    ];

    /**
     * UIObject 레지스트리 식별자.
     */
    protected static string $id = 'uiobject/xpressengine@registeredPermission';

    /**
     * permission 제목.
     */
    private string $title = '';

    /**
     * permission payload.
     */
    private array $permission = [];

    /**
     * site key.
     */
    private string $siteKey = '';

    /**
     * 설정 화면에서 Permission UIObject를 감싸는 wrapper UIObject.
     */
    public function __construct(array $args = [])
    {
        parent::__construct($args);

        $this->initializeProperties($args);
    }

    /**
     * permission wrapper 렌더링 문자열을 반환한다.
     *
     * @throws Exception
     */
    public function render(): string
    {
        $content = $this->renderPermissionObject();

        $this->template = $this->generateBox(
            title: $this->title,
            content: $content,
        );

        return parent::render();
    }

    /**
     * 전달받은 args를 내부 상태로 정규화한다.
     */
    private function initializeProperties(array $args): void
    {
        $permission = Arr::get(
            $args,
            key: self::ARG_PERMISSION,
            default: [],
        );

        $this->permission = is_array($permission) ? $permission : [];

        $this->title = (string) Arr::get(
            $this->permission,
            key: self::KEY_TITLE,
            default: '',
        );

        $this->siteKey = (string) Arr::get(
            $args,
            key: self::ARG_SITE_KEY,
            default: XeSite::getCurrentSiteKey(),
        );
    }

    /**
     * permission UIObject의 grant payload를 기본값 포함 형태로 정규화한다.
     */
    private function normalizeGrant(mixed $grant): array
    {
        if (! is_array($grant)) {
            return self::DEFAULT_GRANT;
        }

        return array_merge(self::DEFAULT_GRANT, $grant);
    }

    /**
     * permission UIObject를 렌더링한다.
     *
     * @throws Exception
     */
    private function renderPermissionObject(): string
    {
        return (string) uio(
            id: self::PERMISSION_UI_OBJECT_ID,
            args: $this->buildPermissionObjectArguments(),
        );
    }

    /**
     * 전달된 인자와 현재 상태로 permission UIObject 인자 셋을 구성한다.
     */
    private function buildPermissionObjectArguments(): array
    {
        return [
            'mode' => self::PERMISSION_MODE,
            'title' => self::PERMISSION_TITLE,
            'grant' => $this->normalizeGrant(
                Arr::get($this->permission, key: self::KEY_ACCESS),
            ),
            'groups' => $this->loadGroups(),
        ];
    }

    /**
     * 현재 사이트 기준 그룹 목록을 조회한다.
     */
    private function loadGroups(): mixed
    {
        /** @var UserGroupRepository $groups */
        $groups = app(UserGroupRepositoryInterface::class);

        return $groups->query()
            ->where('site_key', $this->siteKey)
            ->get();
    }

    /**
     * data-title를 포함한 permission 박스를 렌더링한다.
     */
    private function generateBox(string $title, string $content): string
    {
        $escapedTitle = $this->escapeAttributeValue(
            $title,
        );

        return $this->renderHtmlElement(
            $this->htmlElement(
                tag: 'div',
                attributes: [
                    'class' => self::WRAPPER_CLASS,
                    'data-title' => $escapedTitle,
                ],
                children: $content,
            ),
        );
    }

    /**
     * data-* 속성 바인딩용 문자열로 정규화한다.
     */
    private function escapeAttributeValue(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        // 스칼라 타입과 null만 문자열로 안전 변환해 data-* 속성 직렬화 대상으로 제한한다.
        if (is_scalar($value) || $value === null) {
            return (string) $value;
        }

        return '';
    }
}
