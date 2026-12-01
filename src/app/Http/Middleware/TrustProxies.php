<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies as Middleware;
use Illuminate\Http\Request;

class TrustProxies extends Middleware
{
    /**
     * The trusted proxies for this application.
     *
     * @var array<int, string>|string|null
     */
    protected $proxies;

    /**
     * The headers that should be used to detect proxies.
     *
     * @var int
     */
    protected $headers =
        Request::HEADER_X_FORWARDED_FOR |
        Request::HEADER_X_FORWARDED_HOST |
        Request::HEADER_X_FORWARDED_PORT |
        Request::HEADER_X_FORWARDED_PROTO |
        Request::HEADER_X_FORWARDED_AWS_ELB;

    /**
     * Behind an ingress controller / load balancer the app must trust X-Forwarded-* headers,
     * otherwise generated URLs and redirects use http:// instead of https://.
     * Set TRUSTED_PROXIES to "*" or a comma-separated list of IPs/CIDRs (unset = trust nobody).
     */
    protected function proxies()
    {
        return config('app.trusted_proxies') ?: $this->proxies;
    }
}
