<?php

declare(strict_types=1);

namespace Tests\Local;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;
use Xpressengine\Http\Request;
use Xpressengine\Plugins\Board\Models\Board;
use Xpressengine\Plugins\Board\Services\BoardService;
use Xpressengine\User\Models\User;

final class BoardSearchPrivacyTest extends TestCase
{
    use DatabaseTransactions;

    public function test_board_search_counts_only_readable_matches_before_pagination(): void
    {
        self::assertSame('testing', app()->environment());
        $id = DB::table('instance_route')->where('url', 'board')->where('module', 'module/board@board')->value('instance_id');
        self::assertNotEmpty($id);
        $config = app('xe.board.config')->get($id);
        $author = User::query()->where('login_id', 'admin')->firstOrFail();
        $marker = bin2hex(random_bytes(8));
        $create = static fn (User $writer, $display, string $title, string $body) => app('xe.board.handler')->add([
            'instance_id' => $id, 'slug' => bin2hex(random_bytes(8)),
            'title' => $title, 'content' => $body, 'display' => $display,
            'allow_comment' => '1', '_files' => [], '_hashTags' => [],
        ], $writer, $config);
        $public = $create($author, Board::DISPLAY_VISIBLE, "Public {$marker}", 'Open');
        $secret = $create($author, Board::DISPLAY_SECRET, "Title{$marker}", "Body{$marker}");
        $service = app(BoardService::class);
        $search = static fn (string $field, string $term) => $service->getItems(
            Request::create('/board', 'GET', [$field => $term]),
            $config,
        );

        self::assertTrue(Auth::guest());

        foreach (['title_pure_content', 'title_content'] as $field) {
            $results = $search($field, $marker);
            self::assertSame(1, $results->total());
            self::assertSame([$public->id], $results->pluck('id')->all());
            self::assertSame(0, $search($field, "Title{$marker}")->total());
            self::assertSame(0, $search($field, "Body{$marker}")->total());
        }

        $member = (new User)->forceFill([
            'id' => (string) Str::uuid(), 'display_name' => 'Reader',
            'login_id' => "reader{$marker}", 'status' => User::STATUS_ACTIVATED,
        ]);
        $member->save();
        $this->actingAs($member);
        self::assertSame(0, $search('title_pure_content', "Body{$marker}")->total());
        $own = $create($member, Board::DISPLAY_SECRET, "Own{$marker}", 'Private');
        self::assertSame(Auth::id(), $own->user_id);
        self::assertSame([$own->id], $search('title_pure_content', "Own{$marker}")->pluck('id')->all());
        self::assertSame(0, $search('title_pure_content', "Absent{$marker}")->total());

        $this->actingAs($author);
        self::assertSame([$own->id], $search('title_pure_content', "Own{$marker}")->pluck('id')->all());

        foreach (['title_pure_content', 'title_content'] as $field) {
            self::assertSame([$secret->id], $search($field, "Body{$marker}")->pluck('id')->all());
        }
    }
}
