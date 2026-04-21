<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ChatController extends Controller
{
    public function init(string $api_key): JsonResponse
    {
        // ADIM 6'da implement edilecek
        return response()->json(['message' => 'not implemented'], 501);
    }

    public function message(Request $request, string $api_key): JsonResponse
    {
        // ADIM 6'da implement edilecek
        return response()->json(['message' => 'not implemented'], 501);
    }

    public function poll(Request $request, string $api_key): JsonResponse
    {
        // ADIM 6'da implement edilecek
        return response()->json(['message' => 'not implemented'], 501);
    }

    public function requestHandoff(Request $request, string $api_key): JsonResponse
    {
        // ADIM 6'da implement edilecek
        return response()->json(['message' => 'not implemented'], 501);
    }
}
