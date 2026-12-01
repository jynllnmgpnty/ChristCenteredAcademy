<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('title', 'Error | Christ-Centered Academy of Lipa City Inc.')</title>
  <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fredoka:wght@400;500;600;700&display=swap">
  <link rel="stylesheet" href="{{ asset('css/error-pages.css') }}">
  <style>
    @import url("https://fonts.googleapis.com/css2?family=Fredoka:wght@400;500;600;700&display=swap");

    :root {
      --blue: #17358f;
      --blue-light: #3a5fd0;
      --red: #d11010;
      --orange: #ff9f1c;
      --yellow: #ffd60a;
      --ink: #1b2a66;
      --sky: #eaf1ff;
    }

    * { box-sizing: border-box; margin: 0; padding: 0; }

    body {
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      font-family: "Fredoka", "Comic Sans MS", "Trebuchet MS", system-ui, sans-serif;
      color: var(--ink);
      background:
        radial-gradient(circle at 15% 20%, #fff 0 60px, transparent 61px),
        radial-gradient(circle at 20% 22%, #fff 0 45px, transparent 46px),
        radial-gradient(circle at 80% 12%, #fff 0 55px, transparent 56px),
        radial-gradient(circle at 86% 14%, #fff 0 40px, transparent 41px),
        linear-gradient(180deg, #cfe0ff 0%, var(--sky) 55%, #fff7d6 100%);
      overflow-x: hidden;
      position: relative;
    }

    /* floating shapes */
    .shapes { position: fixed; inset: 0; pointer-events: none; z-index: 0; }
    .shapes i {
      position: absolute;
      display: block;
      opacity: .85;
      animation: drift 9s ease-in-out infinite;
    }
    .shapes .c { border-radius: 50%; }
    .shapes .s { border-radius: 6px; transform: rotate(20deg); }
    .shapes .t { width: 0 !important; height: 0 !important; background: none !important;
      border-left: 18px solid transparent; border-right: 18px solid transparent;
      border-bottom: 32px solid var(--orange); }
    @keyframes drift {
      0%, 100% { transform: translateY(0) rotate(0deg); }
      50% { transform: translateY(-24px) rotate(15deg); }
    }

    header, main, footer { position: relative; z-index: 1; }

    header {
      text-align: center;
      padding: 18px 16px 8px;
    }
    header .school {
      display: inline-block;
      background: #fff;
      color: var(--blue);
      font-weight: 700;
      font-size: 1.05rem;
      padding: 8px 22px;
      border: 3px solid var(--blue);
      border-radius: 999px;
      box-shadow: 0 5px 0 var(--blue);
    }
    header .school b { color: var(--red); }

    main {
      flex: 1;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 24px 16px;
    }

    .card {
      width: min(640px, 100%);
      text-align: center;
      background: #fff;
      border: 5px solid var(--blue);
      border-radius: 36px;
      box-shadow: 0 12px 0 var(--blue), 0 30px 50px rgba(23,53,143,.2);
      padding: 34px 28px 38px;
      position: relative;
    }

    .face {
      font-size: 4.2rem;
      line-height: 1;
      display: inline-block;
      animation: wiggle 2.4s ease-in-out infinite;
    }
    @keyframes wiggle {
      0%, 100% { transform: rotate(-8deg) scale(1); }
      50% { transform: rotate(8deg) scale(1.12); }
    }

    .digits { display: flex; justify-content: center; gap: 12px; margin: 14px 0 10px; }
    .digits span {
      width: clamp(72px, 19vw, 108px);
      height: clamp(86px, 23vw, 128px);
      display: grid;
      place-items: center;
      font-size: clamp(3rem, 12vw, 5.2rem);
      font-weight: 700;
      color: #fff;
      border-radius: 26px;
      border: 4px solid var(--ink);
      box-shadow: 0 8px 0 var(--ink);
      animation: bounce 1.8s ease-in-out infinite;
    }
    .digits span:nth-child(1) { background: var(--blue-light); }
    .digits span:nth-child(2) { background: var(--red); animation-delay: .2s; }
    .digits span:nth-child(3) { background: var(--orange); animation-delay: .4s; }
    @keyframes bounce {
      0%, 100% { transform: translateY(0); }
      50% { transform: translateY(-16px); }
    }

    h1 {
      font-size: clamp(1.7rem, 5vw, 2.3rem);
      color: var(--red);
      margin-top: 14px;
    }
    .msg {
      margin: 12px auto 0;
      max-width: 34ch;
      font-size: 1.2rem;
      line-height: 1.5;
      font-weight: 500;
    }
    .tip {
      display: inline-block;
      margin-top: 18px;
      background: var(--yellow);
      border: 3px dashed var(--ink);
      border-radius: 18px;
      padding: 9px 18px;
      font-weight: 600;
      font-size: 1rem;
    }

    .actions { margin-top: 28px; display: flex; flex-wrap: wrap; gap: 14px; justify-content: center; }
    .btn {
      font-family: inherit;
      font-size: 1.1rem;
      font-weight: 700;
      text-decoration: none;
      padding: 13px 30px;
      border-radius: 999px;
      border: 4px solid var(--ink);
      cursor: pointer;
      box-shadow: 0 6px 0 var(--ink);
      transition: transform .1s, box-shadow .1s;
    }
    .btn:hover { transform: translateY(-3px); box-shadow: 0 9px 0 var(--ink); }
    .btn:active { transform: translateY(4px); box-shadow: 0 2px 0 var(--ink); }
    .btn.primary { background: var(--blue); color: #fff; }
    .btn.alt { background: var(--yellow); color: var(--ink); }

    footer {
      text-align: center;
      padding: 14px 12px 22px;
      font-weight: 500;
      font-size: .9rem;
      color: var(--ink);
    }
    footer b { color: var(--red); }

    @media (prefers-reduced-motion: reduce) {
      * { animation: none !important; }
    }
  </style>
  @stack('styles')
</head>
<body>
  <div class="shapes" aria-hidden="true">
    <i class="c" style="left:6%;top:30%;width:34px;height:34px;background:#d11010"></i>
    <i class="s" style="left:14%;top:70%;width:30px;height:30px;background:#ffd60a;animation-delay:1s"></i>
    <i class="t" style="left:88%;top:34%;animation-delay:2s"></i>
    <i class="c" style="left:92%;top:72%;width:44px;height:44px;background:#3a5fd0;animation-delay:.5s"></i>
    <i class="s" style="left:48%;top:6%;width:26px;height:26px;background:#d11010;animation-delay:3s"></i>
    <i class="c" style="left:70%;top:90%;width:28px;height:28px;background:#ffd60a;animation-delay:1.5s"></i>
  </div>

  <header>
    <div class="school">Christ-Centered Academy of <b>Lipa City</b> Inc.</div>
  </header>

  <main>
    <div class="card">
      <div class="face">@yield('face', '🏫')</div>
      @hasSection('digits')
        @yield('digits')
      @else
        <div class="digits">
          @php
            $rawCode = (string) ($__env->yieldContent('code') ?: '404');
            $codeDigits = str_split(substr($rawCode, 0, 3));
          @endphp
          @foreach($codeDigits as $digit)
            <span>{{ $digit }}</span>
          @endforeach
        </div>
      @endif
      <h1>@yield('heading', 'Something Went Wrong')</h1>
      <p class="msg">@yield('message', 'We could not complete your request. Please try again.')</p>
      @hasSection('tip')
        <div class="tip">@yield('tip')</div>
      @endif
      <div class="actions">
        @yield('actions')
      </div>
    </div>
  </main>

  <footer>&copy; <b>Christ-Centered Academy of Lipa City Inc.</b> Since 2012</footer>
</body>
</html>
