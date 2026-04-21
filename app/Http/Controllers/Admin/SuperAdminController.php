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

    public function createUser()
    {
        return view('superadmin.create-user');
    }

    public function storeUser(Request $request)
    {
        $data = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'plan'     => 'required|in:free,starter,pro,enterprise',
        ]);

        $user = User::create([
            'name'              => $data['name'],
            'email'             => $data['email'],
            'password'          => bcrypt($data['password']),
            'plan'              => $data['plan'],
            'email_verified_at' => now(),
        ]);

        return redirect()->route('superadmin.users')
            ->with('success', "Kullanıcı oluşturuldu: {$user->email}");
    }
}
