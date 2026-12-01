@extends('errors.layout')

@section('title', '500 – Internal Server Error | Christ-Centered Academy of Lipa City Inc.')
@section('code', '500')
@section('face', '🛠️')
@section('heading', 'Uh-oh! Our Computer Is Tired')

@section('message', 'Something went wrong on our side. Our helpers are fixing it right now!')

@section('tip', '⏳ Wait a little bit, then try again.')

@section('actions')
  <a class="btn primary" href="javascript:location.reload()">🔄 Try Again</a>
  <a class="btn alt" href="{{ url('/') }}">🏠 Go Home</a>
@endsection
