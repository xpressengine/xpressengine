<?php

/**
 * Class ImplementationAcceptanceTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Tests\Feature;

use App\Providers\DatabaseServiceProvider;
use Illuminate\Auth\Events\Login;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Tests\TestCase;
use Xpressengine\Http\Request;
use Xpressengine\User\Models\User;

/**
 * Class ImplementationAcceptanceTest
 *
 * @category    Feature
 * @package     Tests\Feature
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class ImplementationAcceptanceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_auth_rebuild_avoids_duplicate_login_history(): void
    {
        $user = User::query()->firstOrFail();

        $this->app->instance('request', Request::create(
            '/auth/login',
            'POST',
            [],
            [],
            [],
            [
                'REMOTE_ADDR' => '192.0.2.12',
                'HTTP_USER_AGENT' => 'Implementation acceptance',
            ],
        ));

        $before = $this->app['db']
            ->table('user_login_log')
            ->where(
                'user_id',
                $user->getAuthIdentifier(),
            )
            ->count();

        $this->app->make('auth');
        $this->app->forgetInstance('auth');

        Auth::clearResolvedInstance('auth');

        $this->app->make('auth');
        $this->app['events']->dispatch(new Login('web', $user, false));

        $entries = $this->app['db']->table('user_login_log')
            ->where(
                'user_id',
                $user->getAuthIdentifier(),
            );

        $this->assertSame($before + 1, $entries->count());

        $entry = (clone $entries)->orderByDesc('created_at')->first();

        $this->assertSame('192.0.2.12', $entry->ip);
        $this->assertSame('Implementation acceptance', $entry->user_agent);
    }

    public function test_query_log_keeps_literal_replacement_chars(): void
    {
        $events = $this->app['events'];
        $listeners = $events->getRawListeners()[QueryExecuted::class] ?? [];
        $storagePath = $this->app->storagePath();
        $enabled = $this->app['config']->get('database.log_queries');
        $directory = sys_get_temp_dir().'/xe-query-acceptance-'.Str::uuid();

        try {
            $this->app->useStoragePath($directory);
            $this->app['config']->set('database.log_queries', true);
            (new DatabaseServiceProvider($this->app))->boot();

            $value = 'literal $12\\marker';
            $result = $this->app['db']->select('select ? as acceptance_value', [$value]);

            $this->assertSame($value, $result[0]->acceptance_value);

            $logs = glob($directory.'/logs/query-*.log');

            $this->assertNotEmpty($logs);
            $this->assertStringContainsString(
                "select '".$value."' as acceptance_value",
                file_get_contents($logs[0]),
            );
        } finally {
            $events->forget(QueryExecuted::class);

            foreach ($listeners as $listener) {
                $events->listen(QueryExecuted::class, $listener);
            }

            $this->app->useStoragePath($storagePath);
            $this->app['config']->set('database.log_queries', $enabled);
            $this->app['files']->deleteDirectory($directory);
        }
    }
}
