@extends('store.layout')
@section('title', $register ? 'Create account' : 'Sign in')
@section('content')
<h1>{{ $register ? 'Create a customer account' : 'Customer sign in' }}</h1>
<section>
    <form method="post" action="{{ route($register ? 'customer.register' : 'customer.login') }}">
        @csrf
        @if ($register)
            <label>Name <input name="name" autocomplete="name" maxlength="150" value="{{ old('name') }}" required></label>
        @endif
        <label>Phone with country code <input type="tel" name="phone" autocomplete="tel" value="{{ old('phone') }}" placeholder="+998…" required></label>
        <label>Password <input type="password" name="password" autocomplete="{{ $register ? 'new-password' : 'current-password' }}" required></label>
        @if ($register)
            <p>Use at least 12 characters.</p>
            <label>Confirm password <input type="password" name="password_confirmation" autocomplete="new-password" required></label>
        @endif
        <button>{{ $register ? 'Create account' : 'Sign in' }}</button>
    </form>
    <p><a href="{{ route($register ? 'customer.login' : 'customer.register') }}">{{ $register ? 'Already registered? Sign in' : 'Create an account' }}</a></p>
</section>
@endsection
