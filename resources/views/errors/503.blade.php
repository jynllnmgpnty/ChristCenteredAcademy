@extends('errors.layout')

@section('title', '503 – Under Maintenance | Christ-Centered Academy of Lipa City Inc.')
@section('code', '503')
@section('face', '🚧')
@section('heading', 'Under Maintenance!')

@section('message')
  {{ (isset($exception) && !empty($exception->getMessage()) && $exception->getMessage() !== 'Service Unavailable') ? $exception->getMessage() : "Our system is currently resting or taking an upgrade. We'll be right back!" }}
@endsection

@section('tip', '🛠️ Please check back with us soon.')

@section('actions')
  <a class="btn primary" href="javascript:location.reload()">🔄 Try Again</a>
  <a class="btn alt" href="{{ url('/') }}">🏠 Go Home</a>
@endsection
