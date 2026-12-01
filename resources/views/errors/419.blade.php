@extends('errors.layout')

@section('title', '419 – Page Expired | Christ-Centered Academy of Lipa City Inc.')
@section('code', '419')
@section('face', '⌛')
@section('heading', 'Session Expired!')

@section('message')
  {{ (isset($exception) && !empty($exception->getMessage()) && $exception->getMessage() !== 'Page Expired') ? $exception->getMessage() : 'Your session has expired or timed out. Please refresh or log in again to continue.' }}
@endsection

@section('tip', '🔄 Refreshing the page will give you a fresh session.')

@section('actions')
  <a class="btn primary" href="{{ route('login') }}">🔑 Log In</a>
  <a class="btn alt" href="javascript:location.reload()">🔄 Refresh</a>
@endsection
