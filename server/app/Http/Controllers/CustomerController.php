<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $customers = Customer::query()
            ->with('profile')
            ->withCount('exchangeTransactions')
            ->when($request->string('search')->toString(), function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderBy($request->query('sort') === 'name' ? 'name' : 'created_at', $request->query('direction') === 'asc' ? 'asc' : 'desc')
            ->paginate(10)
            ->withQueryString();

        if ($request->is('api/*')) {
            return response()->json($customers);
        }

        return view('customers.index', compact('customers'));
    }

    public function create(): View
    {
        return view('customers.create', ['customer' => new Customer]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $data = $this->validated($request);
        $profile = [
            'national_id' => $data['national_id'] ?? null,
            'date_of_birth' => $data['date_of_birth'] ?? null,
        ];
        unset($data['national_id'], $data['date_of_birth']);

        $customer = DB::transaction(function () use ($data, $profile): Customer {
            $customer = Customer::create($data);
            if ($profile['national_id'] || $profile['date_of_birth']) {
                $customer->profile()->create($profile);
            }

            return $customer;
        });

        if ($request->is('api/*')) {
            return response()->json(['data' => $customer->load('profile')], 201);
        }

        return redirect()->route('customers.index')->with('success', __('ui.customer_created'));
    }

    public function show(Request $request, Customer $customer): View|JsonResponse
    {
        $customer->load('profile');
        $transactions = $customer->exchangeTransactions()
            ->with('user')
            ->latest('transaction_date')
            ->paginate(10);

        if ($request->is('api/*')) {
            return response()->json([
                'data' => $customer,
                'transactions' => $transactions,
            ]);
        }

        return view('customers.show', compact('customer', 'transactions'));
    }

    public function edit(Customer $customer): View
    {
        $customer->load('profile');

        return view('customers.edit', compact('customer'));
    }

    public function update(Request $request, Customer $customer): RedirectResponse|JsonResponse
    {
        $data = $this->validated($request, $customer);
        $profile = [
            'national_id' => $data['national_id'] ?? null,
            'date_of_birth' => $data['date_of_birth'] ?? null,
        ];
        unset($data['national_id'], $data['date_of_birth']);

        DB::transaction(function () use ($customer, $data, $profile): void {
            $customer->update($data);
            if ($profile['national_id'] || $profile['date_of_birth']) {
                $customer->profile()->updateOrCreate([], $profile);
            } else {
                $customer->profile()->delete();
            }
        });

        if ($request->is('api/*')) {
            return response()->json(['data' => $customer->fresh('profile')]);
        }

        return redirect()->route('customers.index')->with('success', __('ui.customer_updated'));
    }

    public function destroy(Request $request, Customer $customer): RedirectResponse|JsonResponse
    {
        abort_if($customer->exchangeTransactions()->exists(), 422, __('ui.customer_has_transactions'));
        $customer->delete();

        if ($request->is('api/*')) {
            return response()->json(status: 204);
        }

        return redirect()->route('customers.index')->with('success', __('ui.customer_deleted'));
    }

    private function validated(Request $request, ?Customer $customer = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:40', Rule::unique('customers', 'phone')->ignore($customer)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('customers', 'email')->ignore($customer)],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'national_id' => ['nullable', 'string', 'max:100', Rule::unique('customer_profiles', 'national_id')->ignore($customer?->profile?->id)],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
        ]);
    }
}
