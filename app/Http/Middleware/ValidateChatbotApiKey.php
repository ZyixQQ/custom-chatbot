<?php

namespace App\Http\Middleware;

use App\Models\Chatbot;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ValidateChatbotApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $apiKey  = $request->route('api_key');
        $chatbot = Chatbot::where('api_key', $apiKey)->where('is_active', true)->first();

        if (! $chatbot) {
            return response()->json(['error' => 'Not found'], 404);
        }

        $allowed = $chatbot->allowed_domains;

        if (! empty($allowed)) {
            $origin  = $request->header('Origin') ?? $request->header('Referer');
            $domain  = $origin ? parse_url($origin, PHP_URL_HOST) : null;

            if (! $domain || ! in_array($domain, $allowed, true)) {
                return response()->json(['error' => 'Domain not allowed'], 403);
            }
        }

        $request->attributes->set('chatbot', $chatbot);

        return $next($request);
    }
}
