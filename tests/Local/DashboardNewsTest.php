<?php

declare(strict_types=1);

namespace Tests\Local;

use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Log;
use Tests\Support\ApplicationUserTestCase;
use Xpressengine\Migrations\WidgetboxMigration;
use Xpressengine\Register\Container;
use Xpressengine\User\Rating;
use Xpressengine\Widget\Exceptions\NotFoundWidgetException;
use Xpressengine\Widget\Presenters\XEUIPresenter;
use Xpressengine\Widget\WidgetBoxHandler;

final class DashboardNewsTest extends ApplicationUserTestCase
{
    public function test_inactive_news_widget_is_skipped_without_losing_the_saved_assignment(): void
    {
        self::assertSame('testing', app()->environment());
        $admin = $this->user(Rating::SUPER);
        $this->actingAs($admin);
        $widgets = app(WidgetBoxHandler::class);
        $registry = app(Container::class);
        $news = 'widget/news_client@news';
        $component = $registry->get($news);
        self::assertNotNull($component);
        $id = 'dashboard-'.$admin->id;
        $box = $widgets->create([
            'id' => $id,
            'content' => WidgetboxMigration::getDefaultDashboard(),
            'options' => ['presenter' => XEUIPresenter::class],
        ]);
        $saved = $box->getContent();
        $reports = [];
        Log::listen(static function (MessageLogged $event) use (&$reports): void {
            if (($event->context['exception'] ?? null) instanceof NotFoundWidgetException) {
                $reports[] = $event->message;
            }
        });

        unset($registry[$news]);

        try {
            $dashboard = $this->get('/settings/dashboard')->assertOk();
            self::assertSame([], $reports);
            $dashboard->assertSee('widgetbox-'.$id)->assertDontSee('Widget not found.');
        } finally {
            $registry->set($news, $component);
        }

        $restored = $widgets->find($id);
        self::assertSame($saved, $restored->getContent());
        // Stop at the presenter boundary: rendering the active News Client would contact its remote feed.
        $markup = (new XEUIPresenter($restored->getContent(), $restored->getOptions()))->render();
        self::assertStringContainsString('id="'.$news.'"', $markup);
    }
}
