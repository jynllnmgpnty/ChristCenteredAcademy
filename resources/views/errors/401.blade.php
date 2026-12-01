@extends('errors.layout')

@section('title', '401 – Authorization Required | Christ-Centered Academy of Lipa City Inc.')
@section('code', '401')
@section('face', '🔑')
@section('heading', 'Magic Key Needed!')

@section('message')
  {{ (isset($exception) && !empty($exception->getMessage())) ? $exception->getMessage() : 'This door is locked. Please log in with your account to come in.' }}
@endsection

@section('tip', '🔐 Ask your teacher or parent if you forgot your password.')

@section('actions')
  <a class="btn primary" href="{{ route('login') }}">🔑 Log In</a>
  <a class="btn alt" href="{{ url('/') }}">🏠 Go Home</a>
@endsection
