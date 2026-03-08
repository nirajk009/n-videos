@extends('layouts.app')
@section('title', $actorName.' – N-VIDEOHUB')

@section('content')

<div style="display:flex; align-items:center; gap:14px; margin-bottom:22px; flex-wrap:wrap;">
  <div style="width:64px;height:64px;border-radius:50%;background:linear-gradient(135deg,#00aff0,#0060a0);display:flex;align-items:center;justify-content:center;font-size:1.6rem;font-weight:700;color:#000;flex-shrink:0;">
    {{ strtoupper(substr($actorName, 0, 1)) }}
  </div>
  <div>
    <h1 style="font-size:1.4rem;font-weight:700;margin:0;">{{ $actorName }}</h1>
    @if($totalPosts)
      <div style="color:#555;font-size:.8rem;margin-top:3px;">{{ number_format($totalPosts) }} videos</div>
    @endif
  </div>
</div>

@if($videos->isEmpty())
  <div class="error-box">
    <i class="fas fa-user-slash" style="font-size:2rem; margin-bottom:12px;"></i>
    <p>No videos found for this actor.</p>
    <a href="{{ route('home') }}" style="color:#00aff0; margin-top:10px; display:inline-block;">← Back to all videos</a>
  </div>
@else
  <div class="grid">
    @foreach($videos as $video)
      <a class="card" href="{{ route('video.show', $video['slug']) }}">
        <div class="thumb">
          <img src="{{ $video['thumb'] }}" alt="{{ $video['title'] }}" loading="lazy"/>
          <div class="overlay"></div>
          <span class="badge">HD</span>
        </div>
        <div class="card-info">
          <h3>{{ $video['title'] }}</h3>
          <div class="meta"><i class="fas fa-calendar-alt" style="color:#00aff0;"></i> {{ $video['date'] }}</div>
        </div>
      </a>
    @endforeach
  </div>

  @if($totalPages > 1)
    <div class="pagination">
      @if($page > 1)
        <a href="{{ route('actor.show', ['slug' => $slug, 'page' => $page - 1]) }}">← Prev</a>
      @else
        <span class="disabled">← Prev</span>
      @endif

      @php $start = max(1, $page - 2); $end = min($totalPages, $page + 2); @endphp
      @if($start > 1) <a href="{{ route('actor.show', ['slug' => $slug, 'page' => 1]) }}">1</a> @endif
      @if($start > 2) <span>…</span> @endif
      @for($i = $start; $i <= $end; $i++)
        @if($i == $page)
          <span class="current">{{ $i }}</span>
        @else
          <a href="{{ route('actor.show', ['slug' => $slug, 'page' => $i]) }}">{{ $i }}</a>
        @endif
      @endfor
      @if($end < $totalPages - 1) <span>…</span> @endif
      @if($end < $totalPages) <a href="{{ route('actor.show', ['slug' => $slug, 'page' => $totalPages]) }}">{{ $totalPages }}</a> @endif

      @if($page < $totalPages)
        <a href="{{ route('actor.show', ['slug' => $slug, 'page' => $page + 1]) }}">Next →</a>
      @else
        <span class="disabled">Next →</span>
      @endif
    </div>
  @endif
@endif

@endsection
