<?php

/**
 * Class XeCategory
 *
 * @category    Category
 * @package     App\Facades
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Facades;

use Illuminate\Support\Facades\Facade;
use Xpressengine\Category\CategoryHandler;
use Xpressengine\Category\Models\Category;
use Xpressengine\Category\Repositories\CategoryItemRepository;
use Xpressengine\Category\Repositories\CategoryRepository;

/**
 * Class XeCategory
 *
 * 카테고리(Category) 도메인의 주요 기능에 접근하기 위한 Facade입니다.
 *
 * @method static Category createCate(array $attributes) 새로운 카테고리 생성
 * @method static Category updateCate(Category $category, array $attributes = []) 카테고리 정보 수정
 * @method static bool deleteCate(Category $category) 카테고리 삭제
 * @method static CategoryRepository cates() 카테고리 저장소 반환
 * @method static CategoryItemRepository items() 카테고리 아이템 저장소 반환
 *
 * @mixin CategoryHandler
 *
 * @category    Category
 * @package     Xpressengine\Category
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class XeCategory extends Facade
{
    /**
     * 이 Facade가 참조할 서비스 컨테이너 바인딩 키를 반환합니다.
     *
     * Facade는 이 값을 통해 IoC 컨테이너에서 실제 구현체를
     * 해석(resolve)합니다.
     * 반환값은 항상 문자열이어야 하며, 동적으로 변경되지 않습니다.
     *
     * @return string 서비스 컨테이너 바인딩 키
     */
    protected static function getFacadeAccessor(): string
    {
        return CategoryHandler::class;
    }
}
