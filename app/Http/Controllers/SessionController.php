<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Company;
use App\Models\User;
use App\Support\AccountInput;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class SessionController extends Controller
{
    public function create(Request $request, ?Company $company = null)
    {
        $user = $request->user();

        if ($company && $user?->canAccessCompany($company)) {
            return redirect()->route('company.dashboard', $company);
        }

        if (! $company && $user?->role === Role::SuperAdmin) {
            return redirect()->route('platform.companies.index');
        }

        return response()->view('auth.login', compact('company'))->header('Cache-Control', 'no-store');
    }

    public function store(Request $request, ?Company $company = null)
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:40'],
            'password' => ['required', 'string', 'max:72'],
        ]);
        $credentials['username'] = AccountInput::username($credentials['username']);
        $credentials['company_id'] = $company?->id;

        $signedIn = Auth::attemptWhen($credentials, fn (User $user) => $company
            ? $user->canAccessCompany($company)
            : $user->role === Role::SuperAdmin);

        if (! $signedIn) {
            throw ValidationException::withMessages([
                'username' => 'The username or password is incorrect for this sign-in page.',
            ]);
        }

        $request->session()->regenerate();
        $request->session()->forget('url.intended');

        return $company
            ? redirect()->route('company.dashboard', $company)
            : redirect()->route('platform.companies.index');
    }

    public function destroy(Request $request, ?Company $company = null)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $company ? redirect()->route('company.login', $company) : redirect()->route('login');
    }
}
