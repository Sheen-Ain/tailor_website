<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Support\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CustomerController extends Controller
{
    public function index(): Response
    {
        return Page::render('modules.customers.index', [
            'customers' => Customer::latest('id')->get(),
            'term' => '',
        ]);
    }

    public function search(Request $request): View
    {
        $term = (string) $request->query('q', '');

        return view('modules.customers._rows', [
            'customers' => Customer::search($term)->latest('id')->get(),
            'term' => $term,
        ]);
    }

    public function create(): View
    {
        return view('modules.customers._form');
    }

    public function store(Request $request): JsonResponse
    {
        $customer = Customer::create($this->validated($request));

        return response()->json([
            'message' => __('customers.saved'),
            'customer' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'phone' => $customer->phone,
            ],
        ]);
    }

    public function show(Customer $customer): Response
    {
        $customer->loadCount('orders')->loadSum('orders', 'total')->loadMax('orders', 'created_at');

        return Page::render('modules.customers.show', [
            'customer' => $customer,
            'measurements' => $customer->measurements()->get()->keyBy('part'),
            'orders' => $customer->orders()->with('items')->latest('created_at')->limit(20)->get(),
        ]);
    }

    public function measurementSlip(Customer $customer): View
    {
        return view('modules.customers._measurement_slip', [
            'customer' => $customer,
            'measurements' => $customer->measurements()->get()->keyBy('part'),
        ]);
    }

    public function edit(Customer $customer): View
    {
        return view('modules.customers._form', ['customer' => $customer]);
    }

    public function update(Request $request, Customer $customer): JsonResponse
    {
        $customer->update($this->validated($request));

        return response()->json(['message' => __('customers.updated')]);
    }

    public function destroy(Customer $customer): JsonResponse
    {
        if ($customer->orders()->exists()) {
            return response()->json(['message' => __('customers.has_orders')], 422);
        }

        $customer->delete();

        return response()->json(['message' => __('customers.deleted')]);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'regex:/^[0-9+\s-]{7,20}$/'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'name.required' => __('customers.validation.name_required'),
            'name.max' => __('customers.validation.name_max'),
            'phone.regex' => __('customers.validation.phone_invalid'),
            'note.max' => __('customers.validation.note_max'),
        ]);
    }
}
