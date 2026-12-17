<?php

/** This file is part of Xpressengine, licensed under LGPL-3.0. */

namespace Xpressengine\Http\Concerns;

use Illuminate\Contracts\Validation\Factory;
use Illuminate\Foundation\Precognition;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** @mixin \Xpressengine\Http\Request */
trait ValidatesRequests
{
    public function validate(array $rules, array $messages = [], array $customAttributes = []): array
    {
        /** @var \Illuminate\Validation\Validator $validator */
        $validator = app(Factory::class)->make(
            $this->originAll(),
            $rules,
            $messages,
            $this->validationAttributes($rules, $customAttributes),
        );
        if ($this->isPrecognitive()) {
            $validator->after(Precognition::afterValidationHook($this));
            $validator->setRules($this->filterPrecognitiveRules($validator->getRulesWithoutPlaceholders()));
        }

        return $validator->validate();
    }

    public function validateWithBag(string $errorBag, array $rules, array $messages = [], array $customAttributes = []): array
    {
        try {
            return $this->validate($rules, $messages, $customAttributes);
        } catch (ValidationException $exception) {
            $exception->errorBag = $errorBag;
            throw $exception;
        }
    }

    protected function validationAttributes(array $rules, array $customAttributes = []): array
    {
        $attributes = [];
        foreach (array_keys($rules) as $key) {
            $attributes[$key] = xe_trans('xe::'.Str::camel($key));
        }

        return array_merge($attributes, $customAttributes);
    }
}
