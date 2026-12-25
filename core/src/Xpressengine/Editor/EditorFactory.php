<?php

/**
 * Class EditorFactory
 *
 * @category    Editor
 * @package     Xpressengine\Editor
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Editor;

use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Contracts\Container\Container;
use Xpressengine\Editor\Constructs\AbstractEditor;
use Xpressengine\Editor\Constructs\AbstractTool;
use Xpressengine\Editor\Exceptions\EditorNotFoundException;
use Xpressengine\Editor\Exceptions\InvalidEditorClassException;
use Xpressengine\Editor\Exceptions\InvalidEditorToolClassException;
use Xpressengine\Editor\Stores\EditorComponentStore;
use Xpressengine\Editor\Stores\EditorConfigStore;

/**
 * Class EditorFactory
 *
 * 등록된 Editor/EditorTool 클래스를 검증한 뒤 런타임 인스턴스로 생성한다.
 *
 * - Editor ID를 component class로 해석하고 Editor 계약을 따르는지 먼저 확인한다.
 * - 생성된 Editor에 인스턴스별 config를 연결해 호출부가 미완성 객체를 다루지 않도록 한다.
 * - 실제 인스턴스 생성은 Laravel 컨테이너에 위임하고 생성자 인자를 명시적으로 전달한다.
 *
 * @category    Editor
 * @package     Xpressengine\Editor
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class EditorFactory
{
    /**
     * 등록소 조회, 설정 로딩, 실제 객체 생성 경계를 한 생성 지점에 모은다.
     */
    public function __construct(
        private Container $container,
        private EditorComponentStore $editorComponentStore,
        private EditorConfigStore $editorConfigStore,
    ) {
    }

    /**
     * 등록된 Editor ID만 완성된 Editor 인스턴스로 생성해 호출부에 동일한 런타임 계약을 보장한다.
     *
     * @throws BindingResolutionException
     * @throws EditorNotFoundException
     * @throws InvalidEditorClassException
     */
    public function makeEditor(string $editorId, string $instanceId): AbstractEditor
    {
        $componentClass = $this->editorComponentStore->findEditorClass(
            $editorId,
        );

        if ($componentClass === null) {
            throw new EditorNotFoundException();
        }

        return $this->makeEditorFromClass(
            $componentClass,
            $instanceId,
        );
    }

    /**
     * Editor component class를 직접 받아 완성된 Editor 인스턴스로 생성한다.
     *
     * @throws BindingResolutionException
     * @throws InvalidEditorClassException
     */
    public function makeEditorFromClass(string $componentClass, string $instanceId): AbstractEditor
    {
        $this->assertEditorClass(
            $componentClass,
        );

        /** @var AbstractEditor $editor */
        $editor = $this->container->make($componentClass, [
            'instanceId' => $instanceId,
        ]);

        $editorInstanceConfig = $this->editorConfigStore->loadInstanceConfig(
            $instanceId,
        );

        $editor->setConfig(
            $editorInstanceConfig,
        );

        return $editor;
    }

    /**
     * 등록된 EditorTool ID를 현재 Editor 인스턴스 문맥의 Tool 객체로 생성한다.
     *
     * @throws BindingResolutionException
     * @throws InvalidEditorToolClassException
     */
    public function makeTool(string $toolId, string $instanceId): ?AbstractTool
    {
        $componentClass = $this->editorComponentStore->findToolClass(
            $toolId,
        );

        if ($componentClass === null) {
            return null;
        }

        return $this->makeToolFromClass(
            $componentClass,
            $instanceId,
        );
    }

    /**
     * EditorTool component class를 직접 받아 Tool 인스턴스로 생성한다.
     *
     * @throws BindingResolutionException
     * @throws InvalidEditorToolClassException
     */
    public function makeToolFromClass(string $componentClass, string $instanceId): AbstractTool
    {
        $this->assertEditorToolClass(
            $componentClass,
        );

        /** @var AbstractTool $tool */
        $tool = $this->container->make($componentClass, [
            'instanceId' => $instanceId,
        ]);

        return $tool;
    }

    /**
     * 생성 대상 클래스가 Editor 계약을 구현하는지 확인한다.
     *
     * @throws InvalidEditorClassException
     *
     * @noinspection PhpRedundantOptionalArgumentInspection
     */
    private function assertEditorClass(string $componentClass): void
    {
        // 컨테이너로 생성하기 전에 등록 클래스가 Editor component 계약을 따르는지 먼저 걸러낸다.
        if (is_subclass_of($componentClass, class: AbstractEditor::class, allow_string: true)) {
            return;
        }

        throw new InvalidEditorClassException([
            'expected' => AbstractEditor::class,
            'actual' => $componentClass,
        ]);
    }

    /**
     * 생성 대상 클래스가 EditorTool 계약을 구현하는지 확인한다.
     *
     * @throws InvalidEditorToolClassException
     *
     * @noinspection PhpRedundantOptionalArgumentInspection
     */
    private function assertEditorToolClass(string $componentClass): void
    {
        // Tool은 Editor와 생성 경로가 다르므로 Tool 전용 추상 클래스를 기준으로 검증한다.
        if (is_subclass_of($componentClass, class: AbstractTool::class, allow_string: true)) {
            return;
        }

        throw new InvalidEditorToolClassException([
            'expected' => AbstractTool::class,
            'actual' => $componentClass,
        ]);
    }
}
