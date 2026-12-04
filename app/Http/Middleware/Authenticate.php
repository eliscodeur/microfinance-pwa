<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;

class Authenticate extends Middleware
{
    /**
     * Get the path the user should be redirected to when they are not authenticated.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return string|null
     */
    protected function redirectTo($request)
    {
        if (! $request->expectsJson()) {
            if ($request->is('pwa/*')) {
                return route('pwa.login', ['return' => $request->fullUrl()]);
            }

            if ($request->is('agent/*')) {
                return route('agent.login');
            }

            return route('admin.login');
        }
    }
}
