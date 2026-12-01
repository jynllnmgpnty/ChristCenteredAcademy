@extends('errors.layout')

@section('title', '400 – Bad Request | Christ-Centered Academy of Lipa City Inc.')
@section('code', '400')
@section('face', '🤔')
@section('heading', 'Oops! Bad Request')

@section('message')
  {{ (isset($exception) && !empty($exception->getMessage())) ? $exception->getMessage() : "Hmm, we couldn't understand what you asked for. Let's try again!" }}
@endsection

@section('tip', '💡 Check what you typed, then try once more.')

@section('actions')
  <a class="btn primary" href="{{ url('/') }}">🏠 Go Home</a>
  <a class="btn alt" href="javascript:history.back()">⬅️ Go Back</a>
@endsection
