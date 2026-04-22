<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Chatbot;
use App\Models\ChatbotConversation;
use App\Models\ChatbotMessage;
use App\Models\User;
use Illuminate\Http\Request;

class SuperAdminController extends Controller
{
    public function dashboard()
    {
        return view('superadmin.dashboard', [
            'totalUsers'         => User::count(),
            'totalChatbots'      => Chatbot::count(),
            'totalConversations' => ChatbotConversation::count(),
            'totalMessages'      => ChatbotMessage::count(),
            'recentUsers'        => User::latest()->take(10)->get(),
        ]);
    }

    public function users(Request $request)
    {
        $users = User::withCount(['chatbots'])
            ->when($request->search, fn ($q) => $q->where('name', 'like', "%{$request->search}%")
                ->orWhere('email', 'like', "%{$request->search}%"))
            ->latest()
            ->paginate(20);

        return view('superadmin.users', compact('users'));
    }

    public function suspend(User $user)
    {
        if ($user->is_admin) {
            return back()->with('error', 'Admin kullanıcılar askıya alınamaz.');
        }
        $user->update(['is_suspended' => ! $user->is_suspended]);
        $msg = $user->is_suspended ? 'Kullanıcı askıya alındı.' : 'Kullanıcı aktifleştirildi.';
        return back()->with('success', $msg);
    }

    public function setPlan(Request $request, User $user)
    {
        $request->validate(['plan' => 'required|in:free,starter,pro,enterprise']);
        $user->update(['plan' => $request->plan]);
        return back()->with('success', 'Plan güncellendi.');
    }

    public function setLimits(Request $request, User $user)
    {
        $request->validate([
            'max_bots'           => 'required|integer|min:0|max:999',
            'allowed_channels'   => 'nullable|array',
            'allowed_channels.*' => 'in:widget,telegram,whatsapp',
        ]);

        $channels = $request->input('allowed_channels', []);
        if (! in_array('widget', $channels)) {
            array_unshift($channels, 'widget');
        }

        $user->update([
            'max_bots'         => $request->max_bots,
            'allowed_channels' => $channels,
        ]);

        return back()->with('success', "{$user->name} için limitler güncellendi.");
    }

    public function editUser(User $user)
    {
        $chatbots = $user->chatbots()->withCount('conversations')->latest()->get();
        return view('superadmin.edit-user', compact('user', 'chatbots'));
    }

    public function updateUser(Request $request, User $user)
    {
        $data = $request->validate([
            'name'             => 'required|string|max:255',
            'email'            => 'required|email|unique:users,email,' . $user->id,
            'password'         => 'nullable|string|min:8',
            'max_bots'         => 'required|integer|min:0|max:999',
            'allowed_channels' => 'nullable|array',
            'allowed_channels.*' => 'in:widget,telegram,whatsapp',
            'is_suspended'     => 'nullable|boolean',
        ]);

        $channels = $data['allowed_channels'] ?? [];
        if (! in_array('widget', $channels)) {
            array_unshift($channels, 'widget');
        }

        $update = [
            'name'             => $data['name'],
            'email'            => $data['email'],
            'max_bots'         => $data['max_bots'],
            'allowed_channels' => $channels,
            'is_suspended'     => $request->boolean('is_suspended'),
        ];

        if (! empty($data['password'])) {
            $update['password'] = bcrypt($data['password']);
        }

        $user->update($update);

        return back()->with('success', 'Kullanıcı güncellendi.');
    }

    public function createUser()
    {
        return view('superadmin.create-user');
    }

    public function storeUser(Request $request)
    {
        $data = $request->validate([
            'name'             => 'required|string|max:255',
            'email'            => 'required|email|unique:users,email',
            'password'         => 'required|string|min:8',
            'max_bots'         => 'required|integer|min:1|max:999',
            'allowed_channels' => 'nullable|array',
            'allowed_channels.*' => 'in:widget,telegram,whatsapp',
        ]);

        $channels = $data['allowed_channels'] ?? [];
        if (! in_array('widget', $channels)) {
            array_unshift($channels, 'widget');
        }

        $user = User::create([
            'name'              => $data['name'],
            'email'             => $data['email'],
            'password'          => bcrypt($data['password']),
            'max_bots'          => $data['max_bots'],
            'allowed_channels'  => $channels,
            'email_verified_at' => now(),
        ]);

        return redirect()->route('superadmin.users')
            ->with('success', "Kullanıcı oluşturuldu: {$user->email}");
    }
}
