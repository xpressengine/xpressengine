<?php

/**
 * Class CheckDatabaseRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Install
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

declare(strict_types=1);

namespace App\Http\Requests\Install;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Response;

/**
 * Class CheckDatabaseRequest
 *
 * @category    Http
 * @package     App\Http\Requests\Install
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
final class CheckDatabaseRequest extends InstallationRequest
{
    /**
     * @return array{
     *     driver: string,
     *     host: string,
     *     port: int|string|float|bool,
     *     database: string,
     *     username: string,
     *     password: string,
     *     charset: string
     * }
     */
    public function databaseConnectionSettings(): array
    {
        $validated = $this->validated();

        return [
            'driver' => $validated['database_driver'] ?? 'mysql',
            'host' => ($validated['database_host'] ?? '') ?: 'localhost',
            'port' => $validated['database_port'] ?? 3_306,
            'database' => $validated['database_name'],
            'username' => ($validated['database_user_name'] ?? '') ?: 'root',
            'password' => $validated['database_password'] ?? '',
            'charset' => $validated['database_charset'] ?? 'utf8',
        ];
    }

    public function rules(): array
    {
        return [
            'database_password' => [
                'nullable',
                'string',
            ],
        ] + self::DATABASE_RULES;
    }

    public function messages(): array
    {
        return [
            'database_name.required' => 'Database name is required.',
            'database_driver.in' => 'Unsupported database driver.',
        ];
    }

    protected function failedAuthorization(): never
    {
        if (! $this->isInstalled()) {
            $this->reject('Invalid installation token.', Response::HTTP_FORBIDDEN);
        }

        $this->reject('Already installed.', Response::HTTP_CONFLICT);
    }

    protected function failedValidation(Validator $validator): never
    {
        $this->reject($validator->errors()->first(), Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    private function reject(string $message, int $status): never
    {
        throw new HttpResponseException(
            response()->json(
                [
                    'result' => false,
                    'message' => $message,
                ],
                $status,
            ),
        );
    }
}
