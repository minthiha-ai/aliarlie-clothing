<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Exceptions\CheckoutException;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\DeliveryInfo;
use App\Models\Order;
use App\Models\Stock;
use App\Models\Township;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function __construct(private readonly OrderNotifier $notifier) {}

    /**
     * @param  array<string, mixed>  $data  Validated checkout input.
     * @param  Collection<string, array<string, mixed>>  $cartItems
     *
     * @throws CheckoutException
     */
    public function place(Customer $customer, array $data, Collection $cartItems, ?string $paymentProof): Order
    {
        return DB::transaction(function () use ($customer, $data, $cartItems, $paymentProof): Order {
            $this->lockAndCheckStock($cartItems);

            $township = Township::query()->with('stateRegion')->findOrFail($data['billing_township_id']);
            $isOnlinePayment = $data['payment_method'] === 'online_payment';

            $order = Order::create([
                'customer_id' => $customer->id,
                'contact_email' => $data['billing_email'],
                'state_region_id' => $data['billing_state_region_id'],
                'township_id' => $township->id,
                'delivery_fees' => DeliveryInfo::query()
                    ->where('township_id', $township->id)
                    ->value('delivery_fees') ?? 0,
                'order_code' => Order::generateCode(),
                'payment_id' => $isOnlinePayment ? $data['payment_id'] : null,
                'payment_proof_photo' => $isOnlinePayment ? $paymentProof : null,
                'payment_method' => $data['payment_method'],
                'total_amount' => 0,
                'status' => 'pending',
                'notes' => $data['order_notes'] ?? null,
            ]);

            $this->saveAddresses($order, $customer, $data, $township);

            // OrderItem's model events decrement stock and recalculate the order total.
            foreach ($cartItems as $item) {
                $order->items()->create([
                    'product_variant_id' => $item['variant_id'],
                    'price' => $item['price'],
                    'quantity' => $item['quantity'],
                ]);
            }

            $order->refresh();
            $this->notifier->placed($order);

            return $order;
        });
    }

    /**
     * @throws CheckoutException When the shop has already started on the order.
     */
    public function cancelForCustomer(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! $order->canBeCancelledByCustomer()) {
                throw new CheckoutException('This order can no longer be cancelled online. Please contact us.');
            }

            $order->update(['status' => OrderStatus::Cancelled->value]);
            $this->notifier->cancelledByCustomer($order);
        });
    }

    /**
     * Rows are locked in a fixed order so concurrent checkouts cannot oversell or deadlock.
     */
    private function lockAndCheckStock(Collection $cartItems): void
    {
        $stocks = Stock::query()
            ->whereIn('product_variant_id', $cartItems->pluck('variant_id'))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('product_variant_id');

        foreach ($cartItems as $item) {
            $available = $stocks->get($item['variant_id'])?->quantity ?? 0;

            if ($item['quantity'] < 1 || $available < $item['quantity']) {
                throw new CheckoutException("Sorry, {$item['name']} ({$item['variant']}) no longer has enough stock.");
            }
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function saveAddresses(Order $order, Customer $customer, array $data, Township $township): void
    {
        $billing = [
            'receiver_name' => trim($data['billing_first_name'].' '.$data['billing_last_name']),
            'phone' => $data['billing_phone'],
            'address_line1' => $data['billing_address_line1'],
            'address_line2' => $data['billing_address_line2'] ?? null,
            'township' => $township->name,
            'city' => $township->stateRegion?->name ?? '',
            'postal_code' => $data['billing_postal_code'] ?? null,
            'country' => $data['billing_country'],
        ];

        $shipping = empty($data['ship_to_different']) ? $billing : [
            'receiver_name' => trim($data['shipping_first_name'].' '.$data['shipping_last_name']),
            'phone' => $data['shipping_phone'],
            'address_line1' => $data['shipping_address_line1'],
            'address_line2' => $data['shipping_address_line2'] ?? null,
            'township' => $data['shipping_township'],
            'city' => $data['shipping_city'],
            'postal_code' => $data['shipping_postal_code'] ?? null,
            'country' => $data['shipping_country'] ?? $data['billing_country'],
        ];

        $order->addresses()->create([...$billing, 'type' => 'billing']);
        $order->addresses()->create([...$shipping, 'type' => 'shipping']);

        CustomerAddress::firstOrCreate(
            [
                'customer_id' => $customer->id,
                'receiver_name' => $billing['receiver_name'],
                'phone' => $billing['phone'],
                'address' => $billing['address_line1'],
                'state_region_id' => $data['billing_state_region_id'],
                'township_id' => $township->id,
            ],
            [
                'township' => $billing['township'],
                'city' => $billing['city'],
            ]
        );
    }
}
