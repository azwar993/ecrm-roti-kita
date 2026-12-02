<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Prospect;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProspectController extends Controller
{
    public function index(Request $request): View
    {
        $query = Prospect::query()->with('assignedTo:id,name')->latest('id');
        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where(fn (Builder $items) => $items->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"));
        }
        if (in_array($request->query('status'), Prospect::STATUSES, true)) {
            $query->where('status', $request->query('status'));
        }
        if (in_array($request->query('source'), Prospect::SOURCES, true)) {
            $query->where('source', $request->query('source'));
        }

        return view('admin.prospects.index', [
            'prospects' => $query->paginate(12)->withQueryString(), 'search' => $search,
            'filters' => $request->only(['status', 'source']),
            'counts' => ['all' => Prospect::count(), 'new' => Prospect::where('status', 'new')->count(), 'active' => Prospect::whereIn('status', ['contacted', 'interested', 'follow_up'])->count(), 'converted' => Prospect::where('status', 'converted')->count(), 'lost' => Prospect::where('status', 'lost')->count()],
        ]);
    }

    public function create(): View
    {
        return view('admin.prospects.form', ['prospect' => new Prospect, 'admins' => User::where('role', 'admin')->where('is_active', true)->orderBy('name')->get(['id', 'name']), 'customers' => Customer::query()->whereDoesntHave('prospects')->orderBy('full_name')->get(['id', 'full_name', 'contact_email', 'phone'])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $prospect = Prospect::create($this->validatedData($request));

        return redirect()->route('admin.prospects.show', $prospect)->with('success', 'Prospek berhasil ditambahkan.');
    }

    public function show(Prospect $prospect): View
    {
        $prospect->load(['assignedTo:id,name', 'convertedCustomer']);
        $customers = Customer::query()->whereDoesntHave('prospects')->orderBy('full_name')->get(['id', 'full_name', 'contact_email', 'phone']);

        return view('admin.prospects.show', compact('prospect', 'customers'));
    }

    public function edit(Prospect $prospect): View
    {
        return view('admin.prospects.form', ['prospect' => $prospect, 'admins' => User::where('role', 'admin')->where('is_active', true)->orderBy('name')->get(['id', 'name']), 'customers' => Customer::query()->where(fn (Builder $q) => $q->whereDoesntHave('prospects')->orWhereKey($prospect->converted_customer_id))->orderBy('full_name')->get(['id', 'full_name', 'contact_email', 'phone'])]);
    }

    public function update(Request $request, Prospect $prospect): RedirectResponse
    {
        $prospect->update($this->validatedData($request, $prospect));

        return redirect()->route('admin.prospects.show', $prospect)->with('success', 'Prospek berhasil diperbarui.');
    }

    public function convert(Request $request, Prospect $prospect): RedirectResponse
    {
        $data = $request->validate(['customer_id' => ['required', 'integer', Rule::exists('customers', 'id')]]);
        DB::transaction(function () use ($prospect, $data): void {
            $customer = Customer::query()->lockForUpdate()->findOrFail($data['customer_id']);
            abort_if(Customer::where('id', $customer->id)->whereHas('prospects', fn (Builder $q) => $q->whereKeyNot($prospect->id))->exists(), 422, 'Customer sudah terhubung dengan prospek lain.');
            $prospect->update(['converted_customer_id' => $customer->id, 'status' => Prospect::STATUS_CONVERTED]);
        });

        return back()->with('success', 'Prospek berhasil dihubungkan dengan customer terdaftar.');
    }

    private function validatedData(Request $request, ?Prospect $prospect = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'], 'email' => ['nullable', 'email', 'max:255', Rule::unique('prospects', 'email')->ignore($prospect)],
            'phone' => ['nullable', 'string', 'max:30', Rule::unique('prospects', 'phone')->ignore($prospect)], 'source' => ['required', Rule::in(Prospect::SOURCES)],
            'status' => ['required', Rule::in(array_diff(Prospect::STATUSES, [Prospect::STATUS_CONVERTED]))], 'notes' => ['nullable', 'string', 'max:10000'],
            'follow_up_at' => ['nullable', 'date'], 'assigned_to' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'admin')],
        ]);
    }
}
