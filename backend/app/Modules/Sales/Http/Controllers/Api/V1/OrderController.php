<?php

namespace App\Modules\Sales\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\Sales\Http\Requests\StoreOrderRequest;
use App\Modules\Sales\Http\Resources\OrderResource;
use App\Modules\Sales\Models\Order;
use App\Modules\Sales\Services\OrderService;
use App\Modules\Sales\Services\ReceiptRenderer;
use Illuminate\Http\Request;
use Spatie\QueryBuilder\QueryBuilder;

class OrderController extends Controller
{
    public function __construct(
        private OrderService $orders,
        private ReceiptRenderer $receipts,
    ) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', Order::class);

        $orders = QueryBuilder::for(Order::class)
            ->allowedFilters(['status', 'outlet_id', 'customer_id', 'register_id', 'channel'])
            ->allowedSorts(['created_at', 'completed_at', 'total'])
            ->allowedIncludes(['items', 'payments', 'customer', 'outlet'])
            ->defaultSort('-created_at')
            ->paginate(min($request->integer('per_page', 25), 200));

        return OrderResource::collection($orders);
    }

    public function show(Order $order)
    {
        $this->authorize('view', $order);
        return new OrderResource($order->load(['items', 'payments', 'refunds', 'customer']));
    }

    public function store(StoreOrderRequest $request)
    {
        $this->authorize('create', Order::class);

        $order = $this->orders->createFromCart(
            $request->user(),
            $request->validated(),
        );

        return (new OrderResource($order->load(['items', 'payments'])))
            ->response()
            ->setStatusCode(201);
    }

    public function void(Order $order, Request $request)
    {
        $this->authorize('void', $order);

        $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $this->orders->void($order, $request->user(), $request->input('reason'));

        return new OrderResource($order->fresh(['items', 'payments']));
    }

    public function receipt(Order $order, Request $request)
    {
        $this->authorize('view', $order);

        $format = $request->query('format', 'pdf'); // pdf | html | email

        return match ($format) {
            'pdf'   => $this->receipts->pdf($order),
            'html'  => response($this->receipts->html($order))->header('Content-Type', 'text/html'),
            'email' => tap(response()->json(['data' => ['queued' => true]]), fn () => $this->receipts->email($order, $request->input('to'))),
            default => abort(400, 'Invalid format.'),
        };
    }
}
