{{--
  FILE    : application.blade.php
  PURPOSE : Single SPA shell for the whole app (serves /myapp and /build).
            Vite assets are loaded conditionally: @vite throws a 500 when
            neither the dev server (public/hot) nor a production build
            (public/build/manifest.json) exists. Gate it so the page still
            renders without errors in every state (no build folder, dev
            server running, or production build present).
  ORIGIN  : App source (shared by /myapp and /build routes).
  VERSION : 2.0.0
  CREATED : (template)
  UPDATED : 2026-08-20
--}}
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <link rel="icon" href="{{ asset('favicon.ico') }}" />
  <meta name="robots" content="noindex, nofollow" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate" />
  <meta http-equiv="Pragma" content="no-cache" />
  <meta http-equiv="Expires" content="0" />
  @php
    $appNameMode = env('VITE_APP_NAME_MODE', 'both');
    $appFullName = env('APP_FULL_NAME', config('app.name'));
    $appShortName = env('APP_SHORT_NAME', $appFullName);
    $uiAppName = $appNameMode === 'short' ? $appShortName : $appFullName;

    // Vite asset availability: dev server running (public/hot file) OR
    // production build present (public/assets/manifest.json). Without either,
    // @vite would throw - so it is only emitted when available.
    $viteDevServerRunning = file_exists(public_path('hot'));
    $viteBuildExists = file_exists(public_path('assets/manifest.json'));
    $viteAssetsAvailable = $viteDevServerRunning || $viteBuildExists;

    // Preload the body font so it is ready before first paint - prevents the
    // font-swap (FOUT) text reflow on load. Resolved from the manifest so the
    // hashed filename never needs to be hardcoded. Skipped while the dev
    // server is running: its CSS references the UNhashed source font, so a
    // hashed build asset would sit preloaded but unused (console warning).
    $fontFile = null;
    if ($viteBuildExists && ! $viteDevServerRunning) {
      $manifest = json_decode(file_get_contents(public_path('assets/manifest.json')), true);
      $fontKey = 'resources/fonts/vendor/public-sans/publicsans-v21-normal-latin.woff2';
      $fontFile = $manifest[$fontKey]['file'] ?? null;
    }
  @endphp
  <title>{{ $uiAppName }}</title>
  <meta name="theme-color" content="#7367F0" />
  @if ($fontFile)
    <link
      rel="preload"
      as="font"
      type="font/woff2"
      crossorigin
      href="{{ asset('assets/'.$fontFile) }}"
    />
  @endif
  @if ($viteBuildExists)
    <link rel="manifest" href="{{ url('manifest.webmanifest') }}" />
  @endif
  <link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon-180x180.png') }}" />
  <meta name="mobile-web-app-capable" content="yes" />
  <meta name="apple-mobile-web-app-capable" content="yes" />
  <meta name="apple-mobile-web-app-title" content="{{ $uiAppName }}" />
  <meta name="apple-mobile-web-app-status-bar-style" content="default" />
  <link rel="stylesheet" type="text/css" href="{{ asset('loader.css') }}" />
  @if ($viteAssetsAvailable)
    @vite(['resources/js/main.js'])
  @else
    <script>
      console.warn('CIMH: no Vite assets available - run `npm run dev` (dev server) or `npm run build` (production build) to load the app assets.')
    </script>
  @endif
</head>

<body>
  <div id="app">
    <div id="loading-bg">
      <div class="loading-logo">
        <!-- SVG Logo -->
        <svg width="86" height="48" viewBox="0 0 34 24" fill="none" xmlns="http://www.w3.org/2000/svg">
          <path fill-rule="evenodd" clip-rule="evenodd"
            d="M0.00183571 0.3125V7.59485C0.00183571 7.59485 -0.141502 9.88783 2.10473 11.8288L14.5469 23.6837L21.0172 23.6005L19.9794 10.8126L17.5261 7.93369L9.81536 0.3125H0.00183571Z"
            fill="var(--initial-loader-color)"
/>
          <path opacity="0.06" fill-rule="evenodd" clip-rule="evenodd"
            d="M8.17969 17.7762L13.3027 3.75173L17.589 8.02192L8.17969 17.7762Z" fill="#161616"
/>
          <path opacity="0.06" fill-rule="evenodd" clip-rule="evenodd"
            d="M8.58203 17.2248L14.8129 5.24231L17.6211 8.05247L8.58203 17.2248Z" fill="#161616"
/>
          <path fill-rule="evenodd" clip-rule="evenodd"
            d="M8.25781 17.6914L25.1339 0.3125H33.9991V7.62657C33.9991 7.62657 33.8144 10.0645 32.5743 11.3686L21.0179 23.6875H14.5487L8.25781 17.6914Z"
            fill="var(--initial-loader-color)"
/>
        </svg>
      </div>
      <div class=" loading">
        <div class="effect-1 effects"></div>
        <div class="effect-2 effects"></div>
        <div class="effect-3 effects"></div>
      </div>
    </div>
  </div>
  
  <script>
    window.serveSamePages = @json(filter_var(env('SERVE_SAME_PAGES', 'true'), FILTER_VALIDATE_BOOLEAN))

    const loaderColor = localStorage.getItem('{{ $uiAppName }}-initial-loader-bg') || '#FFFFFF'
    const primaryColor = localStorage.getItem('{{ $uiAppName }}-initial-loader-color') || '#7367F0'

    if (loaderColor)
      document.documentElement.style.setProperty('--initial-loader-bg', loaderColor)

    if (primaryColor)
      document.documentElement.style.setProperty('--initial-loader-color', primaryColor)
    </script>
  </body>
</html>
