<?php

declare(strict_types=1);

namespace App\Listeners;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Database\Eloquent\Builder;
use Xpressengine\Http\Request;
use Xpressengine\Permission\Instance;
use Xpressengine\Plugins\Board\Components\Modules\BoardModule;
use Xpressengine\Plugins\Board\Models\Board;

final class RestrictBoardSearch
{
    public function __construct(private readonly ConfigManager $config)
    {
    }

    /**
     * @param Builder<Board> $query
     */
    public function handle(Builder $query, Request $request): void
    {
        // Match Board's keyword checks without treating whitespace or "0" as empty.
        if (in_array($request->get('title_pure_content'), [null, ''], true)
            && in_array($request->get('title_content'), [null, ''], true)) {
            return;
        }

        $board = $query->getModel();
        $id = $board->getProxyOptions()['id'] ?? null;

        if (! is_string($id) || $id === '') {
            $query->whereRaw('1 = 0');

            return;
        }

        $instance = new Instance(BoardModule::getId().'.'.$id);

        if (Gate::allows('manage', $instance)) {
            return;
        }

        // The list scope includes secret placeholders. Restrict the matches themselves
        // so neither the page nor its total discloses an unreadable document.
        $settings = $this->config->get($instance->getName());
        $readable = $settings !== null && Gate::allows('read', $instance)
            && $settings->get('useConsultation') !== true;
        $owner = Auth::id();
        $query->where(function ($matches) use ($board, $readable, $owner) {
            if ($readable) {
                $matches->where($board->qualifyColumn('display'), Board::DISPLAY_VISIBLE)
                    ->where($board->qualifyColumn('approved'), Board::APPROVED_APPROVED);
            }

            if ($owner !== null && $owner !== '') {
                $matches->orWhere($board->qualifyColumn('user_id'), $owner);
            } elseif (! $readable) {
                $matches->whereRaw('1 = 0');
            }
        });
    }
}
