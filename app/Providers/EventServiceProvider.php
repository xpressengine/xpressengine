<?php

/**
 * EventServiceProvider.php
 *
 * PHP version 7
 *
 * @category    Providers
 * @package     App\Providers
 * @license     https://opensource.org/licenses/MIT MIT
 * @link        https://laravel.com
 */
namespace App\Providers;

use Illuminate\Auth\Events\Login;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

/**
 * Class EventServiceProvider
 *
 * @category    Providers
 * @package     App\Providers
 * @license     https://opensource.org/licenses/MIT MIT
 * @link        https://laravel.com
 */
class EventServiceProvider extends ServiceProvider
{
    /**
     * 인증 서비스가 다시 생성돼도 로그인 이력은 한 번만 기록한다.
     *
     * @return void
     */
    public function boot()
    {
        $this->app['events']->listen(Login::class, function (Login $event) {
            $connection = $this->app['db']->connection();

            if (! $connection->getSchemaBuilder()->hasTable('user_login_log')) {
                return;
            }

            $request = $this->app['request'];
            $connection->table('user_login_log')->insert([
                'user_id' => $event->user->getAuthIdentifier(),
                'user_agent' => $request->userAgent(),
                'ip' => $request->ip(),
                'created_at' => now(),
            ]);
        });
    }
}
