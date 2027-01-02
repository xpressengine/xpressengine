<?php

/**
 * Class RegisterTokenRepository
 *
 * @category    User
 * @package     Xpressengine\User\Repositories
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\User\Repositories;

use Carbon\Carbon;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Fluent;
use SensitiveParameter;

/**
 * Class RegisterTokenRepository
 *
 * @category    User
 * @package     Xpressengine\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class RegisterTokenRepository
{
    private $connection;

    private $table;

    private $expires;

    public function __construct(
        ConnectionInterface $connection,
        $table,
        $expires = 60,
    ) {
        $this->table = $table;
        $this->expires = $expires * 60;
        $this->connection = $connection;
    }

    public function create($guard, $data)
    {
        $payload = [
            'user_id' => $data['user_id'] ?? null,
            'guard' => $guard,
            'data' => serialize($data),
            'created_at' => new Carbon,
        ];
        do {
            $id = bin2hex(random_bytes(18));

            try {
                $this->getTable()->insert(['id' => $id] + $payload);

                return $this->resolveToken($id, $guard, $data);
            } catch (UniqueConstraintViolationException $e) {
                if (! $this->getTable()->where('id', $id)->exists()) {
                    throw $e;
                }
            }
        } while (true);
    }

    public function find(#[SensitiveParameter] $id)
    {
        $row = $this->getTable()->where('id', $id)->first();

        if ($row === null) {
            return null;
        }

        $token = (array) $row;

        if ($this->tokenExpired($token) || ! is_string($token['data'] ?? null)) {
            return null;
        }
        // Retain the persisted serialization format without instantiating classes.
        $data = @unserialize($token['data'], ['allowed_classes' => false]);

        if (! is_array($data) || ! $this->isSafeTokenData($data)) {
            return null;
        }

        return $this->resolveToken($token['id'], $token['guard'], $data);
    }

    public function exists(#[SensitiveParameter] $id)
    {
        return $this->find($id) !== null;
    }

    public function delete(#[SensitiveParameter] $id)
    {
        $this->getTable()->where('id', $id)->delete();
    }

    public function deleteExpired()
    {
        $expiredAt = Carbon::now()->subSeconds($this->expires);
        $this->getTable()->where('created_at', '<', $expiredAt)->delete();
    }

    public function getConnection()
    {
        return $this->connection;
    }

    public function deleteForUser(string $userId): void
    {
        $this->getTable()->where('guard', 'register')->where('user_id', $userId)->delete();
    }

    protected function resolveToken(
        #[SensitiveParameter]
        $id,
        $guard,
        $data,
    ) {
        $token = new Fluent($data);
        $token->set('id', $id);
        $token->set('guard', $guard);

        return $token;
    }

    private function isSafeTokenData(array $data): bool
    {
        foreach ($data as $value) {
            if (is_array($value)) {
                if (! $this->isSafeTokenData($value)) {
                    return false;
                }
            } elseif ($value !== null && ! is_scalar($value)) {
                return false;
            }
        }

        return true;
    }

    private function tokenExpired(#[SensitiveParameter] $token)
    {
        if (! isset($token['created_at']) || ! is_string($token['created_at'])) {
            return true;
        }

        $createdAt = strtotime($token['created_at']);

        if ($createdAt === false) {
            return true;
        }

        return $createdAt + $this->expires < $this->getCurrentTime();
    }

    private function getCurrentTime()
    {
        return time();
    }

    private function getTable()
    {
        return $this->connection->table($this->table);
    }
}
