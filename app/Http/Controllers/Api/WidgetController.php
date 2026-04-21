<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

class WidgetController extends Controller
{
    public function serve(string $api_key): Response
    {
        // ADIM 7'de implement edilecek
        return response('/* not implemented */', 501, ['Content-Type' => 'application/javascript']);
    }
}
