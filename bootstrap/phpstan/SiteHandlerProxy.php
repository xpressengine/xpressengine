<?php

declare(strict_types=1);

namespace Xpressengine\Analysis;

use Xpressengine\Interception\Proxy\ProxyTrait;
use Xpressengine\Site\SiteHandler;

/**
 * Analyse the proxy generator's trait in the context of an intercepted service.
 */
final class SiteHandlerProxy extends SiteHandler
{
    use ProxyTrait;
}
