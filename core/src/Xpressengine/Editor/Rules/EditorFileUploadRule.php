<?php

/**
 * Class EditorFileUploadRule
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Rules
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\Editor\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use Xpressengine\Editor\Actions\ValidateUploadAction;
use Xpressengine\Editor\Constructs\AbstractEditor;
use Xpressengine\Translation\Translator;

/**
 * Class EditorFileUploadRule
 *
 * Converts reusable editor upload constraints into validation errors.
 *
 * @category    Editor
 * @package     Xpressengine\Editor\Rules
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class EditorFileUploadRule implements ValidationRule
{
    public function __construct(
        private AbstractEditor $editor,
        private ValidateUploadAction $validateUploadAction,
        private Translator $translator,
    ) {
    }

    public static function make(AbstractEditor $editor): self
    {
        /** @var self $editorFileUploadRule */
        $editorFileUploadRule = app()->makeWith(EditorFileUploadRule::class, [
            'editor' => $editor,
        ]);

        return $editorFileUploadRule;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile) {
            $fail($this->message(
                translationKey: 'xe::msgInvalidUploadedFile',
            ));

            return;
        }

        $uploadValidationFailure = $this->validateUploadAction->validate(
            $this->editor,
            $value,
        );

        if ($uploadValidationFailure !== null) {
            $fail($this->message(
                $uploadValidationFailure['messageKey'],
                $uploadValidationFailure['parameters'],
            ));
        }
    }

    private function message(string $translationKey, array $parameters = []): string
    {
        return (string) $this->translator->get(
            $translationKey,
            $parameters,
        );
    }
}
