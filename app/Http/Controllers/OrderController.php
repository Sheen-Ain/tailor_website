<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Support\Page;
use App\Support\Phone;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    private const FORWARD = ['received' => 'cut', 'cut' => 'stitching', 'stitching' => 'ready'];

    private const BACKWARD = ['cut' => 'received', 'stitching' => 'cut', 'ready' => 'stitching'];

    public function index(Request $request): Response|View
    {
        $tab = in_array($request->query('tab'), ['delivered', 'all'], true) ? $request->query('tab') : 'active';

        $query = $tab === 'delivered'
            ? Order::with('customer', 'items')->where('status', 'delivered')->latest('delivered_at')->limit(200)
            : Order::with('customer', 'items')->workFilter((string) $request->query('filter', 'all'))->orderBy('delivery_date')->orderBy('id');

        if ($tab === 'all') {
            $query = Order::with('customer', 'items')->latest('id');
        }
        return $this->listing($request, $query, 'orders', $tab);
    }

    public function ready(Request $request): Response|View
    {
        $query = Order::with('customer', 'items')->where('status', 'ready')->orderBy('delivery_date')->orderBy('id');

        return $this->listing($request, $query, 'ready', 'active');
    }

    public function owes(Request $request): Response|View
    {
        $query = Order::with('customer', 'items')
            ->owed()
            ->orderBy('delivered_at');

        return $this->listing($request, $query, 'owes', 'active');
    }

    public function create(Request $request): Response
    {
        return Page::render('modules.orders.create', [
            'customer' => Customer::find($request->query('customer')),
            'editOrder' => null,
        ]);
    }

    public function edit(Order $order): Response
    {
        abort_if($order->status === 'delivered', 404);

        return Page::render('modules.orders.create', [
            'customer' => $order->customer,
            'editOrder' => $order->load('items'),
        ]);
    }

    public function customers(Request $request): View
    {
        return view('modules.orders._customer_rows', [
            'customers' => Customer::search($request->query('q'))->latest('id')->limit(30)->get(),
        ]);
    }

    public function measurements(Request $request): View
    {
        $customer = Customer::findOrFail($request->query('customer'));

        $garments = array_filter(
            (array) $request->query('items', []),
            fn ($garment) => is_string($garment) && array_key_exists($garment, config('garments.items')),
        );

        $parts = collect($garments)
            ->flatMap(fn ($garment) => config("garments.items.{$garment}.parts"))
            ->unique()
            ->values();

        $saved = $customer->measurements()->whereIn('part', $parts)->get()->keyBy('part');

        return view('modules.orders._measurements', [
            'customer' => $customer,
            'parts' => $parts,
            'saved' => $saved,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.garment' => ['required', 'distinct', Rule::in(array_keys(config('garments.items')))],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'items.*.price' => ['required', 'integer', 'min:0', 'max:1000000'],
            'delivery_date' => ['required', 'date', 'after_or_equal:today'],
            'advance' => ['nullable', 'integer', 'min:0'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'customer_id.required' => __('orders.validation.customer_required'),
            'customer_id.exists' => __('orders.validation.customer_required'),
            'items.required' => __('orders.validation.items_required'),
            'items.array' => __('orders.validation.items_required'),
            'items.min' => __('orders.validation.items_required'),
            'items.*.garment.required' => __('orders.validation.items_required'),
            'items.*.garment.in' => __('orders.validation.items_required'),
            'items.*.garment.distinct' => __('orders.validation.items_required'),
            'items.*.quantity.required' => __('orders.validation.quantity'),
            'items.*.quantity.integer' => __('orders.validation.quantity'),
            'items.*.quantity.min' => __('orders.validation.quantity'),
            'items.*.quantity.max' => __('orders.validation.quantity'),
            'items.*.price.required' => __('orders.validation.price'),
            'items.*.price.integer' => __('orders.validation.price'),
            'items.*.price.min' => __('orders.validation.price'),
            'items.*.price.max' => __('orders.validation.price'),
            'delivery_date.required' => __('orders.validation.date_required'),
            'delivery_date.date' => __('orders.validation.date_required'),
            'delivery_date.after_or_equal' => __('orders.validation.date_past'),
            'advance.integer' => __('orders.validation.advance_invalid'),
            'advance.min' => __('orders.validation.advance_invalid'),
            'note.max' => __('orders.validation.note_max'),
        ]);

        $customer = Customer::findOrFail($data['customer_id']);

        $total = (int) collect($data['items'])->sum(fn ($item) => $item['quantity'] * $item['price']);
        $advance = (int) ($data['advance'] ?? 0);

        if ($advance > $total) {
            throw ValidationException::withMessages([
                'advance' => __('orders.validation.advance_too_much'),
            ]);
        }

        $needed = collect($data['items'])
            ->flatMap(fn ($item) => config("garments.items.{$item['garment']}.parts"))
            ->unique();

        $have = $customer->measurements()->whereIn('part', $needed)->pluck('part');

        if ($needed->diff($have)->isNotEmpty()) {
            throw ValidationException::withMessages([
                'items' => __('orders.validation.measurements_missing'),
            ]);
        }

        $order = DB::transaction(function () use ($customer, $data, $total, $advance) {
            $order = $customer->orders()->create([
                'status' => 'received',
                'delivery_date' => $data['delivery_date'],
                'total' => $total,
                'advance' => $advance,
                'note' => $data['note'] ?? null,
            ]);

            foreach ($data['items'] as $item) {
                $order->items()->create([
                    'garment' => $item['garment'],
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                ]);
            }

            return $order;
        });

        return response()->json([
            'message' => __('orders.saved'),
            'receipt_url' => route('orders.receipt', $order),
        ]);
    }

    public function update(Request $request, Order $order): JsonResponse
    {
        if ($order->status === 'delivered') {
            return response()->json(['message' => __('orders.cannot_edit_delivered')], 422);
        }

        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.garment' => ['required', 'distinct', Rule::in(array_keys(config('garments.items')))],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'items.*.price' => ['required', 'integer', 'min:0', 'max:1000000'],
            'delivery_date' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'items.required' => __('orders.validation.items_required'),
            'items.array' => __('orders.validation.items_required'),
            'items.min' => __('orders.validation.items_required'),
            'items.*.garment.required' => __('orders.validation.items_required'),
            'items.*.garment.in' => __('orders.validation.items_required'),
            'items.*.garment.distinct' => __('orders.validation.items_required'),
            'items.*.quantity.required' => __('orders.validation.quantity'),
            'items.*.quantity.integer' => __('orders.validation.quantity'),
            'items.*.quantity.min' => __('orders.validation.quantity'),
            'items.*.quantity.max' => __('orders.validation.quantity'),
            'items.*.price.required' => __('orders.validation.price'),
            'items.*.price.integer' => __('orders.validation.price'),
            'items.*.price.min' => __('orders.validation.price'),
            'items.*.price.max' => __('orders.validation.price'),
            'delivery_date.required' => __('orders.validation.date_required'),
            'delivery_date.date' => __('orders.validation.date_required'),
            'note.max' => __('orders.validation.note_max'),
        ]);

        $deliveryDate = $data['delivery_date'];

        if ($deliveryDate < today()->toDateString()
            && $deliveryDate !== $order->delivery_date->toDateString()) {
            throw ValidationException::withMessages([
                'delivery_date' => __('orders.validation.date_past'),
            ]);
        }

        $needed = collect($data['items'])
            ->flatMap(fn ($item) => config("garments.items.{$item['garment']}.parts"))
            ->unique();

        $have = $order->customer->measurements()->whereIn('part', $needed)->pluck('part');

        if ($needed->diff($have)->isNotEmpty()) {
            throw ValidationException::withMessages([
                'items' => __('orders.validation.measurements_missing'),
            ]);
        }

        $total = (int) collect($data['items'])->sum(fn ($item) => $item['quantity'] * $item['price']);

        DB::transaction(function () use ($order, $data, $total) {
            $order->update([
                'delivery_date' => $data['delivery_date'],
                'total' => $total,
                'note' => $data['note'] ?? null,
            ]);

            $order->items()->delete();

            foreach ($data['items'] as $item) {
                $order->items()->create([
                    'garment' => $item['garment'],
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                ]);
            }
        });

        return response()->json([
            'message' => __('orders.updated'),
            'receipt_url' => route('orders.receipt', $order),
        ]);
    }

    public function receipt(Order $order): View
    {
        $order->load('customer', 'items');

        $whatsapp = null;
        $number = Phone::whatsapp($order->customer->phone);

        if ($number) {
            $text = __('whatsapp.receipt', [
                'name' => $order->customer->name,
                'number' => $order->receipt_number,
                'total' => number_format($order->total),
                'advance' => number_format($order->advance),
                'balance' => number_format($order->balance),
                'date' => $order->delivery_date->format('d-m-Y'),
            ], 'en');

            $whatsapp = 'https://wa.me/' . $number . '?text=' . rawurlencode($text);
        }

        return view('modules.orders.receipt', [
            'order' => $order,
            'whatsapp' => $whatsapp,
        ]);
    }

    public function advance(Order $order): JsonResponse
    {
        return $this->moveTo($order, self::FORWARD[$order->status] ?? null);
    }

    public function revert(Order $order): JsonResponse
    {
        return $this->moveTo($order, self::BACKWARD[$order->status] ?? null);
    }

    public function payForm(Request $request, Order $order): View
    {
        return view('modules.orders._payment_form', [
            'order' => $order->load('customer'),
            'mode' => $request->query('mode') === 'collect' ? 'collect' : 'deliver',
        ]);
    }

    public function deliver(Request $request, Order $order): JsonResponse
    {
        if ($order->status === 'delivered') {
            return response()->json(['message' => __('orderlist.already_delivered')], 422);
        }

        $received = $this->receivedAmount($request, $order, 0);

        $order->update([
            'status' => 'delivered',
            'delivered_at' => now(),
            'paid_later' => $order->paid_later + $received,
        ]);

        return response()->json(['message' => __('orderlist.delivered')]);
    }

    public function collect(Request $request, Order $order): JsonResponse
    {
        if ($order->status !== 'delivered' || $order->balance <= 0) {
            return response()->json(['message' => __('orderlist.nothing_owed')], 422);
        }

        $received = $this->receivedAmount($request, $order, 1);

        $order->update(['paid_later' => $order->paid_later + $received]);

        return response()->json(['message' => __('orderlist.payment_saved')]);
    }

    public function destroy(Order $order): JsonResponse
    {
        if ($order->status === 'delivered') {
            return response()->json(['message' => __('orderlist.cannot_delete')], 422);
        }

        $order->delete();

        return response()->json(['message' => __('orderlist.order_deleted')]);
    }

    // Shared by Orders, Ready and Owes: applies the search, and returns only the list for live searching
    private function listing(Request $request, Builder $query, string $mode, string $tab): Response|View
    {
        $term = trim((string) $request->query('q', ''));

        $data = [
            'orders' => $query->search($term)->get(),
            'mode' => $mode,
            'tab' => $tab,
            'term' => $term,
            'filter' => in_array($request->query('filter'), ['today', 'late', 'attention'], true) ? $request->query('filter') : 'all',
            'owedTotal' => $mode === 'owes'
                ? (int) Order::owed()->sum(DB::raw('total - advance - paid_later'))
                : 0,
        ];

        if ($request->boolean('list')) {
            return view('modules.orders._list', $data);
        }

        return Page::render('modules.orders.index', $data);
    }

    private function moveTo(Order $order, ?string $status): JsonResponse
    {
        if ($status === null) {
            return response()->json(['message' => __('orderlist.cannot_change')], 422);
        }

        $order->update(['status' => $status]);

        return response()->json([
            'message' => __('orderlist.moved', ['status' => __("orderlist.status.{$status}")]),
        ]);
    }

    private function receivedAmount(Request $request, Order $order, int $min): int
    {
        $max = max(0, $order->balance);

        $data = $request->validate([
            'received' => ['required', 'integer', "min:{$min}", "max:{$max}"],
        ], [
            'received.required' => __('orderlist.validation.received_invalid'),
            'received.integer' => __('orderlist.validation.received_invalid'),
            'received.min' => __('orderlist.validation.received_invalid'),
            'received.max' => __('orderlist.validation.received_too_much'),
        ]);

        return (int) $data['received'];
    }
}
