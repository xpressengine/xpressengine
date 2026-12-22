<?php

/**
 * Class JSFileTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Frontend
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xehub.io>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Frontend;

use ReflectionProperty;
use Xpressengine\Presenter\Html\Tags\JSFile;

class JSFileTest extends \PHPUnit\Framework\TestCase
{
    /**
     * @var JSFile
     */
    protected $jsFile;

    public function test_output()
    {
        $this->jsFile->load();

        $output = JSFile::output('body.append');

        $this->assertEquals(
            '<script src="path/to/file1.js"></script>
<script src="path/to/file2.js"></script>
<script src="path/to/file3.js"></script>
<script src="path/to/file4.js"></script>',
            trim($output),
        );
    }

    public function test_target()
    {
        $this->jsFile->target('gt IE 10')->load();

        $output = JSFile::output('body.append');

        $this->assertEquals(
            '<!--[if gt IE 10]><!--><script src="path/to/file1.js"></script>
<!--<![endif]--><!--[if gt IE 10]><!--><script src="path/to/file2.js"></script>
<!--<![endif]--><!--[if gt IE 10]><!--><script src="path/to/file3.js"></script>
<!--<![endif]--><!--[if gt IE 10]><!--><script src="path/to/file4.js"></script>
<!--<![endif]-->',
            trim($output),
        );
    }

    public function test_append_to()
    {
        $jsfile = new JSFile('path/to/afterfile.js');
        $jsfile->appendTo('head')->load();

        $output = JSFile::output('head.prepend');

        $this->assertEquals('', $output);
        $output = JSFile::output('body.prepend');

        $this->assertEquals('', $output);
        $output = JSFile::output('body.append');

        $this->assertEquals('', $output);

        $output = JSFile::output('head.append');

        $this->assertEquals('<script src="path/to/afterfile.js"></script>', trim($output));
    }

    public function test_prepend_to()
    {
        $jsfile = new JSFile('path/to/file1.js');
        $jsfile->prependTo('body')->load();

        $output = JSFile::output('head.prepend');

        $this->assertEquals('', $output);
        $output = JSFile::output('head.append');

        $this->assertEquals('', $output);
        $output = JSFile::output('body.append');

        $this->assertEquals('', $output);

        $output = JSFile::output('body.prepend');

        $this->assertEquals('<script src="path/to/file1.js"></script>', trim($output));
    }

    public function test_before()
    {
        $this->jsFile->target('gt IE 10')->load();

        $jsfile = new JSFile('path/to/beforefile.js');
        $jsfile->before('path/to/file3.js')->load();

        $output = JSFile::output('body.append');

        $this->assertEquals(
            '<!--[if gt IE 10]><!--><script src="path/to/file1.js"></script>
<!--<![endif]--><!--[if gt IE 10]><!--><script src="path/to/file2.js"></script>
<!--<![endif]--><script src="path/to/beforefile.js"></script>
<!--[if gt IE 10]><!--><script src="path/to/file3.js"></script>
<!--<![endif]--><!--[if gt IE 10]><!--><script src="path/to/file4.js"></script>
<!--<![endif]-->',
            trim($output),
        );
    }

    public function test_before_keeps_order_when_target_loads_later()
    {
        $jsfile = new JSFile('path/to/file1.js');
        $jsfile->load();
        $jsfile = new JSFile('path/to/target.js');
        $jsfile->before('path/to/file3.js')->load();
        $jsfile = new JSFile('path/to/file2.js');
        $jsfile->load();
        $jsfile = new JSFile('path/to/file3.js');
        $jsfile->load();
        $jsfile = new JSFile('path/to/file4.js');
        $jsfile->load();

        $output = JSFile::output('body.append');

        $this->assertEquals(
            '<script src="path/to/file1.js"></script>
<script src="path/to/target.js"></script>
<script src="path/to/file3.js"></script>
<script src="path/to/file2.js"></script>
<script src="path/to/file4.js"></script>',
            trim($output),
        );
    }

    public function test_after()
    {
        $this->jsFile->target('gt IE 10')->load();

        $jsfile = new JSFile('path/to/afterfile.js');
        $jsfile->after('path/to/file3.js')->load();

        $output = JSFile::output('body.append');

        $this->assertEquals(
            '<!--[if gt IE 10]><!--><script src="path/to/file1.js"></script>
<!--<![endif]--><!--[if gt IE 10]><!--><script src="path/to/file2.js"></script>
<!--<![endif]--><!--[if gt IE 10]><!--><script src="path/to/file3.js"></script>
<!--<![endif]--><script src="path/to/afterfile.js"></script>
<!--[if gt IE 10]><!--><script src="path/to/file4.js"></script>
<!--<![endif]-->',
            trim($output),
        );
    }

    public function test_after_keeps_order_when_target_loads_later()
    {
        $jsfile = new JSFile('path/to/file1.js');
        $jsfile->load();
        $jsfile = new JSFile('path/to/target.js');
        $jsfile->after('path/to/file3.js')->load();
        $jsfile = new JSFile('path/to/file2.js');
        $jsfile->load();
        $jsfile = new JSFile('path/to/file3.js');
        $jsfile->load();
        $jsfile = new JSFile('path/to/file4.js');
        $jsfile->load();

        $output = JSFile::output('body.append');

        $this->assertEquals(
            '<script src="path/to/file1.js"></script>
<script src="path/to/file3.js"></script>
<script src="path/to/target.js"></script>
<script src="path/to/file2.js"></script>
<script src="path/to/file4.js"></script>',
            trim($output),
        );
    }

    public function test_min()
    {
        $jsfile = new JSFile('path/to/file1.js');
        $jsfile->min('path/to/file1.min.js')->load();

        $output = $jsfile->output('body.append', true);

        $this->assertEquals('<script src="path/to/file1.min.js"></script>', trim($output));
    }

    public function test_type()
    {
        $jsfile = new JSFile('path/to/file1.js');
        $jsfile->type('javascript/abc')->load();

        $output = $jsfile->output('body.append', true);

        $this->assertEquals('<script src="path/to/file1.js" type="javascript/abc"></script>', trim($output));
    }

    public function test_output_has_no_html_comment()
    {
        (new JSFile('path/to/file1.js'))->load();

        $this->assertStringNotContainsString('<!-- ', JSFile::output());
    }

    protected function tearDown(): void
    {
        $prop = new ReflectionProperty(JSFile::class, 'sorted');

        $prop->setValue(null, []);

        parent::tearDown();
    }

    protected function setUp(): void
    {
        JSFile::init();
        $this->jsFile = new JSFile([
            'path/to/file1.js',
            'path/to/file2.js',
            'path/to/file3.js',
            'path/to/file4.js',
        ]);

        parent::setUp();
    }
}
