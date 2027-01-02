<?php

declare(strict_types=1);

namespace Tests\Local;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;
use Xpressengine\Http\Request;
use Xpressengine\Plugins\Board\Models\Board;
use Xpressengine\Plugins\Board\Services\BoardService;
use Xpressengine\User\Models\User;

final class BoardKeywordSearchTest extends TestCase
{
    use DatabaseTransactions;

    #[TestWith(['A&B', 'A&amp;B', 'A and B'])]
    #[TestWith(['A&amp;B', 'A&amp;B', 'A and B'])]
    #[TestWith(['5 < 7', '5 &lt; 7 &amp; 8 &gt; 6', '5 > 7'])]
    #[TestWith(['업무_A', '업무_A', '업무BA'])]
    #[TestWith(['아이폰 100%', '아이폰 100% 할인', '아이폰 1000 할인'])]
    #[TestWith(['A&B', 'A&amp;B', 'A and B', true])]
    #[TestWith(['A&amp;B', 'A&B', 'A and B', true])]
    #[TestWith(['5 < 7', '5 &lt; 7 &amp; 8 &gt; 6', '5 > 7', true])]
    #[TestWith(['only!_body%', 'only!_body%', 'only!Xbody0', true])]
    public function test_literal_terms_keep_readable_rows_and_totals(string $term, string $match, string $other, bool $body = false): void
    {
        self::assertSame('testing', app()->environment());
        $id = DB::table('instance_route')->where('url', 'board')->where('module', 'module/board@board')->value('instance_id');
        $config = app('xe.board.config')->get($id);
        $admin = User::query()->where('login_id', 'admin')->firstOrFail();
        $prefix = bin2hex(random_bytes(5));
        $author = (new User)->forceFill([
            'id' => (string) Str::uuid(), 'display_name' => 'Author',
            'login_id' => 'author'.$prefix, 'status' => User::STATUS_ACTIVATED,
        ]);
        $author->save();
        $add = static fn (string $text, User $writer, int|string $display) => app('xe.board.handler')->add([
            'instance_id' => $id, 'slug' => bin2hex(random_bytes(8)),
            'title' => $body ? 'Other' : $prefix.$text,
            'content' => $body ? $prefix.$text : 'Body',
            'display' => $display, 'allow_comment' => '1', '_files' => [], '_hashTags' => [],
        ], $writer, $config);
        $public = $add($match, $admin, Board::DISPLAY_VISIBLE);
        $add($other, $admin, Board::DISPLAY_VISIBLE);
        $own = $add($match, $author, Board::DISPLAY_SECRET);
        $private = $add($match, $admin, Board::DISPLAY_SECRET);
        $service = app(BoardService::class);

        foreach ([
            [null, [$public->id]],
            [$author, [$public->id, $own->id]],
            [$admin, [$public->id, $own->id, $private->id]],
        ] as [$user, $expected]) {
            if ($user !== null) {
                $this->actingAs($user);
            }

            foreach (['title_pure_content', 'title_content'] as $field) {
                $request = Request::create('/board', 'GET', [$field => $prefix.$term]);
                $results = $service->getItems($request, $config);
                self::assertSame(count($expected), $results->total(), $field.': '.$term);
                self::assertEqualsCanonicalizing($expected, $results->pluck('id')->all());
                self::assertSame($prefix.$term, $request->get($field));
            }
        }
    }
}
