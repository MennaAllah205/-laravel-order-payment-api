<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\UpdateOrderRequest;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Order::with(['items', 'user'])->where('user_id', auth('api')->id());

        if ($request->has('status')) {
            $query->where('status', $request->input('status'));
        }

        $orders = $query->orderByDesc('created_at')->paginate($request->input('per_page', 15));

        return response()->json($orders);
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $data = $request->validated();
        $items = $data['items'];
        unset($data['items']);

        $total = 0;
        foreach ($items as $item) {
            $total += $item['quantity'] * $item['price'];
        }

        $order = DB::transaction(function () use ($data, $items, $total) {
            $order = Order::create([
                'user_id' => auth('api')->id(),
                'customer_name' => $data['customer_name'],
                'customer_email' => $data['customer_email'],
                'customer_phone' => $data['customer_phone'] ?? null,
                'shipping_address' => $data['shipping_address'] ?? null,
                'total' => $total,
                'status' => Order::STATUS_PENDING,
            ]);

            foreach ($items as $item) {
                $subtotal = $item['quantity'] * $item['price'];
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_name' => $item['product_name'],
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                    'subtotal' => $subtotal,
                ]);
            }

            return $order->load('items');
        });

        return response()->json($order, 201);
    }

    public function show(Order $order): JsonResponse
    {
        $this->authorizeOrder($order);
        $order->load('items', 'payments');
        return response()->json($order);
    }

    public function update(UpdateOrderRequest $request, Order $order): JsonResponse
    {
        $this->authorizeOrder($order);
        $data = $request->validated();

        if (isset($data['items'])) {
            $total = 0;
            foreach ($data['items'] as $item) {
                $total += $item['quantity'] * $item['price'];
            }
            $data['total'] = $total;
        }

        $order = DB::transaction(function () use ($order, $data) {
            $fillable = array_intersect_key($data, array_flip((new Order())->getFillable()));
            $order->update($fillable);

            if (isset($data['items'])) {
                $order->items()->delete();
                foreach ($data['items'] as $item) {
                    $subtotal = $item['quantity'] * $item['price'];
                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_name' => $item['product_name'],
                        'quantity' => $item['quantity'],
                        'price' => $item['price'],
                        'subtotal' => $subtotal,
                    ]);
                }
            }

            return $order->fresh(['items']);
        });

        return response()->json($order);
    }

    public function destroy(Order $order): JsonResponse
    {
        $this->authorizeOrder($order);

        if ($order->hasPayments()) {
            return response()->json([
                'message' => 'Cannot delete order that has associated payments.',
            ], 422);
        }

        $order->delete();
        return response()->json(null, 204);
    }

    private function authorizeOrder(Order $order): void
    {
        if ($order->user_id !== auth('api')->id()) {
            abort(403, 'Unauthorized to access this order.');
        }
    }
}
