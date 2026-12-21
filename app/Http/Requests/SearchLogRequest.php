<?php

declare(strict_types=1);

namespace App\Http\Requests;

final class SearchLogRequest extends XeFormRequest
{
    protected function prepareForValidation(): void
    {
        $dates = [
            'startDate' => $this->query('startDate', date('Y-m-d', strtotime('-7 day'))),
            'endDate' => $this->query('endDate', date('Y-m-d')),
        ];

        $this->query->add($dates);
        $this->originalRequest->query->add($dates);
    }
    public function validationData(): array
    {
        return $this->query();
    }

    public function rules(): array
    {
        return [
            'startDate' => [
                'nullable',
                'date_format:Y-m-d',
            ],
            'endDate' => [
                'nullable',
                'date_format:Y-m-d',
            ],
            'type' => [
                'nullable',
                'string',
            ],
            'user_id' => [
                'nullable',
                'string',
            ],
            'keyfield' => [
                'nullable',
                'string',
                'regex:/\A(?:url|summary|ipaddress)(?:,(?:url|summary|ipaddress))*\z/',
            ],
            'keyword' => [
                'nullable',
                'string',
            ],
        ];
    }
}
