<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessChatbotSource;
use App\Models\Chatbot;
use App\Models\ChatbotSource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChatbotSourceController extends Controller
{
    public function index(Chatbot $chatbot): View
    {
        $this->authorize('view', $chatbot);
        $sources = $chatbot->sources()->latest()->get();

        return view('admin.sources.index', compact('chatbot', 'sources'));
    }

    public function create(Chatbot $chatbot): View
    {
        $this->authorize('update', $chatbot);

        return view('admin.sources.create', compact('chatbot'));
    }

    public function store(Request $request, Chatbot $chatbot): RedirectResponse
    {
        $this->authorize('update', $chatbot);
        $request->validate(['title' => 'required|string|max:255', 'type' => 'required|in:url,pdf,text']);

        $data = [
            'chatbot_id' => $chatbot->id,
            'title'      => $request->title,
            'type'       => $request->type,
        ];

        match ($request->type) {
            'url' => (function () use ($request, &$data) {
                $request->validate(['source_url' => 'required|url']);
                $data['source_url'] = $request->source_url;
            })(),
            'pdf' => (function () use ($request, &$data) {
                $request->validate(['pdf_file' => 'required|file|mimes:pdf|max:10240']);
                $data['file_path'] = $request->file('pdf_file')
                    ->store('chatbot-pdfs', 'local');
            })(),
            'text' => (function () use ($request, &$data) {
                $request->validate(['content' => 'required|string|min:50']);
                $data['content'] = $request->content;
            })(),
        };

        $source = ChatbotSource::create($data);
        ProcessChatbotSource::dispatch($source);

        return redirect()
            ->route('admin.chatbots.sources.index', $chatbot)
            ->with('success', 'Kaynak eklendi, işleme alındı.');
    }

    public function destroy(Chatbot $chatbot, ChatbotSource $source): RedirectResponse
    {
        $this->authorize('update', $chatbot);
        $source->delete();

        return redirect()
            ->route('admin.chatbots.sources.index', $chatbot)
            ->with('success', 'Kaynak silindi.');
    }

    public function sync(Chatbot $chatbot, ChatbotSource $source): RedirectResponse
    {
        $this->authorize('update', $chatbot);
        ProcessChatbotSource::dispatch($source);

        return redirect()
            ->route('admin.chatbots.sources.index', $chatbot)
            ->with('success', 'Kaynak yeniden işleme alındı.');
    }
}
