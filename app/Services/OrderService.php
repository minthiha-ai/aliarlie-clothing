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
     * @throws CheckoutException When someone else changed the order first.
     */
    public function moveTo(Order $order, OrderStatus $status): void
    {
        DB::transaction(function () use ($order, $status): void {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! $order->canMoveTo($status)) {
                throw new CheckoutException("{$order->order_code} has already changed. It is now {$order->status}.");
            }

            $order->update(['status' => $status->value]);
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
        $address = [
            'receiver_name' => $data['billing_name'],
            'phone' => $data['billing_phone'],
            'address_line1' => $data['billing_address_line1'],
            'township' => $township->name,
            'city' => $township->stateRegion?->name ?? '',
            'country' => 'MM',
        ];

        $order->addresses()->create([...$address, 'type' => 'billing']);
        $order->addresses()->create([...$address, 'type' => 'shipping']);

        CustomerAddress::firstOrCreate(
            [
                'customer_id' => $customer->id,
                'receiver_name' => $address['receiver_name'],
                'phone' => $address['phone'],
                'address' => $address['address_line1'],
                'state_region_id' => $data['billing_state_region_id'],
                'township_id' => $township->id,
            ],
            [
                'township' => $address['township'],
                'city' => $address['city'],
            ]
        );
    }
}
