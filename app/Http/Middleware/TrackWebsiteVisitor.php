<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class TrackWebsiteVisitor
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Only successful public HTML pages reached by visitors, not logged-in staff,
        // HEAD requests, or browser prefetches. This middleware is attached to public pages only.
        if (
            !$request->isMethod('GET') ||
            $response->getStatusCode() !== 200 ||
            !str_starts_with(strtolower((string) $response->headers->get('Content-Type')), 'text/html') ||
            $request->user() !== null ||
            !$request->hasSession() ||
            str_contains(strtolower($request->header('Purpose', '').' '.$request->header('Sec-Purpose', '')), 'prefetch')
        ) {
            return $response;
        }

        $session = $request->session();
        // A keyed hash prevents storing raw session IDs, IPs, user agents, or identities.
        $sessionHash = hash_hmac('sha256', $session->getId(), (string) config('app.key'));
        if ($session->get('website_visit_recorded') === $sessionHash) {
            return $response;
        }

        try {
            // The unique constraint also prevents duplicate rows from concurrent requests.
            DB::table('website_visits')->insertOrIgnore([
                'session_hash' => $sessionHash,
                'visited_at' => now(),
            ]);
            $session->put('website_visit_recorded', $sessionHash);
        } catch (\Throwable $exception) {
            // A metrics storage failure must not prevent visitors from opening the website.
            logger()->warning('Pencatatan pengunjung website gagal.', ['type' => $exception::class]);
        }

        return $response;
    }
}
