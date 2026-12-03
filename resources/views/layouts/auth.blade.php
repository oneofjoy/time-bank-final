<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>{{ $title }} | TimeBank</title>
    <link rel="icon" href="{{ asset('landing/Assets/Logo/favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('landing/css/site.css') }}">
    <script src="{{ asset('landing/Shared/Shader/webgl-background.js') }}" defer></script>
    <script src="{{ asset('landing/Pages/Auth/auth-fluid.js') }}" defer></script>
    @vite('resources/js/auth.js')
  </head>
  <body @class(['auth-page', 'auth-page--register' => $registration ?? false])>
    <a class="skip-link" href="#main-content">Skip to content</a>
    <div aria-hidden="true" class="auth-backdrop">
      <canvas class="auth-fluid" hidden></canvas>
    </div>

    <header class="site-container auth-header">
      <a aria-label="TimeBank home" @class(['wordmark', 'auth-wordmark' => $registration ?? false]) href="{{ route('home') }}#hero">
        @if ($registration ?? false)
          <img alt="TimeBank" height="1254" src="{{ asset('landing/Assets/Logo/timebank-logomark.png') }}" width="1254">
        @else
          <img alt="TimeBank" height="724" src="{{ asset('landing/Assets/Logo/timebank-wordmark-color.png') }}" width="2172">
        @endif
      </a>
      <a class="auth-home label" href="{{ route('home') }}#hero"><span aria-hidden="true">←</span> Back to home</a>
    </header>

    <main class="auth-content" id="main-content" tabindex="-1">
      <section aria-labelledby="auth-title" class="auth-panel">
        <h1 class="headline-2" id="auth-title">{{ $heading }}</h1>
        @isset($description)
          <p class="auth-description bodycopy-small">{{ $description }}</p>
        @endisset
        @if ($errors->any())
          <p class="auth-feedback auth-feedback--error bodycopy-small" role="alert" tabindex="-1" data-auth-errors>
            {{ $errors->first('registration') ?: 'Check the highlighted fields.' }}
          </p>
        @endif
        @if (session('status'))
          <p class="auth-feedback bodycopy-small" role="status">{{ session('status') }}</p>
        @endif

        @yield('content')
      </section>
    </main>
  </body>
</html>
