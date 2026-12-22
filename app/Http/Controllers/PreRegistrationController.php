<?php

namespace App\Http\Controllers;

use App\Actions\Fortify\CreateNewUser;
use App\Enums\UserRole;
use App\Models\PlatformSetting;
use App\Models\User;
use Closure;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PreRegistrationController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (PlatformSetting::isLaunched()) {
            return view('pages::auth.register');
        }

        return redirect()->route('home');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'name' => trim((string) $request->input('name')),
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);

        if (PlatformSetting::isLaunched()) {
            return $this->registerLaunchedUser($request);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'bail',
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email'),
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (User::withTrashed()->whereRaw('LOWER(email) = ?', [Str::lower((string) $value)])->exists()) {
                        $fail('This email address is already registered.');
                    }
                },
            ],
        ], [
            'name.required' => 'Please enter your full name.',
            'email.required' => 'Please enter your email address.',
            'email.email' => 'Please enter a valid email address.',
            'email.unique' => 'This email address is already registered.',
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => null,
            'role' => UserRole::Customer,
        ]);

        return redirect()
            ->route('home')
            ->with('success', 'Thank you for signing up! You are on the list and we will email you as soon as we launch.');
    }

    private function registerLaunchedUser(Request $request): RedirectResponse
    {
        $user = app(CreateNewUser::class)->create($request->all());

        event(new Registered($user));

        Auth::login($user);

        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }
}
