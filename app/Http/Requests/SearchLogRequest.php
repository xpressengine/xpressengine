<?php

/**
 * Class SearchLogRequest
 *
 * @category    Http
 * @package     App\Http\Requests
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests;

/**
 * Class SearchLogRequest
 *
 * @category    Http
 * @package     App\Http\Requests
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class SearchLogRequest extends XeFormRequest
{
    public function startDate(): ?string
    {
        return $this->validated('startDate');
    }

    public function endDate(): ?string
    {
        return $this->validated('endDate');
    }

    public function logType(): ?string
    {
        return $this->query('type');
    }

    public function userId(): ?string
    {
        return $this->query('user_id');
    }

    public function searchFields(): string
    {
        $field = $this->query('keyfield');

        return $field == null ? 'url,summary' : $field;
    }

    public function keyword(): string
    {
        return trim((string) $this->query('keyword'));
    }

    protected function prepareForValidation(): void
    {
        $dates = [
            'startDate' => $this->query(
                'startDate',
                date('Y-m-d', strtotime('-7 day')),
            ),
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
