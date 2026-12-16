<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Concerns\HintsAtMailDriver;
use App\Http\Controllers\Controller;
use App\Http\Requests\CustomerResetPasswordRequest;
use App\Models\Banner;
use App\Models\Customer;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

use function Illuminate\Support\defer;

class CustomerPasswordController extends Controller
{
    use HintsAtMailDriver;

    public function request(): View
    {
        return view('shop.password.forgot', ['banner' => Banner::forPage('account')]);
    }

    public function email(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'string', 'email', 'max:255']]);

        // The reply and its timing are the same whether or not the account exists.
        defer(function () use ($data): void {
            try {
                Password::broker('customers')->sendResetLink(['email' => $data['email'], 'status' => 'active']);
            } catch (Throwable $exception) {
                report($exception);
            }
        });

        return $this->withMailDriverHint(
            back()->with('success', 'If an account uses that email, we sent it a link to set a new password.')
        );
    }

    public function edit(Request $request, string $token): View
    {
        return view('shop.password.reset', [
            'token' => $token,
            'email' => $request->string('email')->toString(),
            'banner' => Banner::forPage('account'),
        ]);
    }

    public function update(CustomerResetPasswordRequest $request): RedirectResponse
    {
        $status = Password::broker('customers')->reset(
            [...$request->safe()->only(['token', 'email', 'password']), 'status' => 'active'],
            function (Customer $customer, string $password): void {
                $customer->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                    // Opening the emailed link proves the address is theirs.
                    'email_verified_at' => $customer->email_verified_at ?? now(),
                ])->save();

                event(new PasswordReset($customer));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return redirect()->route('shop.password.request')
                ->with('error', 'This link has expired or was already used. Please ask for a new one.');
        }

        return redirect()->route('shop.account')->with('success', 'Your password was changed. Please log in.');
    }
}
