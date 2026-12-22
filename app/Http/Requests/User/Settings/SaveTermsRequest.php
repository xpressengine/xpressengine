<?php

declare(strict_types=1);

namespace App\Http\Requests\User\Settings;

use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Xpressengine\User\TermsHandler;

final class SaveTermsRequest extends FormRequest
{
    private mixed $term = null;

    protected function prepareForValidation(): void
    {
        $id = $this->route('id');
        if ($id !== null && ! ($this->term = app(TermsHandler::class)->find($id))) {
            throw new HttpException(422, "undefined [#{$id}]");
        }
    }

    public function term(): mixed
    {
        return $this->term;
    }

    public function rules(): array
    {
        return [
            'title' => [
                'langRequired',
            ],
        ];
    }
}
