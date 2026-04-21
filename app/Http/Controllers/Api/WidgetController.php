<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Chatbot;
use Illuminate\Http\Response;

class WidgetController extends Controller
{
    public function serve(string $api_key): Response
    {
        $chatbot = Chatbot::where('api_key', $api_key)->where('is_active', true)->first();

        if (! $chatbot) {
            return response('/* chatbot not found */', 404, ['Content-Type' => 'application/javascript']);
        }

        $js = file_get_contents(public_path('widget/chatbot.js'));

        $js = str_replace([
            '__WIDGET_COLOR__',
            '__WIDGET_TITLE__',
            '__WIDGET_POSITION__',
            '__WELCOME_MESSAGE__',
            '__CHATBOT_MODE__',
            '__OFFLINE_MESSAGE__',
            '__API_BASE_URL__',
            '__SHOW_POWERED_BY__',
            '__AVATAR_URL__',
        ], [
            $chatbot->widget_color,
            addslashes($chatbot->widget_title),
            $chatbot->widget_position,
            addslashes($chatbot->welcome_message),
            $chatbot->mode,
            addslashes($chatbot->offline_message),
            rtrim(config('app.url'), '/') . '/api',
            $chatbot->show_powered_by ? 'true' : 'false',
            addslashes($chatbot->avatar_url ?? ''),
        ], $js);

        return response($js, 200, [
            'Content-Type'  => 'application/javascript',
            'Cache-Control' => 'public, max-age=300',
        ]);
    }
}
