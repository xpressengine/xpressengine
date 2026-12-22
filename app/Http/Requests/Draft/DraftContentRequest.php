<?php

declare(strict_types=1);

namespace App\Http\Requests\Draft;

use Illuminate\Foundation\Http\FormRequest;
use Xpressengine\Http\Request;

final class DraftContentRequest extends FormRequest
{
    private bool $updating = false;

    public static function fromRequest(Request $request, bool $updating = false): self
    {
        $content = self::createFrom($request);
        $content->updating = $updating;
        $content->setContainer(app())->setRedirector(redirect());
        $content->validateResolved();

        return $content;
    }

    public function rules(): array
    {
        $rules = [
            'rep' => [
                'required',
                'string',
            ],
        ];

        if (! $this->updating) {
            $rules['key'] = [
                'required',
                'string',
            ];
        }

        return $rules;
    }

    public function representative(): mixed
    {
        return $this->input($this->validated('rep'));
    }

    public function body(): array
    {
        return $this->except($this->updating ? ['_token', 'rep'] : ['_token', 'rep', 'key']);
    }
}
