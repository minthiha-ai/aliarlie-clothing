<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Concerns\HintsAtMailDriver;
use App\Http\Controllers\Controller;
use App\Http\Requests\CustomerLoginRequest;
use App\Http\Requests\CustomerRegisterRequest;
use App\Models\Banner;
use App\Models\Customer;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;
use Laravel\Socialite\Two\User as GoogleUser;

class CustomerAuthController extends Controller
{
    use HintsAtMailDriver;

    private const GOOGLE_UNVERIFIED = 'An account with this email already exists. Please login with your password.';

    public function show(): View
    {
        $customer = Auth::guard('customer')->user();
        $orders = collect();
        $addresses = collect();

        if ($customer) {
            $customer = Customer::query()
                ->with('addresses')
                ->find($customer->id);

            $orders = $customer?->orders()
                ->with(['items.productVariant.product.images'])
                ->latest()
                ->limit(5)
                ->get() ?? collect();
            $addresses = $customer?->addresses ?? collect();
        }

        return view('shop.account', [
            'customer' => $customer,
            'orders' => $orders,
            'addresses' => $addresses,
            'banner' => Banner::forPage('account'),
        ]);
    }

    public function login(CustomerLoginRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $login = $data['login'];
        $field = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';
        $remember = $request->boolean('remember');

        if (Auth::guard('customer')->attempt([$field => $login, 'password' => $data['password'], 'status' => 'active'], $remember)) {
            $request->session()->regenerate();

            return redirect()->intended(route('shop.account'))
                ->with('success', 'Welcome back!');
        }

        return back()
            ->withErrors(['login' => 'These credentials do not match our records.'])
            ->withInput($request->only('login', 'remember'));
    }

    public function register(CustomerRegisterRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $customer = Customer::create([
            'name' => $data['register_name'],
            'phone' => $data['register_phone'],
            'email' => $data['register_email'],
            'password' => $data['register_password'],
            'status' => 'active',
        ]);

        Auth::guard('customer')->login($customer);
        $request->session()->regenerate();

        if ($customer->email) {
            try {
                $customer->sendEmailVerificationNotification();
            } catch (\Throwable $e) {
                report($e);

                return redirect()->route('shop.verification.notice')
                    ->with('success', 'Account created.')
                    ->with('error', 'We could not send the verification email. Please try resending it in a moment.');
            }
        }

        $redirect = redirect()->route('shop.verification.notice')
            ->with('success', 'Account created. Please verify your email address.');

        return $this->withMailDriverHint($redirect);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('customer')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')
            ->with('success', 'Logged out successfully.');
    }

    public function googleOneTap(Request $request): JsonResponse
    {
        $data = $request->validate([
            'credential' => ['required', 'string'],
        ]);

        try {
            /** @var AbstractProvider $provider */
            $provider = Socialite::driver('google');
            $provider->stateless();
            $googleUser = $provider->userFromToken($data['credential']);
        } catch (\Throwable $exception) {
            return response()->json(['message' => 'Unable to verify Google credentials.'], 422);
        }

        $customer = $this->resolveCustomerFromGoogle($googleUser);

        if (! $customer) {
            return response()->json(['message' => self::GOOGLE_UNVERIFIED], 422);
        }

        if ($customer->status !== 'active') {
            return response()->json(['message' => 'This account is inactive.'], 403);
        }

        Auth::guard('customer')->login($customer, true);
        $request->session()->regenerate();

        if (! $customer->hasVerifiedEmail() && $customer->email) {
            try {
                $customer->sendEmailVerificationNotification();
            } catch (\Throwable $e) {
                report($e);

                return response()->json([
                    'message' => 'We could not send the verification email. Please try resending it in a moment.',
                    'redirect' => route('shop.verification.notice'),
                ], 422);
            }

            return response()->json([
                'message' => 'Please verify your email address.',
                'redirect' => route('shop.verification.notice'),
            ]);
        }

        return response()->json([
            'message' => 'Signed in with Google.',
            'redirect' => route('shop.account'),
        ]);
    }

    public function redirectToGoogle(): RedirectResponse
    {
        return Socialite::driver('google')
            ->redirect();
    }

    public function handleGoogleCallback(Request $request): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')
                ->user();
        } catch (\Throwable $exception) {
            return redirect()->route('shop.account')
                ->withErrors(['login' => 'Unable to sign in with Google. Please try again.']);
        }

        $customer = $this->resolveCustomerFromGoogle($googleUser);

        if (! $customer) {
            return redirect()->route('shop.account')
                ->withErrors(['login' => self::GOOGLE_UNVERIFIED]);
        }

        if ($customer->status !== 'active') {
            return redirect()->route('shop.account')
                ->withErrors(['login' => 'This account is inactive.']);
        }

        Auth::guard('customer')->login($customer, true);
        $request->session()->regenerate();

        if (! $customer->hasVerifiedEmail() && $customer->email) {
            try {
                $customer->sendEmailVerificationNotification();
            } catch (\Throwable $e) {
                report($e);

                return redirect()->route('shop.verification.notice')
                    ->with('success', 'Please verify your email address.')
                    ->with('error', 'We could not send the verification email. Please try resending it in a moment.');
            }

            return $this->withMailDriverHint(
                redirect()->route('shop.verification.notice')
                    ->with('success', 'Please verify your email address.')
            );
        }

        return redirect()->route('shop.account')
            ->with('success', 'Signed in with Google.');
    }

    public function verificationNotice(): View
    {
        return view('shop.verify-email', [
            'banner' => Banner::forPage('account'),
        ]);
    }

    public function verifyEmail(Request $request, int $id, string $hash): RedirectResponse
    {
        /** @var Customer|null $customer */
        $customer = Auth::guard('customer')->user();

        if (! $customer || $customer->id !== $id) {
            abort(403);
        }

        if (! hash_equals((string) $hash, sha1($customer->getEmailForVerification()))) {
            abort(403);
        }

        if ($customer->hasVerifiedEmail()) {
            return redirect()->route('shop.account');
        }

        if ($customer->markEmailAsVerified()) {
            event(new Verified($customer));
        }

        return redirect()->route('shop.account')
            ->with('success', 'Email verified successfully.');
    }

    public function resendVerification(Request $request): RedirectResponse
    {
        /** @var Customer|null $customer */
        $customer = Auth::guard('customer')->user();

        if (! $customer) {
            return redirect()->route('shop.account');
        }

        if ($customer->hasVerifiedEmail()) {
            return redirect()->route('shop.account')
                ->with('success', 'Your email is already verified.');
        }

        try {
            $customer->sendEmailVerificationNotification();
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'We could not send the verification email. Please try resending it in a moment.');
        }

        $redirect = back()->with('success', 'Verification link sent.');

        return $this->withMailDriverHint($redirect);
    }

    /**
     * @return Customer|null Null when the Google account may not use the matching local account.
     */
    private function resolveCustomerFromGoogle(GoogleUser $googleUser): ?Customer
    {
        $googleId = $googleUser->getId();
        $email = $googleUser->getEmail();
        $avatar = $googleUser->getAvatar();
        $emailVerified = filter_var(data_get($googleUser->user, 'email_verified', false), FILTER_VALIDATE_BOOLEAN);

        $customer = Customer::query()->where('google_id', $googleId)->first();

        if ($customer) {
            $customer->update(['google_avatar' => $avatar ?? $customer->google_avatar]);

            return $customer;
        }

        $customer = $email ? Customer::query()->where('email', $email)->first() : null;

        if (! $customer) {
            return Customer::create([
                'name' => $googleUser->getName() ?: $googleUser->getNickname() ?: 'Google User',
                'email' => $email,
                'phone' => "google-{$googleId}",
                'password' => Str::random(32),
                'status' => 'active',
                'google_id' => $googleId,
                'google_avatar' => $avatar,
                'email_verified_at' => $emailVerified ? now() : null,
            ]);
        }

        // Without Google's confirmation, a matching email does not prove ownership.
        if (! $emailVerified) {
            return null;
        }

        if (! $customer->hasVerifiedEmail()) {
            // Whoever registered this address never proved they own it, so their
            // password, sessions and remember-me cookies must stop working.
            $customer->password = Str::random(32);
            $customer->setRememberToken(Str::random(60));
            $customer->email_verified_at = now();
        }

        $customer->fill([
            'google_id' => $customer->google_id ?: $googleId,
            'google_avatar' => $avatar ?? $customer->google_avatar,
        ])->save();

        return $customer;
    }
}
