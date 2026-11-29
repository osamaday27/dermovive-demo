<?php

namespace App\Livewire\Auth;

use App\Models\LoginHistory;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.guest')]
class Login extends Component
{
    public string $username = '';

    public string $password = '';

    public bool $remember = false;

    public function login()
    {
        $this->validate(['username' => 'required|string', 'password' => 'required|string']);

        $key = 'login:'.Str::lower($this->username).'|'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('username', __('Too many attempts. Try again in :seconds seconds.', ['seconds' => RateLimiter::availableIn($key)]));

            return null;
        }

        $field = filter_var($this->username, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        if (! Auth::attempt([$field => $this->username, 'password' => $this->password, 'is_active' => true], $this->remember)) {
            RateLimiter::hit($key, 60);
            $this->addError('username', __('These credentials do not match our records.'));

            return null;
        }

        RateLimiter::clear($key);
        session()->regenerate();
        /** @var User $user */
        $user = Auth::user();
        $user->forceFill(['last_login_at' => now()])->save();
        LoginHistory::query()->create([
            'user_id' => $user->id,
            'ip' => request()->ip(),
            'user_agent' => Str::limit((string) request()->userAgent(), 250, ''),
            'logged_in_at' => now(),
        ]);
        if ($user->locale) {
            session(['locale' => $user->locale]);
        }

        $home = $user->hasPermission('dashboard.view') ? route('dashboard')
            : ($user->hasPermission('sales.create') ? route('pos') : route('products.index'));

        return redirect()->intended($home);
    }

    public function render()
    {
        return view('livewire.auth.login');
    }
}
