@extends('errors.layout')

@section('title', '404 – Not Found | Christ-Centered Academy of Lipa City Inc.')
@section('code', '404')
@section('face', '🔍')
@section('heading', 'Where Did It Go?')

@section('message')
  {{ (isset($exception) && !empty($exception->getMessage()) && $exception->getMessage() !== 'Not Found') ? $exception->getMessage() : "We looked high and low, but we can't find this page anywhere!" }}
@endsection

@section('tip', '🧭 Let\'s go back home and explore from there.')

@section('actions')
  <a class="btn primary" href="{{ url('/') }}">🏠 Go Home</a>
  <a class="btn alt" href="javascript:history.back()">⬅️ Go Back</a>
@endsection
