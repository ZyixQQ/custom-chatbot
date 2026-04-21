<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Chatbot;
use App\Services\PlanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChatbotController extends Controller
{
    public function index(): View
    {
        $user     = auth()->user();
        $chatbots = $user->chatbots()->withCount('conversations')->latest()->get();
        $limits   = PlanService::limits($user);
        $canCreate = PlanService::canCreateBot($user);

        return view('admin.chatbots.index', compact('chatbots', 'limits', 'canCreate'));
    }

    public function create(): View
    {
        if (! PlanService::canCreateBot(auth()->user())) {
            return redirect()->route('admin.chatbots.index')
                ->with('error', 'Plan limitinize ulaştınız. Daha fazla bot oluşturmak için planınızı yükseltin.');
        }
        return view('admin.chatbots.create');
    }

    public function store(Request $request): RedirectResponse
    {
        if (! PlanService::canCreateBot(auth()->user())) {
            return back()->with('error', 'Plan limitinize ulaştınız.');
        }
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
            'language'                => 'nullable|in:tr,en,de,fr,es',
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

    public function test(Chatbot $chatbot): View
    {
        $this->authorize('view', $chatbot);

        return view('admin.chatbots.test', compact('chatbot'));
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
