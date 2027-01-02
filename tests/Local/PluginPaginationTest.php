<?php

declare(strict_types=1);

namespace Tests\Local;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;
use XePresenter;
use Xpressengine\Config\ConfigEntity;
use Xpressengine\Http\Request;
use Xpressengine\Plugins\Board\Models\Board;
use Xpressengine\Plugins\Board\Services\BoardService;
use Xpressengine\Plugins\Comment\Models\Comment;
use Xpressengine\User\Models\User;

final class PluginPaginationTest extends TestCase
{
    use DatabaseTransactions;

    private string $id;

    private User $author;

    private ConfigEntity $config;

    #[TestWith([0, 10])]
    #[TestWith(['invalid', 10])]
    #[TestWith([1, 1])]
    public function test_board_detail_uses_a_valid_page_size_without_changing_config(int|string $size, int $expected): void
    {
        $post = $this->postArticle(bin2hex(random_bytes(8)));
        $service = app(BoardService::class);
        $this->config->set('perPage', $size);
        $this->config->set('category', true);

        foreach ([null, $this->author] as $user) {
            if ($user !== null) {
                $this->actingAs($user);
            }
            $request = Request::create('/board', 'GET', ['title_pure_content' => $post->title]);
            $page = $service->getItems($request, $this->config, $post->id);
            self::assertSame($expected, $page->perPage());
            self::assertSame([$post->id], $page->pluck('id')->all());
            self::assertSame($size, $this->config->get('perPage'));
        }
    }

    public function test_out_of_range_html_pages_keep_the_search_on_the_last_valid_page(): void
    {
        $marker = bin2hex(random_bytes(8));
        self::assertSame(10, (int) $this->config->get('perPage'));

        for ($i = 0; $i < 25; ++$i) {
            $this->postArticle($marker.' '.$i);
        }
        $this->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Mobile');
        $url = '/board?_m=1&title_pure_content='.$marker;
        $this->get($url.'&page=99')->assertRedirect($url.'&page=3');
        $this->get($url.'&page=3')->assertOk()->assertSeeText($marker)->assertSee($url.'&page=2');
        $this->get($url.'&page=2')->assertOk()->assertSeeText($marker);
        $this->get($url.'missing&page=999')->assertOk()->assertDontSee('page=998');
        $empty = XePresenter::getData()['paginate'];
        self::assertSame(0, $empty->total());
        self::assertSame(1, $empty->currentPage());
        $this->get($url.'missing&page=1')->assertOk();
        $this->get($url.'&page=0')->assertOk();
        $this->getJson($url.'&page=99')->assertOk()->assertJsonPath('paginate.total', 25)
            ->assertJsonPath('paginate.current_page', 99);
        $this->getJson($url.'missing&page=999')->assertOk()->assertJsonPath('paginate.total', 0)
            ->assertJsonPath('paginate.current_page', 999);
    }

    #[TestWith([0, null, 20])]
    #[TestWith([1, null, 1])]
    #[TestWith([20, null, 20])]
    #[TestWith([1, '0', 1])]
    #[TestWith([1, 'invalid', 1])]
    #[TestWith([0, '1', 1])]
    public function test_comment_pages_use_valid_request_or_config_without_losing_items(int $size, ?string $requested, int $expected): void
    {
        $this->actingAs($this->author);
        $post = $this->postArticle('Comment pagination');
        $comments = app('xe.comment');
        $instance = $comments->getInstanceId($this->id);
        $target = ['instance_id' => $instance, 'target_type' => Board::class, 'target_id' => $post->id];

        foreach (['first', 'second'] as $text) {
            $comments->create($target + [
                'target_author_id' => $this->author->id, 'content' => $text,
                'format' => Comment::FORMAT_NONE, 'display' => Comment::DISPLAY_VISIBLE,
            ], $this->author);
        }
        $config = $comments->getConfig($instance);
        $config->set('perPage', $size);

        if ($size === 0 && $requested === null) {
            $this->getJson(route('comment::index', $target + ['perPage' => 0], false))
                ->assertOk()->assertJsonPath('totalCount', 2)->assertSee('first')->assertSee('second');
        }

        $getPage = static function (array $params) use ($comments, $instance, $post, $config, $requested) {
            if ($requested !== null) {
                $params['perPage'] = $requested;
            }
            $query = $comments->createModel($instance)->newQuery()->whereHas('target', fn ($q) => $q->where('target_id', $post->id));
            $request = Request::create('/comments', 'GET', $params);
            $page = $comments->getItems($request, $config, $query);
            self::assertSame($requested, $request->get('perPage'));

            return $page;
        };
        $page = $getPage([]);
        self::assertSame($expected, (int) $page->perPage());
        self::assertSame($size, $config->get('perPage'));
        self::assertSame($expected === 1, $page->hasMorePages());
        $items = $page->pluck('content')->all();

        if ($page->hasMorePages()) {
            $last = $page->last();
            $next = $getPage(['offsetHead' => $last->head, 'offsetReply' => $last->reply]);
            self::assertFalse($next->hasMorePages());
            $items = array_merge($items, $next->pluck('content')->all());
        }
        self::assertEqualsCanonicalizing(['first', 'second'], $items);
    }

    protected function setUp(): void
    {
        parent::setUp();
        self::assertSame('testing', app()->environment());
        $this->id = DB::table('instance_route')->where('url', 'board')->where('module', 'module/board@board')->value('instance_id');
        $this->author = User::query()->where('login_id', 'admin')->firstOrFail();
        $this->config = app('xe.board.config')->get($this->id);
    }

    private function postArticle(string $title): Board
    {
        return app('xe.board.handler')->add([
            'instance_id' => $this->id, 'slug' => bin2hex(random_bytes(8)), 'title' => $title,
            'content' => 'Body', 'display' => Board::DISPLAY_VISIBLE, 'allow_comment' => '1',
            '_files' => [], '_hashTags' => [],
        ], $this->author, $this->config);
    }
}
