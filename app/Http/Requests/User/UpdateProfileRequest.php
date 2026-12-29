<?php

/**
 * Class UpdateProfileRequest
 *
 * @category    Http
 * @package     App\Http\Requests\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;
use Xpressengine\User\Models\User;
use Xpressengine\User\UserHandler;

/**
 * Class UpdateProfileRequest
 *
 * @category    Http
 * @package     App\Http\Requests\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class UpdateProfileRequest extends FormRequest
{
    use ResolvesProfile;

    private User $profileUser;

    public function authorize(UserHandler $handler): bool
    {
        $this->profileUser = $this->retrieveUser($this->route('user'), $handler);

        abort_unless($this->getGrant($this->profileUser)['modify'], 403);

        return true;
    }

    public function profileUser(): User
    {
        return $this->profileUser;
    }

    public function validationData(): array
    {
        // Only the submitted body and uploaded file can change a profile.
        $profileInput = $this->isJson() ? $this->json()->all() : $this->post();
        $profileInput['profile_img_file'] = $this->file('profile_img_file');

        return $profileInput;
    }

    public function rules(): array
    {
        return [
            'display_name' => [
                'required',
                'string',
                'max:255',
            ],
            'introduction' => [
                'nullable',
                'string',
            ],
            'profile_img_file' => [
                'nullable',
                'image',
            ],
        ];
    }
}
