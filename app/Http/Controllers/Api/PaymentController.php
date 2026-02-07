<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePaymentRequest;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Payment\PaymentGatewayFactory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class PaymentController extends Controller
{
    public function __construct(
        private PaymentGatewayFactory $gatewayFactory
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $query = Payment::with('order')
            ->whereHas('order', fn ($q) => $q->where('user_id', auth('api')->id()));

        if ($request->has('status')) {
            $query->where('status', $request->input('status'));
        }

        $payments = $query->orderByDesc('created_at')->paginate($request->input('per_page', 15));

        return response()->json($payments);
    }

    public function byOrder(Order $order): JsonResponse
    {
        if ($order->user_id !== auth('api')->id()) {
            abort(403, 'Unauthorized to access this order.');
        }
        $payments = $order->payments;
        return response()->json(['data' => $payments]);
    }

    public function show(Payment $payment): JsonResponse
    {
        if ($payment->order->user_id !== auth('api')->id()) {
            abort(403, 'Unauthorized to access this payment.');
        }
        $payment->load('order');
        return response()->json($payment);
    }

    public function store(StorePaymentRequest $request): JsonResponse
    {
        $order = Order::findOrFail($request->validated('order_id'));

        if ($order->user_id !== auth('api')->id()) {
            abort(403, 'Unauthorized to process payment for this order.');
        }

        if (!$order->isConfirmed()) {
            return response()->json([
                'message' => 'Payments can only be processed for orders in confirmed status.',
            ], 422);
        }

        $paymentMethod = $request->validated('payment_method');

        try {
            $gateway = $this->gatewayFactory->get($paymentMethod);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'message' => 'Invalid payment method.',
                'available_methods' => $this->gatewayFactory->getRegisteredKeys(),
            ], 422);
        }

        $result = $gateway->process($order, $request->validated());

        $status = $request->validated('status') ?? $result['status'] ?? Payment::STATUS_PENDING;
        if (isset($result['status'])) {
            $status = $result['status'];
        }

        $payment = Payment::create([
            'order_id' => $order->id,
            'payment_id' => $request->validated('payment_id'),
            'payment_method' => $paymentMethod,
            'status' => $status,
            'amount' => $order->total,
            'gateway_response' => $result,
        ]);

        return response()->json($payment->load('order'), 201);
    }
}
