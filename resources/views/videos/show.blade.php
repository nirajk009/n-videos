@extends('layouts.app')

@section('title', $video['title'].' – VideoHub')

@push('styles')
<style>
  /* ── Layout: side-by-side on desktop, stacked on mobile ── */
  .video-layout {
    display: grid;
    grid-template-columns: 1fr 300px;
    gap: 24px;
    align-items: start;
  }

  /* ── Player ── */
  .player-wrap {
    background: #000;
    border-radius: 10px;
    overflow: hidden;
    aspect-ratio: 16/9;
    position: relative;
    width: 100%;
  }
  .player-wrap video { width: 100%; height: 100%; display: block; }
  .no-video { display: flex; align-items: center; justify-content: center; height: 100%; background: #111; color: #555; flex-direction: column; gap: 10px; font-size: .9rem; }

  /* ── Info ── */
  .video-title { font-size: 1.1rem; font-weight: 700; margin: 14px 0 8px; line-height: 1.4; }
  .video-meta { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 10px; align-items: center; }
  .meta-item { display: flex; align-items: center; gap: 5px; color: #777; font-size: .78rem; }
  .meta-item i { color: #00aff0; }
  .tags-row { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 14px; }
  .actor-chip { background: #001e26; border: 1px solid #00aff0; border-radius: 20px; padding: 4px 12px; font-size: .73rem; color: #00aff0; text-decoration: none; transition: background .2s, color .2s; }
  .actor-chip:hover { background: #00aff0; color: #000; }

  /* ── Sidebar Related ── */
  .sidebar-title { font-size: .85rem; font-weight: 700; color: #eee; border-left: 3px solid #00aff0; padding-left: 10px; margin-bottom: 12px; }
  .related-list { display: flex; flex-direction: column; gap: 10px; }
  .related-card { display: flex; gap: 8px; text-decoration: none; color: inherit; background: #1a1a1a; border-radius: 8px; overflow: hidden; transition: background .2s; }
  .related-card:hover { background: #222; }
  .related-thumb { width: 100px; min-width: 100px; aspect-ratio: 16/9; overflow: hidden; }
  .related-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
  .related-info { padding: 7px 8px 7px 0; flex: 1; min-width: 0; }
  .related-info h4 { font-size: .72rem; font-weight: 600; line-height: 1.35; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; color: #ddd; }
  .related-info .meta { font-size: .62rem; color: #555; margin-top: 3px; }

  /* ── Divider ── */
  .divider { border: none; border-top: 1px solid #1e1e1e; margin: 16px 0; }

  /* ── MOBILE ── */
  @media (max-width: 768px) {
    /* Stack columns */
    .video-layout { grid-template-columns: 1fr; gap: 0; }

    /* Player goes full-bleed edge to edge */
    .player-wrap {
      border-radius: 0;
      margin: 0 -10px;
      width: calc(100% + 20px);
    }

    .video-title { font-size: .95rem; margin: 12px 0 6px; }
    .actor-chip  { font-size: .68rem; padding: 3px 10px; }

    /* Related: 2-col grid on mobile instead of list */
    .related-list {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 10px;
    }
    .related-card  { flex-direction: column; }
    .related-thumb { width: 100%; min-width: unset; aspect-ratio: 16/9; }
    .related-info  { padding: 6px 8px 8px; }
    .related-info h4 { -webkit-line-clamp: 2; font-size: .7rem; }
  }
</style>
@endpush


@section('content')

<div class="video-layout">

  {{-- ── LEFT COLUMN ── --}}
  <div>
    {{-- Player --}}
    <div class="player-wrap" id="playerWrap">
      @if($m3u8Url)
        <video id="mainVideo" controls playsinline
               poster="{{ $posterUrl }}">
        </video>
      @else
        <div class="no-video">
          <i class="fas fa-video-slash" style="font-size:2rem;"></i>
          <span>Video not available.</span>
        </div>
      @endif
    </div>

    {{-- Title --}}
    <h1 class="video-title">
      {{ $video['title'] }}
      @if($fromCache)
        <span style="font-size:.6rem;font-weight:700;background:#14a44d;color:#fff;border-radius:4px;padding:2px 7px;vertical-align:middle;margin-left:6px;">⚡ CACHED</span>
      @else
        <span style="font-size:.6rem;font-weight:700;background:#444;color:#aaa;border-radius:4px;padding:2px 7px;vertical-align:middle;margin-left:6px;">↓ SCRAPED</span>
      @endif
    </h1>

    {{-- Meta --}}
    <div class="video-meta">
      <div class="meta-item"><i class="fas fa-calendar-alt"></i> {{ $date }}</div>
      @if(!empty($actors))
        <div class="meta-item"><i class="fas fa-star"></i> Actors</div>
      @endif
    </div>

    {{-- Actors --}}
    @if(!empty($actors))
      <div class="tags-row">
        @foreach($actors as $actor)
          <a class="actor-chip" href="{{ route('actor.show', $actor['slug']) }}">{{ $actor['name'] }}</a>
        @endforeach
      </div>
    @endif

    <hr class="divider"/>

    {{-- Back --}}
    <a href="{{ route('home') }}" style="color:#00aff0; font-size:.85rem; text-decoration:none;">← Back to all videos</a>
  </div>

  {{-- ── SIDEBAR ── --}}
  <aside>
    <div class="sidebar-title"><i class="fas fa-film"></i> Related Videos</div>
    <div class="related-list">
      @forelse($related as $rel)
        <a class="related-card" href="{{ route('video.show', $rel['slug']) }}">
          <div class="related-thumb">
            <img src="{{ $rel['thumb'] }}" alt="{{ $rel['title'] }}" loading="lazy"/>
          </div>
          <div class="related-info">
            <h4>{{ $rel['title'] }}</h4>
            <div class="meta">{{ $rel['date'] }}</div>
          </div>
        </a>
      @empty
        <p style="color:#555; font-size:.8rem;">No related videos found.</p>
      @endforelse
    </div>
  </aside>

</div>

@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/hls.js@latest"></script>
@if($m3u8Url)
<script>
  const video = document.getElementById('mainVideo');
  const src   = @json($m3u8Url);

  if (Hls.isSupported()) {
    const hls = new Hls();
    hls.loadSource(src);
    hls.attachMedia(video);
    hls.on(Hls.Events.MANIFEST_PARSED, () => video.play().catch(() => {}));
  } else if (video.canPlayType('application/vnd.apple.mpegurl')) {
    video.src = src;
    video.play().catch(() => {});
  }
</script>
@endif
@endpush

