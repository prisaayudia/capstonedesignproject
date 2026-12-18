<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        if (!$user) {
            return redirect()->route('login');
        }

        foreach ($roles as $role) {
            $r = strtolower(trim($role));
            if ($r === 'admin' && $user->isAdmin()) {
                return $next($request);
            }
            if ($r === 'owner' && $user->isOwner()) {
                return $next($request);
            }
        }

        abort(403, 'Akses ditolak. Fitur ini hanya dapat diakses oleh Admin Keuangan.');
    }
}

