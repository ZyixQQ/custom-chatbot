<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Chatbot;
use App\Services\PlanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ChatbotSettingsController extends Controller
{
    public function edit(Chatbot $chatbot): View
    {
        $this->authorize('update', $chatbot);
        $allowedChannels = PlanService::allowedChannels(auth()->user());

        return view('admin.settings.edit', compact('chatbot', 'allowedChannels'));
    }

    public function update(Request $request, Chatbot $chatbot): RedirectResponse
    {
        $this->authorize('update', $chatbot);
        $data = $request->validate([
            'name'                    => 'required|string|max:255',
            'mode'                    => 'required|in:ai,live,hybrid',
            'system_prompt'           => 'nullable|string',
            'handoff_trigger_phrases' => 'nullable|string',
            'welcome_message'         => 'required|string|max:500',
            'offline_message'         => 'required|string|max:500',
            'widget_color'            => 'required|string|max:20',
            'widget_position'         => 'required|in:bottom-right,bottom-left',
            'widget_title'            => 'required|string|max:100',
            'allowed_domains'         => 'nullable|string',
            'language'                => 'nullable|in:tr,en,de,fr,es',
            'is_active'               => 'nullable|boolean',
            'avatar_url'              => 'nullable|url|max:500',
            'show_powered_by'         => 'nullable|boolean',
            'wa_phone_number_id'      => 'nullable|string|max:50',
            'wa_access_token'         => 'nullable|string|max:1000',
            'wa_verify_token'         => 'nullable|string|max:100',
            'tg_bot_token'            => 'nullable|string|max:200',
        ]);

        $data['allowed_domains']         = $this->parseLines($request->input('allowed_domains'));
        $data['handoff_trigger_phrases'] = $this->parseLines($request->input('handoff_trigger_phrases'));
        $data['is_active']               = $request->boolean('is_active', true);
        $data['show_powered_by']         = $request->boolean('show_powered_by', true);

        // Plan kontrolü — yetkisiz kanallar temizlenir
        $user = auth()->user();
        if (! PlanService::canUseChannel($user, 'whatsapp')) {
            $data['wa_phone_number_id'] = null;
            $data['wa_access_token']    = null;
            $data['wa_verify_token']    = null;
        }
        if (! PlanService::canUseChannel($user, 'telegram')) {
            $data['tg_bot_token'] = null;
        }

        $chatbot->update($data);

        return redirect()
            ->route('admin.chatbots.settings.edit', $chatbot)
            ->with('success', 'Ayarlar kaydedildi.');
    }

    public function regenerateKey(Chatbot $chatbot): JsonResponse
    {
        $this->authorize('update', $chatbot);
        $newKey = (string) Str::uuid();
        $chatbot->update(['api_key' => $newKey]);

        return response()->json(['api_key' => $newKey]);
    }

    private function parseLines(?string $value): ?array
    {
        if (blank($value)) {
            return null;
        }

        return array_values(array_filter(
            array_map('trim', explode("\n", $value))
        ));
    }
}
