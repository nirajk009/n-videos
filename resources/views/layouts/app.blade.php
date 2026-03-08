<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>@yield('title', 'N-VIDEOHUB')</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    body { background: #0d0d0d; color: #eee; font-family: 'Inter', sans-serif; min-height: 100vh; }

    /* ── Header ── */
    header {
      background: #111;
      border-bottom: 2px solid #00aff0;
      padding: 0 16px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      height: 54px;
      position: sticky;
      top: 0;
      z-index: 100;
      overflow: hidden;
    }
    .logo {
      font-size: 1.35rem;
      font-weight: 700;
      color: #00aff0;
      letter-spacing: 2px;
      text-decoration: none;
      white-space: nowrap;
      flex-shrink: 0;
    }
    /* Mobile-only short name */
    .logo .name-full  { display: inline; }
    .logo .name-short { display: none; }

    .header-search { display: flex; flex: 1; min-width: 0; }
    .header-search form { display: flex; gap: 6px; width: 100%; }
    .header-search input {
      background: #1a1a1a;
      border: 1px solid #333;
      border-radius: 6px;
      padding: 7px 10px;
      color: #eee;
      font-size: 0.82rem;
      outline: none;
      width: 100%;
      min-width: 0;
      transition: border-color .2s;
    }
    .header-search input:focus { border-color: #00aff0; }
    .header-search button {
      background: #00aff0;
      border: none;
      border-radius: 6px;
      padding: 7px 13px;
      color: #000;
      font-weight: 700;
      cursor: pointer;
      flex-shrink: 0;
    }
    .header-search button:hover { background: #009fd0; }

    /* ── Main ── */
    main { max-width: 1400px; margin: 0 auto; padding: 16px 14px 40px; }

    /* ── Cards Grid ── */
    .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 12px; }
    .card { background: #1a1a1a; border-radius: 10px; overflow: hidden; text-decoration: none; color: inherit; display: flex; flex-direction: column; transition: transform .2s, box-shadow .2s; }
    .card:hover { transform: translateY(-4px); box-shadow: 0 8px 32px rgba(0,175,240,.2); }
    .thumb { position: relative; aspect-ratio: 16/9; background: #111; overflow: hidden; }
    .thumb img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform .3s; }
    .card:hover .thumb img { transform: scale(1.05); }
    .thumb .overlay { position: absolute; inset: 0; background: linear-gradient(to top, rgba(0,0,0,.55) 0%, transparent 55%); }
    .badge { position: absolute; top: 6px; left: 6px; background: #00aff0; color: #000; font-size: .6rem; font-weight: 700; padding: 2px 6px; border-radius: 4px; }
    .card-info { padding: 8px 10px 12px; flex: 1; display: flex; flex-direction: column; gap: 4px; }
    .card-info h3 { font-size: .78rem; font-weight: 600; line-height: 1.4; color: #e8e8e8; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    .card-info .meta { font-size: .68rem; color: #555; }

    /* ── Pagination ── */
    .pagination { display: flex; justify-content: center; align-items: center; gap: 8px; margin-top: 28px; flex-wrap: wrap; }
    .pagination a, .pagination span { background: #1a1a1a; border: 1px solid #333; color: #eee; padding: 7px 14px; border-radius: 7px; text-decoration: none; font-size: .82rem; transition: background .2s; }
    .pagination a:hover { background: #00aff0; border-color: #00aff0; color: #000; }
    .pagination .current { background: #00aff0; border-color: #00aff0; color: #000; font-weight: 700; }
    .pagination .disabled { opacity: .3; cursor: default; pointer-events: none; }

    /* ── Section Title ── */
    .section-title { font-size: 1rem; font-weight: 700; color: #eee; border-left: 3px solid #00aff0; padding-left: 12px; margin-bottom: 16px; }

    /* ── Footer ── */
    footer { text-align: center; padding: 18px; color: #444; font-size: .72rem; border-top: 1px solid #1a1a1a; margin-top: 40px; }

    /* ── Error box ── */
    .error-box { background: #1e1010; border: 1px solid #c00; border-radius: 10px; padding: 24px; text-align: center; color: #e88; margin-top: 40px; }

    /* ── Spinner ── */
    .spinner { width: 36px; height: 36px; border: 3px solid #333; border-top-color: #00aff0; border-radius: 50%; animation: spin .7s linear infinite; margin: 60px auto; }
    @keyframes spin { to { transform: rotate(360deg); } }

    /* ── Mobile ── */
    @media (max-width: 600px) {
      header { padding: 0 12px; height: 50px; }

      /* Swap logo text on mobile */
      .logo .name-full  { display: none; }
      .logo .name-short { display: inline; }
      .logo { font-size: 1.15rem; letter-spacing: 1px; }

      main { padding: 12px 10px 32px; }

      .grid { grid-template-columns: repeat(2, 1fr); gap: 10px; }
      .card-info { padding: 6px 8px 10px; }
      .card-info h3 { font-size: .74rem; }

      .pagination a, .pagination span { padding: 6px 10px; font-size: .75rem; }
      .pagination { gap: 5px; }
    }

    @media (min-width: 601px) {
      .grid { grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 14px; }
      main { padding: 18px 18px 40px; }
    }

    @media (min-width: 1024px) {
      .grid { grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); }
      main { padding: 20px 20px 40px; }
    }
  </style>
  @stack('styles')
</head>
<body>

<header>
  <a class="logo" href="{{ route('home') }}">
    ▶ <span class="name-full">N-VIDEOHUB</span><span class="name-short">N-vids</span>
  </a>
  <div class="header-search">
    <form action="{{ route('home') }}" method="GET">
      <input type="text" name="s" placeholder="Search..." value="{{ request('s') }}"/>
      <button type="submit"><i class="fas fa-search"></i></button>
    </form>
  </div>
</header>

<main>
  @yield('content')
</main>

<footer>
  &copy; {{ date('Y') }} N-VIDEOHUB
</footer>

@stack('scripts')
</body>
</html>
