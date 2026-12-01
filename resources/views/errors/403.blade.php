@extends('errors.layout')

@section('title', '403 – Forbidden | Christ-Centered Academy of Lipa City Inc.')
@section('code', '403')
@section('face', '✋')
@section('heading', 'Stop! Grown-Ups Only')

@section('message')
  @php
    $customMsg = (isset($exception) && !empty($exception->getMessage())) ? $exception->getMessage() : null;
    $isDefaultLaravel = $customMsg && (str_starts_with($customMsg, 'This action is unauthorized') || $customMsg === 'Forbidden');
  @endphp
  {{ ($customMsg && !$isDefaultLaravel) ? $customMsg : "You're not allowed to open this page. It's a private area." }}
@endsection

@section('tip', '🙋 Think this is a mistake? Tell your teacher or the school admin.')

@section('actions')
  <a class="btn primary" href="{{ url('/') }}">🏠 Go Home</a>
  <a class="btn alt" href="javascript:history.back()">⬅️ Go Back</a>
@endsection
