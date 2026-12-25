<?php

/**
 * Class MediaLibraryFileUploadRule
 *
 * @category    MediaLibrary
 * @package     Xpressengine\MediaLibrary\Rules
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace Xpressengine\MediaLibrary\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use Xpressengine\MediaLibrary\Actions\ValidateUploadAction;
use Xpressengine\Translation\Translator;

/**
 * Class MediaLibraryFileUploadRule
 *
 * @category    MediaLibrary
 * @package     Xpressengine\MediaLibrary\Rules
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class MediaLibraryFileUploadRule implements ValidationRule
{
    private const string INVALID_UPLOADED_FILE_MESSAGE_KEY = 'xe::msgInvalidUploadedFile';

    public function __construct(
        private readonly ValidateUploadAction $validateUploadAction,
        private readonly Translator $translator,
    ) {
    }

    public static function make(): self
    {
        $rule = app()->make(self::class);

        assert($rule instanceof self);

        return $rule;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile) {
            $fail($this->translateMessage(
                self::INVALID_UPLOADED_FILE_MESSAGE_KEY,
            ));

            return;
        }

        $validationFailure = $this->validateUploadAction->validate($value);

        if ($validationFailure === null) {
            return;
        }

        $fail($this->translateMessage(
            $validationFailure['messageKey'],
            $validationFailure['parameters'],
        ));
    }

    /**
     * @param array<string, mixed> $parameters
     */
    private function translateMessage(string $translationKey, array $parameters = []): string
    {
        return (string) $this->translator->get($translationKey, $parameters);
    }
}
