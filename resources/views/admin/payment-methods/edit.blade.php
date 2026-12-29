@extends('layouts.admin')

@section('title', 'Edit '.$paymentMethod->name)

@section('content')
    <h1 class="mb-6 font-display text-2xl font-bold">Edit {{ $paymentMethod->name }}</h1>
    <form method="POST" action="{{ route('admin.payment-methods.update', $paymentMethod) }}" class="ui-panel">
        @csrf
        @method('PUT')
        @include('admin.payment-methods._form')
        <div class="mt-6 flex gap-3">
            <button type="submit" class="ui-btn-primary">Save changes</button>
            <a href="{{ route('admin.payment-methods.show', $paymentMethod) }}" class="ui-btn-secondary">Cancel</a>
        </div>
    </form>
@endsection
