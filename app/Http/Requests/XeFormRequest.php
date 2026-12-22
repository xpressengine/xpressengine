<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Xpressengine\Http\Request;

/** Laravel의 FormRequest 복사본에 없는 XE 원본 입력과 요청 상태를 사용한다. */
abstract class XeFormRequest extends FormRequest
{
    public function __construct(protected readonly Request $originalRequest)
    {
        parent::__construct();
    }
}
