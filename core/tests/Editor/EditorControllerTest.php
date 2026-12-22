<?php

/**
 * Class EditorControllerTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Editor
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Editor;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

final class EditorControllerTest extends TestCase
{
    public static function uploadLimits(): array
    {
        return [
            'total cannot raise the PHP cap' => [5, 10, ['fileMaxSize']],
            'total cannot be less than one file' => [3, 2, ['fileMaxSize', 'attachMaxSize']],
            'total may cover multiple requests' => [4, 10, []],
            'empty file limit inherits' => [null, 6, []],
            'empty total does not remove PHP cap' => [5, null, ['fileMaxSize']],
        ];
    }

    #[DataProvider('uploadLimits')]
    public function test_file_and_attachment_limits_are_enforced_together(
        ?int $file,
        ?int $total,
        array $invalid
    ): void {
        $process = new Process(
            [
                PHP_BINARY,
                '-d', 'upload_max_filesize=4194304',
                '-d', 'post_max_size=4194304',
                '-r', <<<'PHP'
require 'vendor/autoload.php';

$controller = new \App\Http\Controllers\EditorController(
    \Mockery::mock(\Xpressengine\Storage\Storage::class),
    \Mockery::mock(\Xpressengine\Editor\EditorHandler::class),
    \Mockery::mock(\Xpressengine\Media\MediaManager::class),
);
$input = json_decode(file_get_contents('php://stdin'), true, 512, JSON_THROW_ON_ERROR);
$request = \Xpressengine\Http\Request::create('/editor', 'POST', $input);
$rules = (new \ReflectionMethod($controller, 'buildFileSizeRules'))->invoke($controller, $request);
$validator = new \Illuminate\Validation\Factory(
    new \Illuminate\Translation\Translator(new \Illuminate\Translation\ArrayLoader, 'en'),
);

echo json_encode($validator->make($input, $rules)->errors()->keys(), JSON_THROW_ON_ERROR);
\Mockery::close();
PHP,
            ],
            dirname(__DIR__, 3),
            timeout: 5,
        );
        $process->setInput(json_encode([
            'fileMaxSize' => $file,
            'attachMaxSize' => $total,
        ], JSON_THROW_ON_ERROR));
        $process->mustRun();

        $this->assertSame($invalid, json_decode(
            $process->getOutput(),
            true,
            512,
            JSON_THROW_ON_ERROR,
        ));
    }
}
