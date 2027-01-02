<?php

/**
 * Class AgreementPart
 *
 * @category    User
 * @package     Xpressengine\User\Parts
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\User\Parts;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;
use Xpressengine\Config\ConfigManager;
use Xpressengine\Http\Request;
use Xpressengine\User\Models\Term;
use Xpressengine\User\TermsHandler;
use Xpressengine\User\UserRegisterHandler;

/**
 * Class AgreementPart
 *
 * @category    User
 * @package     Xpressengine\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class AgreementPart extends RegisterFormPart
{
    public const string ID = 'agreements';

    public const string NAME = 'xe::acceptTerms';

    public const string DESCRIPTION = 'xe::descAcceptTerms';

    /** @var Collection<int, Term>|null */
    private ?Collection $enabled = null;

    private string $mode;

    /**
     * Indicates if the form part is implicit
     *
     * @var bool
     */
    protected static $implicit = true;

    /**
     * The view for the form part
     *
     * @var string
     */
    protected static $view = 'register.forms.agreements';

    /**
     * AgreementPart constructor.
     */
    public function __construct(Request $request)
    {
        $this->mode = app(ConfigManager::class)->getVal(
            'user.register.term_agree_type',
            UserRegisterHandler::TERM_AGREE_WITH,
        );

        parent::__construct($request);
    }

    /**
     * @return HtmlString|string
     */
    public function render()
    {
        if ($this->mode !== UserRegisterHandler::TERM_AGREE_WITH) {
            return '';
        }

        return parent::render();
    }

    /**
     * 기존 스킨과 호환되도록 validation 정의
     *
     * @return void
     *
     * @throws ValidationException
     */
    public function validate()
    {
        if ($this->mode === UserRegisterHandler::TERM_AGREE_NOT || $this->getEnabled()->isEmpty()) {
            return;
        }

        $pre = $this->mode === UserRegisterHandler::TERM_AGREE_PRE;

        if (! $pre && $this->request->has('agree')) {
            $this->traitValidate($this->request, ['agree' => 'accepted'], [
                'agree.accepted' => xe_trans('xe::pleaseAcceptRequireTerms'),
            ]);

            return;
        }

        $accepted = $pre
            ? $this->request->session()->get('user_agree_terms')
            : $this->request->input('user_agree_terms', []);

        foreach ($this->getEnabled() as $term) {
            if (! is_array($accepted) || ($term->isRequire() && ! in_array($term->id, $accepted, true))) {
                throw ValidationException::withMessages([
                    'user_agree_terms' => xe_trans('xe::pleaseAcceptRequireTerms'),
                ]);
            }
        }
    }

    /**
     * Get data for form part view
     *
     * @return array
     */
    protected function data()
    {
        return ['terms' => $this->getEnabled()];
    }

    /**
     * Get the terms of enabled
     *
     * @return Collection<int, Term>
     */
    protected function getEnabled()
    {
        return $this->enabled ??= $this->service(TermsHandler::class)->fetchEnabled();
    }
}
