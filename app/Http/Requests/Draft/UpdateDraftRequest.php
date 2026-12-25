<?php

/**
 * Class UpdateDraftRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Draft
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\Draft;

use App\Facades\XeDraft;
use Illuminate\Support\Facades\Auth;

/**
 * Class UpdateDraftRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Draft
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UpdateDraftRequest extends DraftContentRequest
{
    protected const bool UPDATING = true;

    public readonly bool $ownsDraft;

    protected function prepareForValidation(): void
    {
        $draft = Auth::guest() ? null : XeDraft::getById($this->route('draftId'));
        $this->ownsDraft = $draft && $draft->value('user_id') == Auth::id();
    }

    public function rules(): array
    {
        // Guests, missing drafts and non-owners all receive the same null draft ID.
        return $this->ownsDraft ? parent::rules() : [];
    }
}
