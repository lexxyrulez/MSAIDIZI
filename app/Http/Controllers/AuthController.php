<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * People sign in with their phone number, which most remember better than an email.
 */
class AuthController extends Controller
{
    public function login(): View
    {
        return view('auth.login');
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $request->merge(['phone' => User::normalisePhone($request->input('phone'))]);
        $credentials = $request->validate(['phone' => ['required', 'string'], 'password' => ['required', 'string']]);

        if (! Auth::attempt($credentials, true)) {
            return back()->withErrors(['phone' => __('The phone number or password is wrong.')])->onlyInput('phone');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function register(Request $request): View
    {
        return view('auth.register', ['role' => $request->query('role') === 'helper' ? 'helper' : 'employer']);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['phone' => User::normalisePhone($request->input('phone'))]);

        $validated = $request->validate([
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'regex:/^0[67]\d{8}$/', Rule::unique('users', 'phone')],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], $this->phoneMessages() + ['phone.unique' => __('This phone number already has an account. Sign in instead.')]);

        $user = User::create($validated);
        Auth::login($user, true);
        $request->session()->regenerate();

        if ($user->isHelper()) {
            return redirect()->route('profile.edit')->with('status', __('Welcome, :name! Now fill in your profile.', ['name' => $user->name]));
        }

        return redirect()->intended(route('home'))->with('status', __('Welcome, :name!', ['name' => $user->name]));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
