<?php

/**
 * Class StorageFileUploadRule
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Rules
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\Storage\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use Xpressengine\Storage\Actions\ValidateUploadAction;
use Xpressengine\Storage\Exceptions\InvalidFileException;

/**
 * Class StorageFileUploadRule
 *
 * @category    Storage
 * @package     Xpressengine\Storage\Rules
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final readonly class StorageFileUploadRule implements ValidationRule
{
    public function __construct(
        private ValidateUploadAction $validateUploadAction,
        private bool $forceUpload = false,
    ) {
    }

    public static function make(bool $force = false): self
    {
        /** @var ValidateUploadAction $validateUploadAction */
        $validateUploadAction = app(
            ValidateUploadAction::class,
        );

        return new self(
            $validateUploadAction,
            (bool) $force,
        );
    }

    public static function white(): StorageMimeFilterRule
    {
        return StorageMimeFilterRule::white();
    }

    public static function black(): StorageMimeFilterRule
    {
        return StorageMimeFilterRule::black();
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile) {
            $fail('The '.$attribute.' must be a valid uploaded file.');

            return;
        }

        $validationFailure = $this->validateUploadAction->validate(
            $value,
            $this->forceUpload,
        );

        if ($validationFailure !== null) {
            $fail((new InvalidFileException($validationFailure))->getMessage());
        }
    }
}
