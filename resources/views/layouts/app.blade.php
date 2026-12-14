<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
  <title>@yield('title', 'NexusWeb — Cloud Monitoring Multi-Router MikroTik')</title>
  <meta name="description" content="NexusWeb Semarang — Platform SaaS monitoring multi-router MikroTik berbasis cloud dengan topologi jaringan, grafik bandwidth real-time, diagnosis root-cause, dan notifikasi otomatis Telegram." />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="/build/assets/app.css?v=3" />
</head>
<body class="@yield('body_class', 'bg-nw-paper text-nw-ink-2')">
  @yield('content')
  @yield('scripts')
</body>
</html>
