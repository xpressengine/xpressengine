<?php

declare(strict_types=1);

namespace App\Http\Requests\User;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Xpressengine\DynamicField\AbstractType;
use Xpressengine\DynamicField\DynamicFieldHandler;

trait ResolvesAdditionField
{
    private function additionField(string $field): AbstractType
    {
        $type = app(DynamicFieldHandler::class)->get('user', $field);

        if ($type === null || ! $type->isEnabled() || $type->getConfig()->get('id') !== $field) {
            throw new NotFoundHttpException();
        }

        return $type;
    }
}
