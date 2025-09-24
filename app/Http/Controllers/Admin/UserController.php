<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index()
    {
        $users = User::whereDoesntHave('roles', function($q) {
            $q->where('name', 'admin');
        })->get();

        return view('admin.users.index', ['users' => $users]);
    }
}
