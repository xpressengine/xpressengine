<?php

/**
 * Class DraftMigration
 *
 * @category    Migrations
 * @package     Xpressengine\Migrations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Migrations;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Xpressengine\Support\Migration;

/**
 * Class DraftMigration
 *
 * @category    Migrations
 * @package     Xpressengine\Migrations
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class DraftMigration extends Migration
{
    private const string TABLE = 'draft';

    public function install(): void
    {
        $this->createDraft();
    }

    private function createDraft(): void
    {
        if (Schema::hasTable(self::TABLE)) {
            return;
        }

        Schema::create(
            self::TABLE,
            static function (Blueprint $blueprint): void {
                $blueprint->engine = 'InnoDB';

                $blueprint->string('id', 36)
                    ->comment('임시글 고유 ID');

                $blueprint->string('user_id', 36)
                    ->comment('작성자 사용자 ID');

                $blueprint->string('key')
                    ->comment('임시 저장 키 (예: 콘텐츠 또는 인스턴스 식별자)');

                $blueprint->text('val')
                    ->comment('임시 저장된 본문 내용');

                $blueprint->mediumText('etc')
                    ->comment('기타 부가 메타 정보');

                $blueprint->boolean('is_auto')
                    ->default(false)
                    ->comment('자동 저장 여부 (0: 수동, 1: 자동 저장)');

                $blueprint->timestamp('created_at')
                    ->nullable()
                    ->comment('임시 저장 생성일시');

                $blueprint->primary('id');
            }
        );
    }
}
