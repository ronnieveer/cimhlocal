{{--
  FILE    : errors/database.blade.php
  PURPOSE : Friendly error page shown whenever the app cannot connect to the
            database. Rendered by bootstrap/app.php exception handler - it is
            a fully standalone page (inline CSS only, no Vite assets) so it
            works even while the database/backend is unreachable. It never
            leaks the exception message, SQL, connection details, or stack
            trace.
  ORIGIN  : App source.
  VERSION : 1.0.0
  CREATED : 2026-08-20
  UPDATED : 2026-08-20
--}}
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="robots" content="noindex, nofollow" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>{{ config('app.name', 'Application') }} - Service Unavailable</title>
  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body {
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
      background: #f4f5fa;
      color: #2f3349;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 24px;
    }
    .card {
      background: #ffffff;
      border-radius: 16px;
      box-shadow: 0 4px 24px rgba(47, 51, 73, 0.08);
      max-width: 460px;
      width: 100%;
      padding: 48px 40px;
      text-align: center;
    }
    .status {
      font-size: 72px;
      font-weight: 700;
      line-height: 1;
      color: #7367F0;
    }
    .title {
      font-size: 22px;
      font-weight: 600;
      margin: 20px 0 10px;
    }
    .message {
      font-size: 15px;
      line-height: 1.6;
      color: #6f6b7d;
      margin-bottom: 28px;
    }
    .actions {
      display: flex;
      gap: 12px;
      justify-content: center;
      flex-wrap: wrap;
    }
    .btn {
      display: inline-block;
      padding: 10px 20px;
      border-radius: 8px;
      font-size: 14px;
      font-weight: 600;
      text-decoration: none;
      border: 1px solid transparent;
      cursor: pointer;
      transition: background 0.2s ease;
    }
    .btn-primary {
      background: #7367F0;
      color: #ffffff;
    }
    .btn-primary:hover {
      background: #5e50ee;
    }
    .btn-secondary {
      background: transparent;
      color: #7367F0;
      border-color: #7367F0;
    }
    .btn-secondary:hover {
      background: rgba(115, 103, 240, 0.08);
    }
    .hint {
      margin-top: 24px;
      font-size: 12px;
      color: #a8aaae;
    }
    @media (prefers-color-scheme: dark) {
      body { background: #161931; color: #e5e7f5; }
      .card { background: #1f2340; box-shadow: 0 4px 24px rgba(0, 0, 0, 0.3); }
      .message { color: #b4b7c9; }
      .hint { color: #7f8398; }
    }
  </style>
</head>
<body>
  <div class="card">
    <div class="status">503</div>
    <div class="title">Service Unavailable</div>
    <div class="message">
      We're having trouble connecting to the database right now. Please try again in a moment.
    </div>
    <div class="actions">
      <a class="btn btn-primary" href="{{ url('/myapp/login') }}">Retry</a>
      <a class="btn btn-secondary" href="mailto:{{ config('app.support_email', '') }}">Contact Support</a>
    </div>
    <div class="hint">If the problem persists, please contact the administrator.</div>
  </div>
</body>
</html>