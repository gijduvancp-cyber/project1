@extends('pos.layout')
@section('title','Kassaga kirish')
@section('content')
<section class="panel narrow">
<h1>Kassaga kirish</h1>
<form action="{{ route('pos.login') }}" method="post">@csrf
<label>Ish elektron pochtasi <input type="email" name="email" value="{{ old('email') }}" required autocomplete="username"></label>
<label>Parol <input type="password" name="password" required autocomplete="current-password"></label>
<button type="submit">Kirish</button>
</form>
</section>
@endsection
