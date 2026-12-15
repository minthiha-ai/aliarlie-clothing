<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HintsAtMailDriver;
use App\Http\Requests\CustomerAddressRequest;
use App\Http\Requests\CustomerProfileRequest;
use App\Models\Banner;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\StateRegion;
use App\Models\Township;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Account pages for a logged-in customer. Every route uses the auth:customer middleware.
 */
class CustomerAccountController extends Controller
{
    use HintsAtMailDriver;

    public function updateProfile(CustomerProfileRequest $request): RedirectResponse
    {
        /** @var Customer $customer */
        $customer = Auth::guard('customer')->user();

        $data = $request->validated();
        $email = $data['email'] ?? null;
        $emailChanged = $email !== $customer->email;

        $customer->fill([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'email' => $email,
        ]);

        if (! empty($data['password'])) {
            $customer->password = $data['password'];
        }

        if ($emailChanged) {
            $customer->email_verified_at = null;
        }

        $customer->save();

        if ($emailChanged && $customer->email) {
            try {
                $customer->sendEmailVerificationNotification();
            } catch (\Throwable $e) {
                report($e);

                return back()
                    ->with('success', 'Profile updated successfully.')
                    ->with('error', 'We could not send the verification email. Please try resending it in a moment.');
            }
        }

        $redirect = back()->with('success', 'Profile updated successfully.');

        if ($emailChanged && $customer->email) {
            return $this->withMailDriverHint($redirect);
        }

        return $redirect;
    }

    public function storeAddress(CustomerAddressRequest $request): RedirectResponse
    {
        $customer = Auth::guard('customer')->user();

        $data = $request->validated();

        $township = Township::with('stateRegion')->find($data['township_id']);
        $stateRegion = $township?->stateRegion;

        CustomerAddress::create([
            'customer_id' => $customer->id,
            'receiver_name' => $data['receiver_name'],
            'phone' => $data['phone'],
            'address' => $data['address'],
            'state_region_id' => $data['state_region_id'],
            'township_id' => $data['township_id'],
            'township' => $township?->name ?? '',
            'city' => $stateRegion?->name ?? '',
        ]);

        return back()->with('success', 'Address added successfully.');
    }

    public function ordersIndex(): View
    {
        /** @var Customer $customer */
        $customer = Auth::guard('customer')->user();

        $orders = $customer->orders()
            ->with(['items.productVariant.product'])
            ->latest()
            ->get();

        return view('shop.orders.index', [
            'orders' => $orders,
            'banner' => Banner::forPage('account'),
        ]);
    }

    public function orderShow(int $orderId): View
    {
        /** @var Customer $customer */
        $customer = Auth::guard('customer')->user();

        $order = $customer->orders()
            ->with(['items.productVariant.product', 'addresses'])
            ->findOrFail($orderId);

        return view('shop.orders.show', [
            'order' => $order,
            'banner' => Banner::forPage('account'),
        ]);
    }

    public function addresses(): View
    {
        /** @var Customer $customer */
        $customer = Auth::guard('customer')->user();

        $addresses = $customer->addresses()->with(['stateRegion', 'townshipRelation'])->latest()->get();

        $stateRegions = StateRegion::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name']);

        return view('shop.account.addresses', [
            'customer' => $customer,
            'addresses' => $addresses,
            'banner' => Banner::forPage('account'),
            'stateRegions' => $stateRegions,
        ]);
    }

    public function townships(Request $request): JsonResponse
    {
        $stateRegionId = $request->integer('state_region_id');

        $townships = Township::query()
            ->with('deliveryInfo')
            ->where('state_region_id', $stateRegionId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn (Township $t) => [
                'id' => $t->id,
                'name' => $t->name,
                // Null means no fee has been set for this township yet.
                'delivery_fees' => $t->deliveryInfo ? (float) $t->deliveryInfo->delivery_fees : null,
            ]);

        return response()->json($townships);
    }

    public function payments(): View
    {
        return $this->accountPage('payments');
    }

    public function returns(): View
    {
        return $this->accountPage('returns');
    }

    public function cancellations(): View
    {
        return $this->accountPage('cancellations');
    }

    public function reviews(): View
    {
        return $this->accountPage('reviews');
    }

    private function accountPage(string $page): View
    {
        return view("shop.account.{$page}", [
            'customer' => Auth::guard('customer')->user(),
            'banner' => Banner::forPage('account'),
        ]);
    }
}
