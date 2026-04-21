<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Chatbot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChatbotController extends Controller
{
    public function index(): View
    {
        $chatbots = auth()->user()->chatbots()->withCount('conversations')->latest()->get();

        return view('admin.chatbots.index', compact('chatbots'));
    }

    public function create(): View
    {
        return view('admin.chatbots.create');
    }

    public function store(Request $request): RedirectResponse
    {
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
            'is_active'               => 'nullable|boolean',
        ]);

        $data['allowed_domains']         = $this->parseLines($request->input('allowed_domains'));
        $data['handoff_trigger_phrases'] = $this->parseLines($request->input('handoff_trigger_phrases'));
        $data['is_active'] = $request->boolean('is_active', true);
        $data['user_id']   = auth()->id();

        $chatbot = Chatbot::create($data);

        return redirect()
            ->route('admin.chatbots.show', $chatbot)
            ->with('success', 'Chatbot oluşturuldu.');
    }

    public function show(Chatbot $chatbot): View
    {
        $this->authorize('view', $chatbot);
        $chatbot->loadCount('conversations');

        return view('admin.chatbots.show', compact('chatbot'));
    }

    public function edit(Chatbot $chatbot): View
    {
        $this->authorize('update', $chatbot);

        return view('admin.chatbots.edit', compact('chatbot'));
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
            'is_active'               => 'nullable|boolean',
        ]);

        $data['allowed_domains']         = $this->parseLines($request->input('allowed_domains'));
        $data['handoff_trigger_phrases'] = $this->parseLines($request->input('handoff_trigger_phrases'));
        $data['is_active']               = $request->boolean('is_active', true);

        $chatbot->update($data);

        return redirect()
            ->route('admin.chatbots.show', $chatbot)
            ->with('success', 'Chatbot güncellendi.');
    }

    public function destroy(Chatbot $chatbot): RedirectResponse
    {
        $this->authorize('delete', $chatbot);
        $chatbot->delete();

        return redirect()
            ->route('admin.chatbots.index')
            ->with('success', 'Chatbot silindi.');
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
