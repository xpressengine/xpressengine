<?php

namespace Xpressengine\Mobile;

use Illuminate\Contracts\Cookie\QueueingFactory;
use Illuminate\Http\Request;
use Jenssegers\Agent\Agent;
use Xpressengine\Device\Enums\DeviceMode;

final class MobileDetector
{
    public function __construct(private readonly Agent $agent, private readonly QueueingFactory $cookies)
    {
    }

    public function detect(Request $request, bool $forceUserAgent = false): bool
    {
        if ($forceUserAgent) {
            $this->agent->setHttpHeaders($request->server->all());
            $this->agent->setUserAgent($request->userAgent() ?? '');
            return $this->agent->isMobile() || $this->agent->isTablet();
        }

        $mode = $this->parseMode($request->input('_m'));
        if ($mode !== null) {
            $this->cookies->queue('mobile', $mode ? '1' : '0', 120);
            return $mode;
        }

        return $this->parseMode($request->cookies->get('mobile')) ?? false;
    }

    public function detectDeviceMode(Request $request, bool $forceUserAgent = false): DeviceMode
    {
        return $this->detect($request, $forceUserAgent) ? DeviceMode::MOBILE : DeviceMode::DESKTOP;
    }

    private function parseMode(mixed $value): ?bool
    {
        if (! is_scalar($value)) {
            return null;
        }

        return match ((string) $value) {
            '1' => true,
            '0' => false,
            default => null,
        };
    }
}
