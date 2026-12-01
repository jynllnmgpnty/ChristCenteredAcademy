@extends('errors.layout')

@section('title', '429 – Too Many Requests | Christ-Centered Academy of Lipa City Inc.')
@section('code', '429')
@section('face', '🚦')
@section('heading', 'Hold Your Horses!')

@section('message')
  {{ (isset($exception) && !empty($exception->getMessage()) && $exception->getMessage() !== 'Too Many Requests') ? $exception->getMessage() : "You're clicking or sending requests too fast. Please take a quick breath!" }}
@endsection

@section('tip', '⏱️ Wait a moment, then try again.')

@section('actions')
  <a class="btn primary" href="javascript:location.reload()">🔄 Try Again</a>
  <a class="btn alt" href="{{ url('/') }}">🏠 Go Home</a>
@endsection
