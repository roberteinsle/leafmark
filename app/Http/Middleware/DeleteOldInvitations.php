<?php

namespace App\Http\Middleware;

use App\Models\Invitation;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Deletes old invitations once a day, after a page view, because Leafmark has no scheduler.
 */
class DeleteOldInvitations
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(): void
    {
        if (Cache::add('invitations-cleaned', true, now()->addDay())) {
            Invitation::deleteOld();
        }
    }
}
