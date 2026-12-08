@extends('layouts.app')
@section('title', 'Suppliers | Atlantic Management')
@section('content')
<div class="crud-container space-y-5">
    <header class="crud-page-header"><div><p class="eyebrow">Atlantic parties</p><h1>Suppliers</h1><p>Supplier contact information and transaction history are stored in the AOLMS database.</p></div></header>
    @if(session('success'))<div class="crud-alert crud-alert--success" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="crud-alert crud-alert--error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <section class="crud-card p-5"><h2 class="text-xl font-semibold">Add supplier</h2><form class="mt-4 grid gap-3 md:grid-cols-3" method="POST" action="{{ route('business.suppliers.store') }}">@csrf
        <label>Supplier code<input class="form-control" name="supplier_code" required maxlength="32"></label><label>Business name<input class="form-control" name="name" required maxlength="255"></label><label>Contact person<input class="form-control" name="contact_person" maxlength="255"></label>
        <label>Phone<input class="form-control" name="phone" maxlength="64"></label><label>Email<input class="form-control" type="email" name="email" maxlength="255"></label><label>Tax identifier<input class="form-control" name="tax_identifier" maxlength="100"></label>
        <label class="md:col-span-2">Address<input class="form-control" name="address" maxlength="2000"></label><label>Active<input type="checkbox" name="is_active" value="1" checked></label><label class="md:col-span-3">Notes<textarea class="form-control" name="notes" rows="2"></textarea></label><button class="button md:col-span-3">Create supplier</button>
    </form></section>
    <section class="crud-card p-5"><form class="mb-4 flex gap-3" method="GET"><label class="sr-only" for="search">Search suppliers</label><input id="search" class="form-control max-w-md" type="search" name="search" value="{{ request('search') }}"><button class="button-secondary">Search</button></form>
        <div class="crud-table-wrap"><table class="crud-table"><thead><tr><th>Code</th><th>Name</th><th>Contact</th><th>Phone</th><th>Email</th><th>Import orders</th><th>Purchases</th><th>Active</th><th>Save</th></tr></thead><tbody>
        @forelse($records as $supplier)@php($formId='supplier-form-'.$supplier->id)<tr><td><form id="{{ $formId }}" method="POST" action="{{ route('business.suppliers.update',$supplier) }}">@csrf @method('PUT')</form><input form="{{ $formId }}" class="form-control" name="supplier_code" value="{{ $supplier->supplier_code }}" required></td><td><input form="{{ $formId }}" class="form-control" name="name" value="{{ $supplier->name }}" required></td><td><input form="{{ $formId }}" class="form-control" name="contact_person" value="{{ $supplier->contact_person }}"></td><td><input form="{{ $formId }}" class="form-control" name="phone" value="{{ $supplier->phone }}"></td><td><input form="{{ $formId }}" class="form-control" type="email" name="email" value="{{ $supplier->email }}"></td><td>{{ $supplier->import_orders_count }}</td><td>{{ $supplier->purchases_count }}</td><td><input form="{{ $formId }}" type="hidden" name="is_active" value="0"><input form="{{ $formId }}" type="checkbox" name="is_active" value="1" @checked($supplier->is_active)></td><td><button form="{{ $formId }}" class="button-secondary">Save</button></td></tr>@empty<tr><td colspan="9">No suppliers found.</td></tr>@endforelse
        </tbody></table></div>{{ $records->links() }}
    </section>
</div>
@endsection
