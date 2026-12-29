<?php

/**
 * Class ConfigEntityTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Config
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Tests\Config;

use PHPUnit\Framework\TestCase;
use Xpressengine\Config\ConfigEntity;

/**
 * Class ConfigEntityTest
 *
 * @category    Tests
 * @package     Xpressengine\Tests\Config
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ConfigEntityTest extends TestCase
{
    public function test_selects_and_iterates_inherited_values(): void
    {
        $parent = new ConfigEntity([
            'name' => 'site',
            'vars' => '{"title":"Site","enabled":true,"layout":{"width":100}}',
        ]);

        $child = new ConfigEntity([
            'name' => 'site.board',
            'vars' => '{"enabled":false,"layout":{"height":50},"count":0}',
        ]);

        $child->setParent($parent);

        $expected = [
            'title' => 'Site',
            'enabled' => false,
            'layout' => [
                'height' => 50,
            ],
            'count' => 0,
        ];

        $this->assertSame($expected, $child->all());
        $this->assertSame($expected, iterator_to_array($child));

        $this->assertSame(
            [
                'count' => 0,
                'title' => 'Site',
                'missing' => null,
            ],
            $child->all([
                'count',
                'title',
                'missing',
            ]),
        );

        $this->assertSame(
            [
                'enabled' => false,
                'layout' => [
                    'height' => 50,
                ],
            ],
            $child->all('enabled', 'layout.height'),
        );

        $this->assertSame('Site', $child['title']);
        $this->assertFalse($child['enabled']);

        unset($child['enabled']);

        $this->assertTrue($child['enabled']);

        $child['enabled'] = 'false';

        $this->assertFalse($child['enabled']);
        $this->assertTrue($parent['enabled']);
        $this->assertArrayNotHasKey(
            'title',
            json_decode($child->getAttributes()['vars'], true),
        );
    }

    public function test_chained_set_can_remove_an_override_and_reveal_the_parent_value(): void
    {
        $parent = new ConfigEntity(['name' => 'site']);
        $parent->set('limit', 10);
        $child = new ConfigEntity(['name' => 'site.page']);
        $child->setParent($parent);

        $this->assertSame(0, $child->set('limit', 0)->get('limit'));
        $this->assertSame(10, $child->set('limit', null)->get('limit'));
    }

    public function test_fill_updates_variables_and_preserves_name(): void
    {
        $config = new ConfigEntity([
            'name' => 'site',
            'vars' => '{"enabled":true}',
        ]);

        $updates = (function () {
            yield 'name' => 'other';
            yield 'vars' => '{"limit":0}';
        })();

        $this->assertSame($config, $config->fill($updates));
        $this->assertSame('site', $config->name);
        $this->assertSame(['limit' => 0], $config->all());

        $config['enabled'] = 'false';
        $config->fill(['site_key' => 'default']);

        $this->assertSame(
            [
                'limit' => 0,
                'enabled' => false,
            ],
            $config->all(),
        );

        $this->assertSame('{"enabled":true}', $config->getOriginal('vars'));
    }
}
