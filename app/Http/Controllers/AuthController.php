<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\Movie;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Featured movies shown on the auth showcase panel.
     *
     * @return Collection<int, Movie>
     */
    private function featuredMovies()
    {
        return Movie::where('status', 'now_showing')
            ->orderByDesc('release_date')
            ->limit(6)
            ->get(['id', 'title', 'rating', 'poster_url', 'duration_minutes']);
    }

    /**
     * Show the registration form.
     */
    public function showRegister(): View
    {
        return view('auth.register', ['featuredMovies' => $this->featuredMovies()]);
    }

    /**
     * Show the login form.
     */
    public function showLogin(): View
    {
        return view('auth.login', ['featuredMovies' => $this->featuredMovies()]);
    }

    /**
     * Handle a registration request.
     */
    public function register(RegisterRequest $request): RedirectResponse
    {
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'password' => $request->password,
            'role' => 'customer',
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('home'))
            ->with('status', 'Akun berhasil dibuat. Selamat datang, '.$user->name.'!');
    }

    /**
     * Handle an authentication attempt.
     */
    public function login(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->only('email', 'password');

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withInput($request->except('password'))
                ->withErrors(['email' => 'Email atau password salah.']);
        }

        $request->session()->regenerate();

        return $this->redirectForRole();
    }

    /**
     * Destroy an authenticated session.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /**
     * Redirect the authenticated user based on role.
     */
    private function redirectForRole(): RedirectResponse
    {
        if (Auth::user()?->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        if (Auth::user()?->isFnbStaff()) {
            return redirect()->route('fnb.dashboard');
        }

        return redirect()->route('home');
    }
}
