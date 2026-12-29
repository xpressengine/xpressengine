<?php

declare(strict_types=1);

namespace App\Storage;

use Illuminate\Support\Facades\Gate;
use Xpressengine\Editor\EditorHandler;
use Xpressengine\Permission\Instance;
use Xpressengine\Plugins\Board\BoardPermissionHandler;
use Xpressengine\Plugins\Board\ConfigHandler;
use Xpressengine\Plugins\Board\Exceptions\GuestWrittenSecretDocumentException;
use Xpressengine\Plugins\Board\Exceptions\NotFoundDocumentException;
use Xpressengine\Plugins\Board\Exceptions\SecretDocumentHttpException;
use Xpressengine\Plugins\Board\Services\BoardService;
use Xpressengine\Storage\Models\File;
use Xpressengine\Storage\Policies\AttachmentAccess;
use Xpressengine\Support\Exceptions\AccessDeniedHttpException;
use Xpressengine\User\Models\Guest;
use Xpressengine\User\UserInterface;

final readonly class BoardAttachmentAccess implements AttachmentAccess
{
    public const string DOCUMENT_TYPE = 'module/board@board';

    public function __construct(private ConfigHandler $config)
    {
    }

    public function requiresPrivateStorage(string $instanceId): bool
    {
        return $this->config->get($instanceId)?->get('boardId') === $instanceId;
    }

    public function allows(File $original, ?UserInterface $user, ?string $instanceId): ?bool
    {
        $posts = $original->getConnection()->table($original->getFileableTable().' as links')
            ->join('documents as posts', 'posts.id', '=', 'links.fileable_id')
            ->where('links.file_id', $original->getKey())
            ->where('posts.type', self::DOCUMENT_TYPE)
            ->get(['posts.id', 'posts.instance_id', 'posts.site_key', 'posts.user_id', 'posts.deleted_at']);

        if ($posts->isEmpty()) {
            return null;
        }

        $user ??= new Guest;
        $gate = Gate::forUser($user);
        $service = app(BoardService::class);
        $permissions = app(BoardPermissionHandler::class);
        $editor = app(EditorHandler::class);

        // 공유된 파일은 모든 연결 글의 제한을 지켜야 한다. 요청한 인스턴스도 실제 연결되어야 한다.
        $matched = $instanceId === null;

        foreach ($posts as $post) {
            if ($post->site_key !== $original->site_key || $post->deleted_at !== null) {
                return false;
            }

            // 임의의 파일 ID를 글에 연결하는 것만으로 타인의 파일을 공유할 수 없다.
            if (! $original->user_id || $post->user_id !== $original->user_id) {
                return false;
            }

            $boardId = $post->instance_id;
            $config = $this->config->get($boardId);

            if ($config?->get('boardId') !== $boardId) {
                return false;
            }

            $matched = $matched || $instanceId === $boardId;

            if ($gate->denies('download', new Instance($editor->getPermKey($boardId)))) {
                return false;
            }

            $board = new Instance($permissions->name($boardId));
            $manager = $gate->allows(BoardPermissionHandler::ACTION_MANAGE, $board);

            if (! $manager && $gate->denies(BoardPermissionHandler::ACTION_READ, $board)) {
                return false;
            }

            try {
                $service->getItem($post->id, $user, $config, $manager);
            } catch (SecretDocumentHttpException|GuestWrittenSecretDocumentException|NotFoundDocumentException|AccessDeniedHttpException) {
                return false;
            }
        }

        return $matched;
    }
}
