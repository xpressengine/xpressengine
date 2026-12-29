<?php

declare(strict_types=1);

namespace Tests\Local;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use Xpressengine\Plugins\Board\Models\Board;
use Xpressengine\Plugins\Comment\Models\Comment;
use Xpressengine\User\Models\User;

final class OfficialPluginsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_board_editor_and_comment_round_trip_on_disposable_site(): void
    {
        self::assertSame('testing', app()->environment());
        $user = User::query()->where('login_id', 'admin')->firstOrFail();
        $this->actingAs($user);
        $id = DB::table('instance_route')->where('url', 'board')->where('module', 'module/board@board')->value('instance_id');
        self::assertNotEmpty($id);
        $this->get('/home')->assertOk();
        $this->get('/board')->assertOk();
        $editor = app('xe.editor')->get($id);
        self::assertStringContainsString('ckeditor', strtolower($editor::getId()));
        Storage::fake('private');
        $file = app('xe.storage')->create('attached text', 'editor', 'note.txt', 'private', null, $user);
        $handler = app('xe.board.handler');
        $config = app('xe.board.config')->get($id);
        $args = [
            'instance_id' => $id,
            'slug' => 'release-'.bin2hex(random_bytes(8)),
            'title' => 'Release check',
            'content' => 'Initial text',
            'allow_comment' => '1',
            '_files' => [$file->id],
            '_hashTags' => [],
        ];
        $post = $handler->add($args, $user, $config);
        $post = Board::division($id)->findOrFail($post->id);
        self::assertSame('Initial text', $post->content);
        $args['content'] = 'Edited text';
        $handler->put($post, $args, $config);
        self::assertSame('Edited text', Board::division($id)->findOrFail($post->id)->content);
        self::assertTrue(app('xe.storage')->isAttached($post->id, $file));

        $comments = app('xe.comment');
        $target = ['instance_id' => $comments->getInstanceId($id), 'target_type' => Board::class, 'target_id' => $post->id];
        $comment = $comments->create($target + [
            'target_author_id' => $user->id, 'content' => 'Initial comment',
            'format' => Comment::FORMAT_NONE, 'display' => Comment::DISPLAY_VISIBLE,
        ], $user);
        $comment->content = 'Edited comment';
        $comments->put($comment);
        $this->getJson(route('comment::index', $target, false))->assertOk()->assertSee('Edited comment')->assertDontSee('Initial comment');
    }
}
