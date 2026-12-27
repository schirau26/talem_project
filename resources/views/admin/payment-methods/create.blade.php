@extends('layouts.admin')

@section('title', 'New payment method')

@section('content')
    <h1 class="mb-6 font-display text-2xl font-bold">New payment method</h1>
    <form method="POST" action="{{ route('admin.payment-methods.store') }}" class="ui-panel">
        @csrf
        @include('admin.payment-methods._form')
        <div class="mt-6 flex gap-3">
            <button type="submit" class="ui-btn-primary">Create payment method</button>
            <a href="{{ route('admin.payment-methods.index') }}" class="ui-btn-secondary">Cancel</a>
        </div>
    </form>
@endsection
