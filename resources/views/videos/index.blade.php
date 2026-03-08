@extends('layouts.app')

@section('title', request('s') ? 'Search: '.request('s').' – VideoHub' : 'VideoHub – Latest Videos')

@section('content')

<div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:20px; flex-wrap:wrap; gap:10px;">
  <h2 class="section-title" style="margin-bottom:0;">
    {{ request('s') ? 'Search: "'.request('s').'"' : 'Latest Videos' }}
    @if($totalPosts)
      <span style="color:#555; font-weight:400; font-size:.8rem; margin-left:8px;">({{ number_format($totalPosts) }} videos)</span>
    @endif
  </h2>
</div>

@if($videos->isEmpty())
  <div class="error-box">
    <i class="fas fa-exclamation-triangle" style="font-size:2rem; margin-bottom:12px;"></i>
    <p>No videos found{{ request('s') ? ' for "'.request('s').'"' : '' }}.</p>
    @if(request('s'))
      <a href="{{ route('home') }}" style="color:#00aff0; margin-top:10px; display:inline-block;">← Back to all videos</a>
    @endif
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

  {{-- Pagination --}}
  @if($totalPages > 1)
    <div class="pagination">
      @if($page > 1)
        <a href="{{ route('home', array_merge(request()->all(), ['page' => $page - 1])) }}">← Prev</a>
      @else
        <span class="disabled">← Prev</span>
      @endif

      @php
        $start = max(1, $page - 2);
        $end   = min($totalPages, $page + 2);
      @endphp

      @if($start > 1) <a href="{{ route('home', array_merge(request()->all(), ['page' => 1])) }}">1</a> @endif
      @if($start > 2) <span>…</span> @endif

      @for($i = $start; $i <= $end; $i++)
        @if($i == $page)
          <span class="current">{{ $i }}</span>
        @else
          <a href="{{ route('home', array_merge(request()->all(), ['page' => $i])) }}">{{ $i }}</a>
        @endif
      @endfor

      @if($end < $totalPages - 1) <span>…</span> @endif
      @if($end < $totalPages) <a href="{{ route('home', array_merge(request()->all(), ['page' => $totalPages])) }}">{{ $totalPages }}</a> @endif

      @if($page < $totalPages)
        <a href="{{ route('home', array_merge(request()->all(), ['page' => $page + 1])) }}">Next →</a>
      @else
        <span class="disabled">Next →</span>
      @endif
    </div>
  @endif

@endif

@endsection
