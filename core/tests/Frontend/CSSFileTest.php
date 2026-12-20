<?php

/**
 * Class CSSFileTest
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
use Xpressengine\Presenter\Html\Tags\CSSFile;

class CSSFileTest extends \PHPUnit\Framework\TestCase
{
    /**
     * @var CSSFile
     */
    protected $cssFile;

    public function testRenderingPreservesOrderAndSecurityAttributes(): void
    {
        (new CSSFile('first.css'))->prependTo('head')->nonce('a" unsafe="b')->load();
        (new CSSFile('second.css'))->prependTo('head')
            ->integrity('sha256-value')
            ->crossorigin()
            ->loadAfter('first.css');
        $html = CSSFile::output('head.prepend');

        $this->assertLessThan(strpos($html, 'second.css'), strpos($html, 'first.css'));
        $this->assertStringContainsString('nonce="a&quot; unsafe=&quot;b"', $html);
        $this->assertStringContainsString('integrity="sha256-value" crossorigin="anonymous"', $html);
        $this->assertSame('', CSSFile::output());
    }

    public function testLocationsSeparateMinifiedAndAsyncFiles(): void
    {
        (new CSSFile('default.css'))->min('default.min.css')->load();
        (new CSSFile('early.css'))->prependTo('head')->load();
        (new CSSFile('late.css'))->appendTo('body')->load();
        (new CSSFile('async.css'))->min('async.min.css')->loadAsync();

        $this->assertStringContainsString('default.min.css', CSSFile::output('head.append', true));
        $this->assertStringNotContainsString('early.css', CSSFile::output());
        $this->assertStringNotContainsString('late.css', CSSFile::output());
        $this->assertStringContainsString('early.css', CSSFile::output('head.prepend'));
        $this->assertStringContainsString('late.css', CSSFile::output('body.append'));
        $this->assertSame(['async.min.css'], CSSFile::getFileList('async.append', true));
        $this->assertSame(['late.css'], CSSFile::getFileList('body.append'));
        $this->assertSame(
            [
                'head.append',
                'head.prepend',
                'body.append',
                'async.append',
            ],
            CSSFile::getLocationList(),
        );
    }

    public function test_output()
    {
        $this->cssFile->load();

        $output = CSSFile::output();

        $this->assertEquals(
            '<link href="path/to/file1.css" type="text/css" rel="stylesheet" media="all">
<link href="path/to/file2.css" type="text/css" rel="stylesheet" media="all">
<link href="path/to/file3.css" type="text/css" rel="stylesheet" media="all">
<link href="path/to/file4.css" type="text/css" rel="stylesheet" media="all">',
            trim($output),
        );
    }

    public function test_target()
    {
        $this->cssFile->target('gt IE 10')->load();

        $output = CSSFile::output();

        $this->assertEquals(
            '<!--[if gt IE 10]><!--><link href="path/to/file1.css" type="text/css" rel="stylesheet" media="all">
<!--<![endif]--><!--[if gt IE 10]><!--><link href="path/to/file2.css" type="text/css" rel="stylesheet" media="all">
<!--<![endif]--><!--[if gt IE 10]><!--><link href="path/to/file3.css" type="text/css" rel="stylesheet" media="all">
<!--<![endif]--><!--[if gt IE 10]><!--><link href="path/to/file4.css" type="text/css" rel="stylesheet" media="all">
<!--<![endif]-->',
            trim($output),
        );
    }

    public function test_before()
    {
        $this->cssFile->target('gt IE 10')->load();

        $cssfile = new CSSFile('path/to/beforefile.css');
        $cssfile->before('path/to/file3.css')->load();

        $output = CSSFile::output();

        $this->assertEquals(
            '<!--[if gt IE 10]><!--><link href="path/to/file1.css" type="text/css" rel="stylesheet" media="all">
<!--<![endif]--><!--[if gt IE 10]><!--><link href="path/to/file2.css" type="text/css" rel="stylesheet" media="all">
<!--<![endif]--><link href="path/to/beforefile.css" type="text/css" rel="stylesheet" media="all">
<!--[if gt IE 10]><!--><link href="path/to/file3.css" type="text/css" rel="stylesheet" media="all">
<!--<![endif]--><!--[if gt IE 10]><!--><link href="path/to/file4.css" type="text/css" rel="stylesheet" media="all">
<!--<![endif]-->',
            trim($output),
        );
    }

    public function test_before_keeps_order_when_target_loads_later()
    {
        $cssfile = new CSSFile('path/to/file1.css');
        $cssfile->load();
        $cssfile = new CSSFile('path/to/target.css');
        $cssfile->before('path/to/file3.css')->load();
        $cssfile = new CSSFile('path/to/file2.css');
        $cssfile->load();
        $cssfile = new CSSFile('path/to/file3.css');
        $cssfile->load();
        $cssfile = new CSSFile('path/to/file4.css');
        $cssfile->load();

        $output = CSSFile::output();

        $this->assertEquals(
            '<link href="path/to/file1.css" type="text/css" rel="stylesheet" media="all">
<link href="path/to/target.css" type="text/css" rel="stylesheet" media="all">
<link href="path/to/file3.css" type="text/css" rel="stylesheet" media="all">
<link href="path/to/file2.css" type="text/css" rel="stylesheet" media="all">
<link href="path/to/file4.css" type="text/css" rel="stylesheet" media="all">',
            trim($output),
        );
    }

    public function test_after()
    {
        $this->cssFile->target('gt IE 10')->load();

        $cssfile = new CSSFile('path/to/afterfile.css');
        $cssfile->after('path/to/file3.css')->load();

        $output = CSSFile::output();

        $this->assertEquals(
            '<!--[if gt IE 10]><!--><link href="path/to/file1.css" type="text/css" rel="stylesheet" media="all">
<!--<![endif]--><!--[if gt IE 10]><!--><link href="path/to/file2.css" type="text/css" rel="stylesheet" media="all">
<!--<![endif]--><!--[if gt IE 10]><!--><link href="path/to/file3.css" type="text/css" rel="stylesheet" media="all">
<!--<![endif]--><link href="path/to/afterfile.css" type="text/css" rel="stylesheet" media="all">
<!--[if gt IE 10]><!--><link href="path/to/file4.css" type="text/css" rel="stylesheet" media="all">
<!--<![endif]-->',
            trim($output),
        );
    }

    public function test_after_keeps_order_when_target_loads_later()
    {
        $cssfile = new CSSFile('path/to/file1.css');
        $cssfile->load();
        $cssfile = new CSSFile('path/to/target.css');
        $cssfile->after('path/to/file3.css')->load();
        $cssfile = new CSSFile('path/to/file2.css');
        $cssfile->load();
        $cssfile = new CSSFile('path/to/file3.css');
        $cssfile->load();
        $cssfile = new CSSFile('path/to/file4.css');
        $cssfile->load();

        $output = CSSFile::output();

        $this->assertEquals(
            '<link href="path/to/file1.css" type="text/css" rel="stylesheet" media="all">
<link href="path/to/file3.css" type="text/css" rel="stylesheet" media="all">
<link href="path/to/target.css" type="text/css" rel="stylesheet" media="all">
<link href="path/to/file2.css" type="text/css" rel="stylesheet" media="all">
<link href="path/to/file4.css" type="text/css" rel="stylesheet" media="all">',
            trim($output),
        );
    }

    public function test_min()
    {
        $cssfile = new CSSFile('path/to/file1.css');
        $cssfile->min('path/to/file1.min.css')->load();

        $output = $cssfile->output('head.append', true);

        $this->assertEquals(
            '<link href="path/to/file1.min.css" type="text/css" rel="stylesheet" media="all">',
            trim($output)
        );
    }

    public function test_type()
    {
        $cssfile = new CSSFile('path/to/file1.css');
        $cssfile->type('text/abc')->load();

        $output = $cssfile->output();

        $this->assertEquals(
            '<link href="path/to/file1.css" type="text/abc" rel="stylesheet" media="all">',
            trim($output)
        );
    }

    public function test_output_has_no_html_comment()
    {
        (new CSSFile('path/to/file1.css'))->load();

        $this->assertStringNotContainsString('<!-- ', CSSFile::output());
    }

    protected function tearDown(): void
    {
        $prop = new ReflectionProperty(CSSFile::class, 'sorted');

        $prop->setValue(null, []);

        parent::tearDown();
    }

    protected function setUp(): void
    {
        CSSFile::init();
        $this->cssFile = new CSSFile([
            'path/to/file1.css',
            'path/to/file2.css',
            'path/to/file3.css',
            'path/to/file4.css',
        ]);

        parent::setUp();
    }
}
