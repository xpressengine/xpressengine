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

use Illuminate\Support\Facades\Validator;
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

    private $enabled;

    /** @var bool $isUsePart 회원가입 설정에 따른 사용 여부 확인 */
    private $isUsePart;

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
        $this->isUsePart = app(ConfigManager::class)->getVal(
            'user.register.term_agree_type',
            UserRegisterHandler::TERM_AGREE_WITH,
        ) === UserRegisterHandler::TERM_AGREE_WITH;

        $this->getEnabled();

        parent::__construct($request);
    }

    /**
     * @return HtmlString|string
     */
    public function render()
    {
        if ($this->isUsePart === false) {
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
        $rules = ['agree' => 'accepted'];
        $requireTerms = $this->service(TermsHandler::class)->fetchRequireEnabled();

        if (
            $this->isUsePart === false
            || $this->enabled->isEmpty()
            || $requireTerms->isEmpty()
        ) {
            $rules = [];
        } elseif ($this->request->has('agree') === true) {
            $rules['agree'] = 'accepted';
        } else {
            $request = $this->request;

            if ($requireTerms->isNotEmpty() && $request->has('user_agree_terms') === true) {
                $requireTermValidator = Validator::make(
                    $request->all(),
                    [],
                    ['user_agree_terms.accepted' => xe_trans('xe::pleaseAcceptRequireTerms')],
                );

                $requireTermValidator->sometimes(
                    'user_agree_terms',
                    'accepted',
                    function ($input) use ($requireTerms) {
                        $userAgreeTerms = $input['user_agree_terms'];

                        foreach ($requireTerms as $requireTerm) {
                            if (in_array($requireTerm->id, $userAgreeTerms) === false) {
                                return true;
                            }
                        }

                        return false;
                    },
                )->validate();

                $rules = [];
            }
        }

        $this->traitValidate(
            $this->request,
            $rules,
            ['*.accepted' => xe_trans('xe::pleaseAcceptRequireTerms')],
        );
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
     * @return Term[]
     */
    protected function getEnabled()
    {
        if (! $this->enabled) {
            $this->enabled = $this->service(TermsHandler::class)->fetchEnabled();
        }

        return $this->enabled;
    }
}
