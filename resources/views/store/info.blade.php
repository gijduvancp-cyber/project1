@extends('store.layout')
@section('title',$content['title'])
@section('content')
<h1>{{ $content['title'] }}</h1>
<p class="description">{{ $content['body'] }}</p>
@endsection
