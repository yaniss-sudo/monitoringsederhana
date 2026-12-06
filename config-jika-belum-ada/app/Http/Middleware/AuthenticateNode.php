<?php

namespace App\Http\Middleware;

use App\Models\Node;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Autentikasi perangkat ESP32: header "Authorization: Bearer <token node>".
 * Token disimpan sebagai hash sha256, jadi bocornya database tidak membocorkan token.
 */
class AuthenticateNode
{
    public function handle(Request $request, Closure $next): Response
    {
        $node = Node::findByToken($request->bearerToken());

        if (!$node) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $request->attributes->set('node', $node);

        Node::whereKey($node->id)->update([
            'last_seen_at' => now(),
            'last_ip'      => $request->ip(),
        ]);

        return $next($request);
    }
}
