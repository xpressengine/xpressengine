<?php

/**
 * Class SpotlightIntegrationTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use Tests\Support\ApplicationUserTestCase;
use Xpressengine\Spotlight\SpotlightContainer;
use Xpressengine\User\Rating;

/**
 * Class SpotlightIntegrationTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SpotlightIntegrationTest extends ApplicationUserTestCase
{
    public function test_filtered_lists_and_details_match_entities(): void
    {
        $this->actingAs($this->user(Rating::SUPER));

        $entity = [
            'id' => 'fixture.settings',
            'title' => 'Fixture Settings',
            'description' => null,
            'link' => '/settings/fixture',
        ];

        $this->app
            ->afterResolving(SpotlightContainer::class, static function (SpotlightContainer $container) use ($entity) {
                $container->add($entity, 'array');
            });

        $this->getJson(route(
            'spotlights.api.index',
            [
                'keyword' => 'fixture',
                'link' => $entity['link'],
            ],
        ))
            ->assertOk()
            ->assertExactJson([$entity]);

        $this->getJson(route('spotlights.api.show', ['id' => $entity['id']]))
            ->assertOk()
            ->assertExactJson($entity);
    }
}
