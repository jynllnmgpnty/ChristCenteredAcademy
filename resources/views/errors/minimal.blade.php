@extends('errors.layout')

@section('title')
  @yield('code', '404') – @yield('message', 'Error') | Christ-Centered Academy of Lipa City Inc.
@endsection

@section('code')
  @yield('code', '404')
@endsection

@section('face')
  @php
    $c = (string) ($__env->yieldContent('code') ?: '404');
    $emoji = match($c) {
      '400' => '🤔',
      '401' => '🔑',
      '403' => '✋',
      '404' => '🔍',
      '419' => '⌛',
      '429' => '🚦',
      '500' => '🛠️',
      '503' => '🚧',
      default => '🏫'
    };
  @endphp
  {{ $emoji }}
@endsection

@section('heading')
  @php
    $c = (string) ($__env->yieldContent('code') ?: '404');
    $h = match($c) {
      '400' => 'Oops! Bad Request',
      '401' => 'Magic Key Needed!',
      '403' => 'Stop! Grown-Ups Only',
      '404' => 'Where Did It Go?',
      '419' => 'Session Expired!',
      '429' => 'Hold Your Horses!',
      '500' => 'Uh-oh! Our Computer Is Tired',
      '503' => 'Under Maintenance!',
      default => 'Something Went Wrong'
    };
  @endphp
  {{ $h }}
@endsection

@section('message')
  @yield('message', 'We could not complete your request. Please try again!')
@endsection

@section('tip', '🧭 Let\'s head back to the main academy page.')

@section('actions')
  <a class="btn primary" href="{{ url('/') }}">🏠 Go Home</a>
  <a class="btn alt" href="javascript:history.back()">⬅️ Go Back</a>
@endsection
