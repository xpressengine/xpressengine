<?php

/**
 * AuthenticationTest.php
 *
 * PHP version 7
 *
 * @category    Tests
 * @package     Tests\Feature
 * @license     https://opensource.org/licenses/MIT MIT
 * @link        https://laravel.com
 */
namespace Tests\Feature;

use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    public function testGuestCanOpenLoginForm()
    {
        $this->get('/auth/login')
            ->assertStatus(200)
            ->assertSee('name="_token"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false);
    }

    public function testGuestCannotAccessDashboard()
    {
        $this->get('/settings/dashboard')->assertStatus(401);
    }
}
