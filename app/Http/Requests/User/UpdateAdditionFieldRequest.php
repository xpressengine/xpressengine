<?php

declare(strict_types=1);

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;
use Xpressengine\User\Models\User;

final class UpdateAdditionFieldRequest extends FormRequest
{
    use ResolvesAdditionField;

    private array $fieldRules;

    public function authorize(): bool
    {
        abort_unless($this->user() instanceof User, 403);

        return true;
    }

    public function rules(): array
    {
        if (isset($this->fieldRules)) {
            return $this->fieldRules;
        }

        $fieldType = $this->additionField($this->route('field'));
        $rules = $fieldType->getRules();

        // Dynamic field names must not collide with user columns or UserHandler operations.
        $rules = array_diff_key($rules, $this->user()->filter($rules));
        unset($rules['group_id'], $rules['profile_img_file']);

        return $this->fieldRules = $rules;
    }

    public function validationData(): array
    {
        $body = $this->isJson() ? $this->json()->all() : $this->post();
        $inputs = array_intersect_key($body, $this->rules());
        abort_if($inputs === [], 422);

        return $inputs;
    }
}
