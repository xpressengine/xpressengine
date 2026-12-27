<?php

/**
 * Class EditorPolicyServiceProvider
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Editor\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Xpressengine\Editor\Constructs\AbstractEditor;
use Xpressengine\Editor\Policies\EditorPolicy;

/**
 * Class EditorPolicyServiceProvider
 *
 * Editor 권한 정책을 Laravel Gate에 등록한다.
 *
 * - AbstractEditor 대상 Gate 호출이 EditorPolicy로 위임되도록 매핑한다.
 * - 업로드/다운로드 같은 Editor instance permission 판단을 Laravel authorization 경계에 연결한다.
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Providers
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class EditorPolicyServiceProvider extends ServiceProvider
{
    /**
     * Gate에 등록할 Editor 모델형 객체와 Policy 매핑이다.
     *
     * @var array<class-string, class-string>
     */
    private array $policies = [
        AbstractEditor::class => EditorPolicy::class,
    ];

    /**
     * 애플리케이션 부팅 단계에서 Policy를 Gate에 등록한다.
     */
    public function boot(): void
    {
        foreach ($this->policies as $class => $policy) {
            Gate::policy($class, $policy);
        }
    }
}
