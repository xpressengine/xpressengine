<?php

/**
 * Class Guard
 *
 * @category    User
 * @package     Xpressengine\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */

namespace Xpressengine\User;

use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\SessionGuard;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Contracts\Session\Session;
use SensitiveParameter;
use Symfony\Component\HttpFoundation\Request;
use Xpressengine\Support\Exceptions\AccessDeniedHttpException;
use Xpressengine\User\Models\Guest;
use Xpressengine\User\Models\User;

/**
 * Class Guard
 *
 * @category    User
 * @package     Xpressengine\User
 * @author      XE Developers <developers@xpressengine.com>
 * @copyright   2020 Copyright XEHub Corp. <https://www.xpressengine.com/>
 * @license     http://www.gnu.org/licenses/lgpl-3.0-standalone.html LGPL
 * @link        https://www.xpressengine.com/
 */
class Guard extends SessionGuard implements GuardInterface
{
    private $adminAuthConfig;

    public function __construct(
        $name,
        UserProvider $provider,
        Session $session,
        #[SensitiveParameter]
        $adminAuthConfig,
        ?Request $request = null,
        bool $rehashOnLogin = true,
    ) {
        $this->adminAuthConfig = $adminAuthConfig;
        parent::__construct($name, $provider, $session, $request, rehashOnLogin: $rehashOnLogin);
    }

    public function checkAdminAuth($refresh = false)
    {
        $key = $this->adminAuthConfig['session'];
        $expire = $this->adminAuthConfig['expire'];

        if ($expire === 0) {
            return true;
        }

        $now = time();
        $timeout = $this->session->get($key, false);

        if ($timeout !== false && $timeout > $now) {
            if ($refresh) {
                $this->refreshAdminAuth();
            }

            return true;
        }

        return false;
    }

    public function attemptAdminAuth(#[SensitiveParameter] $credentials)
    {
        if ($this->checkAdminAuth(true)) {
            return true;
        }

        $password = $credentials['password'] ?? null;

        if (! is_string($password) || $password === '') {
            return false;
        }

        $hash = $this->adminAuthConfig['password_hash'] ?? null;

        if ($hash !== null) {
            $verified = is_string($hash)
                && password_get_info($hash)['algo'] !== null
                && password_verify($password, $hash);
        } else {
            // Only sites without a configured hash may use the legacy setting.
            $legacy = $this->adminAuthConfig['password'] ?? null;
            $verified = is_string($legacy) && hash_equals($legacy, $password);
        }

        if (! $verified) {
            return false;
        }

        $this->refreshAdminAuth();

        return true;
    }

    /**
     * @return User
     */
    public function authenticate()
    {
        $user = $this->user();

        if ($user instanceof User) {
            return $user;
        }

        throw new AccessDeniedHttpException;
    }

    public function check()
    {
        return ! ($this->user() instanceof Guest);
    }

    /**
     * @return User|Guest
     */
    public function user()
    {
        $user = parent::user();

        if ($user instanceof User && $user->getStatus() !== User::STATUS_ACTIVATED) {
            $this->clearUserDataFromStorage();
            $this->clearAdminAuth();
            $this->user = null;
            $this->loggedOut = true;

            return $this->makeGuest();
        }

        return $user ?: $this->makeGuest();
    }

    public function id()
    {
        $user = $this->user();

        return $user instanceof Guest ? null : $user->getAuthIdentifier();
    }

    public function logout()
    {
        $user = $this->user();
        $this->clearUserDataFromStorage();
        $this->clearAdminAuth();

        if ($this->check()) {
            $this->cycleRememberToken($user);
        }

        if (isset($this->events)) {
            $this->events->dispatch(new Logout($this->name, $user));
        }
        $this->user = null;
        $this->loggedOut = true;
    }

    /**
     * @return Guest
     */
    public function makeGuest()
    {
        return new Guest;
    }

    protected function refreshAdminAuth()
    {
        $key = $this->adminAuthConfig['session'];
        $expire = $this->adminAuthConfig['expire'];
        $time = time() + ($expire * 60);
        $this->session->put($key, $time);
    }

    protected function clearAdminAuth()
    {
        $key = $this->adminAuthConfig['session'];
        $this->session->remove($key);
    }
}
