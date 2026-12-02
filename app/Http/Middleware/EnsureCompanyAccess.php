<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCompanyAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $company = $request->route('company');
        $user = $request->user();

        if ($user === null) {
            return redirect()->route('company.login', $company);
        }

        abort_unless($user->canAccessCompany($company), 403);

        return $next($request);
    }
}
