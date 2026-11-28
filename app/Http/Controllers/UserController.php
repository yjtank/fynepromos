<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('users.index', [
            'users' => User::orderBy('name')->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('users.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'is_admin' => ['boolean'],
        ]);

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'email_verified_at' => now(),
            'is_admin' => $request->boolean('is_admin'),
        ]);

        return to_route('users.index')->with('status', 'Usuário criado com sucesso.');
    }

    public function edit(User $user): View
    {
        return view('users.edit', compact('user'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->getKey())],
            'password' => ['nullable', 'confirmed', Password::defaults()],
            'is_admin' => ['boolean'],
        ]);

        $isAdmin = $request->boolean('is_admin');

        if ($user->is_admin && ! $isAdmin) {
            if ($request->user()->is($user)) {
                return back()->withInput()->withErrors([
                    'is_admin' => 'Você não pode remover seu próprio acesso administrativo.',
                ]);
            }

            if (! User::where('is_admin', true)->where('id', '!=', $user->getKey())->exists()) {
                return back()->withInput()->withErrors([
                    'is_admin' => 'O sistema precisa manter pelo menos um administrador.',
                ]);
            }
        }

        $user->name = $data['name'];

        if ($user->email !== $data['email']) {
            $user->email = $data['email'];
            $user->email_verified_at = null;
        }

        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        $user->is_admin = $isAdmin;
        $user->save();

        return to_route('users.index')->with('status', 'Usuário atualizado com sucesso.');
    }
}
