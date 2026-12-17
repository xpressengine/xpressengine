<?php

/**
 * SkinMake.php
 *
 * @category    Commands
 * @package     App\Console\Commands
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 */

namespace App\Console\Commands;

use App\Console\Commands\Plugin\Make\SkinMakeCommand;

/**
 * 기존 플러그인이 상속하는 클래스 이름을 유지하되 make:skin 명령은 한 번만 등록한다.
 */
class SkinMake extends SkinMakeCommand
{
}
