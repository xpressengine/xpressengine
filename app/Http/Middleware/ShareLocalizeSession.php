<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

final class ShareLocalizeSession
{
    private const int EXCHANGE_SECONDS = 60;

    public static function invitation(Request $request, string $destination): string
    {
        // Rendering language links must not create server-side tickets for every page view.
        return 'invite.'.Crypt::encryptString(json_encode([
            'source' => $request->getSchemeAndHttpHost(),
            'destination' => $request->getScheme().'://'.$destination,
            'sender' => hash('sha256', $request->session()->getId()),
            'expires' => now()->addMinutes(10)->timestamp,
        ], JSON_THROW_ON_ERROR));
    }

    public function handle(Request $request, Closure $next)
    {
        if (! $request->isMethod('GET') || ! $request->query->has('_s')) {
            return $next($request);
        }

        $url = $request->fullUrlWithoutQuery('_s');
        $token = $request->query->all()['_s'];

        if (! is_string($token) || config('xe.lang.locale_type') !== 'domain'
            || ! in_array($request->getHttpHost(), config('xe.lang.locale_domains'), true)
            || (config('xe.ssl.always') && ! $request->secure())) {
            return $this->redirect($url);
        }

        if (str_starts_with($token, 'invite.')) {
            try {
                $invite = json_decode(Crypt::decryptString(substr($token, 7)), true);
            } catch (DecryptException) {
                return $this->redirect($url);
            }

            if (($invite['destination'] ?? null) !== $request->getSchemeAndHttpHost()
                || $invite['expires'] <= now()->timestamp || auth()->guard()->check()) {
                return $this->redirect($url);
            }

            // Only the receiving browser can redeem the eventual response. The source
            // must independently see the session that generated the language link.
            return $this->issue($invite['source'].'/', [
                'source' => $invite['source'],
                'sender' => $invite['sender'],
                'recipient' => hash('sha256', $request->session()->getId()),
                'url' => $url,
            ]);
        }

        if (! preg_match('/\A[a-zA-Z0-9]{64}\z/', $token)) {
            return $this->redirect($url);
        }

        $key = 'locale-transfer:'.$token;
        $ticket = Cache::lock($key.':lock', 5)->get(static fn () => Cache::pull($key));

        if (! $ticket) {
            return $this->redirect($url);
        }

        $session = $request->session();
        $browser = hash('sha256', $session->getId());

        if (isset($ticket['sender'])) {
            if ($ticket['source'] !== $request->getSchemeAndHttpHost() || ! hash_equals($ticket['sender'], $browser)) {
                return $this->redirect($url);
            }

            return $this->issue($ticket['url'], [
                'recipient' => $ticket['recipient'],
                'url' => $ticket['url'],
                'session' => $session->getId(),
            ]);
        }

        // Never replace an authenticated account, even with a valid transfer.
        if ($ticket['url'] === $url && hash_equals($ticket['recipient'], $browser) && ! auth()->guard()->check()) {
            $session->flush();
            $session->setId($ticket['session']);
            $session->start();
        }

        return $this->redirect($url);
    }

    private function issue(string $url, array $ticket): RedirectResponse
    {
        $token = Str::random(64);
        Cache::put('locale-transfer:'.$token, $ticket, self::EXCHANGE_SECONDS);

        return $this->redirect($url.(str_contains($url, '?') ? '&' : '?').'_s='.$token);
    }

    private function redirect(string $url): RedirectResponse
    {
        return redirect()->away($url, 302, ['Cache-Control' => 'no-store', 'Referrer-Policy' => 'no-referrer']);
    }
}
