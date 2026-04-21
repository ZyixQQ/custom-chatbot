<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

class ChatbotController extends Controller
{
    public function index()    { return redirect()->route('admin.dashboard'); }
    public function create()   { abort(501); }
    public function store()    { abort(501); }
    public function show()     { abort(501); }
    public function edit()     { abort(501); }
    public function update()   { abort(501); }
    public function destroy()  { abort(501); }
}
