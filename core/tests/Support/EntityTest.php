<?php

namespace Xpressengine\Tests\Support;

use ArrayIterator;
use PHPUnit\Framework\TestCase;
use Xpressengine\Support\Entity;

class EntityTest extends TestCase
{
    public function testHydrationRetainsGuardedValuesButFillOnlyUpdatesAllowedAttributes(): void
    {
        $entity = new class([
            'id' => 7,
            'title' => 'Old',
        ]) extends Entity
        {
            protected $fillable = ['title'];

            protected $hidden = ['id'];
        };

        $this->assertSame($entity, $entity->fill(new ArrayIterator([
            'id' => 8,
            'title' => 'New',
            'extra' => 1,
        ])));
        $this->assertSame([
            'id' => 7,
            'title' => 'Old',
        ], $entity->getOriginal());
        $this->assertSame(['title' => 'New'], $entity->getDirty());
        $this->assertSame([
            'id' => 7,
            'title' => 'New',
        ], $entity->all());
        $this->assertSame([
            'title' => 'New',
            'extra' => null,
        ], $entity->all('title', 'extra'));
        $this->assertSame(['title' => 'New'], $entity->jsonSerialize());
    }
}
