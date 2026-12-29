<?php

declare(strict_types=1);

namespace Xpressengine\Translation;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Http\Request;
use Illuminate\Session\Store;

/**
 * A switch link is not a bearer credential. The browser must demonstrate
 * possession of both hosts' cookies before the destination adopts a session.
 */
final readonly class LocaleSessionHandoff
{
    private const CHALLENGE = '_xe_locale_challenge';

    public function __construct(private Repository $config, private Encrypter $encrypter)
    {
    }

    public function link(Request $request, string $target): string
    {
        if (! $this->enabled($request) || str_starts_with($target, $request->getSchemeAndHttpHost().'/')) {
            return $target;
        }

        // Both origins use the same application directory and resource.
        $destination = explode('/', $target, 4);

        if (! isset($destination[3]) || ! in_array($destination[2], $this->domains(), true)) {
            return $target;
        }

        return $this->ticket($target, [
            'source' => $request->getHttpHost(),
            'destination' => $destination[2],
            'resource' => $destination[3],
            'proof' => $this->proof($request),
            'expires' => time() + 300,
        ]);
    }

    public function redeem(Request $request, string $url, string $token): string
    {
        if (! $this->enabled($request) || $token === '') {
            return $url;
        }

        try {
            $data = json_decode($this->encrypter->decrypt($token, false), true);
        } catch (DecryptException) {
            return $url;
        }

        if (($data['purpose'] ?? null) !== 'xe.locale' || $data['expires'] <= time()) {
            return $url;
        }

        $session = $request->session();

        if (! $session instanceof Store) {
            return $url;
        }

        if (! $this->trustedSource($data['source'], $request) || ! in_array($data['destination'], $this->domains(), true)) {
            return $url;
        }

        $approval = 'https://'.$data['source'].'/'.$data['resource'];
        $target = 'https://'.$data['destination'].'/'.$data['resource'];

        if (isset($data['challenge']) && ! isset($data['session'])) {
            // Back on the source host: only the original browser can approve.
            if ($approval !== $url || ! hash_equals($data['proof'], $this->proof($request))) {
                return $url;
            }

            $session->reflash();
            $data['session'] = $session->getId();

            return $this->ticket($target, $data);
        }

        if ($url !== $target) {
            return $url;
        }

        if (! isset($data['session'])) {
            if (hash_equals($data['proof'], $this->proof($request))) {
                return $url;
            }

            $data['challenge'] = bin2hex(random_bytes(32));
            $data['expires'] = min($data['expires'], time() + 60);
            $session->put(self::CHALLENGE, $data['challenge']);

            return $this->ticket($approval, $data);
        }

        if (hash_equals($data['challenge'], (string) $session->get(self::CHALLENGE))) {
            // Remove the old challenge from storage before changing session IDs.
            $session->forget(self::CHALLENGE);
            $session->save();
            $session->flush();
            $session->setId($data['session']);
            $session->start();
            $session->reflash();
        }

        return $url;
    }

    private function ticket(string $url, array $data): string
    {
        $data['purpose'] = 'xe.locale';
        $token = $this->encrypter->encrypt(json_encode($data, JSON_THROW_ON_ERROR), false);

        return $url.(str_contains($url, '?') ? '&' : '?').'_s='.rawurlencode($token);
    }

    private function proof(Request $request): string
    {
        return hash('sha256', $request->session()->getId().':'.$request->session()->token());
    }

    private function enabled(Request $request): bool
    {
        if (! $request->isSecure() || ! $request->hasSession() || ! $request->session()->isStarted()
            || $this->config->get('xe.lang.locale_type') !== 'domain'
            || in_array($this->config->get('session.driver'), ['cookie', 'array'], true)) {
            return false;
        }

        return $this->trustedSource($request->getHttpHost(), $request);
    }

    private function trustedSource(string $host, Request $request): bool
    {
        return in_array($host, $this->domains(), true)
            || 'https://'.$host.$request->getBaseUrl() === rtrim((string) $this->config->get('app.url'), '/');
    }

    private function domains(): array
    {
        return array_intersect_key($this->config->get('xe.lang.locale_domains', []), array_flip($this->config->get('xe.lang.locales', [])));
    }
}
