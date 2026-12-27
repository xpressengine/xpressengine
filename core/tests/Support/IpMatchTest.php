<?php

declare(strict_types=1);

namespace Xpressengine\Tests\Support;

use PHPUnit\Framework\TestCase;
use Xpressengine\Support\IpMatch;

final class IpMatchTest extends TestCase
{
    use IpMatch;

    public function test_invalid_addresses_and_masks_cannot_grant_access(): void
    {
        $this->assertFalse($this->match('invalid', '0.0.0.0/0'));
        $this->assertFalse($this->match('192.0.2.1', [
            'invalid/0', '192.0.2.1/', '192.0.2.1/-1', '192.0.2.1/33',
            '192.0.2.1/bad', '192.0.2.1/0/32', '192.0.2.2',
        ]));
    }

    public function test_adjacent_registered_networks_select_the_correct_policy(): void
    {
        $networks = ['192.0.2.0/25', '192.0.2.128/25'];
        $this->assertTrue($this->match('192.0.2.127', $networks, $match));
        $this->assertSame($networks[0], $match);
        $this->assertTrue($this->match('192.0.2.128', $networks, $match));
        $this->assertSame($networks[1], $match);
    }

    public function test_first_matching_network_is_reported_with_its_prefix(): void
    {
        $this->assertTrue($this->match('192.0.2.128', ['192.0.2.0/25', '192.0.2.128', '0.0.0.0/0'], $match));
        $this->assertSame('192.0.2.128/32', $match);
        $this->assertTrue($this->match('192.0.2.127', '192.0.2.0/25'));
        $this->assertTrue($this->match('255.255.255.255', '0.0.0.0/0'));
    }
}
