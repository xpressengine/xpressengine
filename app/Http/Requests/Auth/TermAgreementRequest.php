<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Xpressengine\User\TermsHandler;

final class TermAgreementRequest extends FormRequest
{
    public function rules(TermsHandler $terms): array
    {
        $rules = [
            'agree' => [
                'sometimes',
                'accepted',
            ],
        ];

        foreach ($terms->fetchEnabled() as $term) {
            $rules[$term->id] = [
                $term->isRequire() ? 'bail' : 'sometimes',
                'accepted',
            ];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            '*.accepted' => xe_trans('xe::pleaseAcceptRequireTerms'),
        ];
    }
}
