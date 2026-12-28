<?php

namespace App\Http\Middleware;

use App\Domain\Operations\StoreProfile;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class StorefrontProfile
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->routeIs('store.*', 'customer.*')) {
            return $next($request);
        }
        $original = config('storefront');
        $values = StoreProfile::values();
        $settings = $original;
        foreach (['name', 'announcement'] as $field) {
            if (isset($values['storefront.'.$field])) {
                $value = $values['storefront.'.$field];
                $settings[$field] = $field === 'name' && $value === '' ? $original['name'] : $value;
            }
        }
        foreach (StoreProfile::PAGES as $page) {
            if (isset($values['storefront.info.'.$page])) {
                $settings['information'][$page] = json_decode($values['storefront.info.'.$page], true, flags: JSON_THROW_ON_ERROR);
            }
        }
        config(['storefront' => $settings]);
        try {
            return $next($request);
        } finally {
            config(['storefront' => $original]);
        }
    }
}
