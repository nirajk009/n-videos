<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;


class VideoController extends Controller
{
    private string $apiBase = 'https://fapnut.net/wp-json/wp/v2';

    // ─── Home: Video List ────────────────────────────────────────────
    public function index(Request $request)
    {
        $page    = (int) $request->get('page', 1);
        $search  = $request->get('s', '');
        $perPage = 20;

        $params = [
            'per_page' => $perPage,
            'page'     => $page,
            '_embed'   => 1,
        ];
        if ($search) {
            $params['search'] = $search;
        }

        try {
            $response = Http::withoutVerifying()->timeout(10)->get("{$this->apiBase}/posts", $params);
            $posts      = $response->json() ?? [];
            $totalPages = (int) ($response->header('X-WP-TotalPages') ?? 1);
            $totalPosts = (int) ($response->header('X-WP-Total') ?? 0);
        } catch (\Exception $e) {
            $posts = [];
            $totalPages = 1;
            $totalPosts = 0;
        }

        // Normalise posts
        $videos = collect($posts)->map(fn($p) => $this->normalisePost($p));

        return view('videos.index', compact('videos', 'page', 'totalPages', 'totalPosts', 'search'));
    }

    // ─── Show: Single Post Page ──────────────────────────────────────
    public function show(string $slug)
    {
        // Check for FULL cache hit first (post data + m3u8 + related all stored)
        $cached = DB::table('video_cache')->where('slug', $slug)->first();

        if ($cached && $cached->post_data) {
            // ✅ FULL CACHE HIT — zero HTTP calls, pure DB speed
            $data = json_decode($cached->post_data, true);
            DB::table('video_cache')->where('slug', $slug)->increment('hit_count');
            return view('videos.show', array_merge($data, ['fromCache' => true]));
        }

        // ❌ CACHE MISS — fetch everything fresh

        // 1. Post metadata from WP API
        try {
            $response = Http::withoutVerifying()->timeout(10)->get("{$this->apiBase}/posts", [
                'slug'   => $slug,
                '_embed' => 1,
            ]);
            $posts = $response->json();
        } catch (\Exception $e) {
            abort(503, 'Could not reach source API.');
        }

        if (empty($posts)) {
            abort(404, 'Video not found.');
        }

        $post  = $posts[0];
        $video = $this->normalisePost($post);

        // 2. Scrape the actual page for the m3u8 URL
        $m3u8Url    = $this->extractM3u8FromPage($video['link']);
        $posterUrl  = $video['thumb'];
        $categories = $this->extractCategories($post);
        $actors     = $this->extractActors($post);
        $date       = date('F j, Y', strtotime($post['date'] ?? ''));

        // 3. Related posts
        try {
            $relatedRaw = Http::withoutVerifying()->timeout(8)->get("{$this->apiBase}/posts", [
                'per_page' => 8,
                '_embed'   => 1,
                'exclude'  => $post['id'],
            ])->json() ?? [];
        } catch (\Exception $e) {
            $relatedRaw = [];
        }

        $related  = collect($relatedRaw)->map(fn($p) => $this->normalisePost($p))->values()->all();
        $viewData = compact('video', 'm3u8Url', 'posterUrl', 'categories', 'actors', 'date', 'related');

        // Store EVERYTHING in cache — next visit will be instant
        DB::table('video_cache')->updateOrInsert(
            ['slug' => $slug],
            [
                'm3u8_url'  => $m3u8Url,
                'post_data' => json_encode($viewData),
                'cached_at' => now(),
                'hit_count' => 1,
            ]
        );

        return view('videos.show', array_merge($viewData, ['fromCache' => false]));
    }


    // ─── Actor Page ──────────────────────────────────────────────────
    public function actor(Request $request, string $slug)
    {
        $page    = (int) $request->get('page', 1);
        $perPage = 20;

        // 1. Get actor term by slug
        try {
            $terms = Http::withoutVerifying()->timeout(10)
                ->get("{$this->apiBase}/actors", ['slug' => $slug])->json();
        } catch (\Exception $e) {
            $terms = [];
        }

        if (empty($terms)) {
            abort(404, 'Actor not found.');
        }

        $term      = $terms[0];
        $actorId   = $term['id'];
        $actorName = html_entity_decode($term['name'], ENT_QUOTES);

        // 2. Fetch posts for this actor
        try {
            $response = Http::withoutVerifying()->timeout(10)->get("{$this->apiBase}/posts", [
                'actors'   => $actorId,
                'per_page' => $perPage,
                'page'     => $page,
                '_embed'   => 1,
            ]);
            $posts      = $response->json() ?? [];
            $totalPages = (int) ($response->header('X-WP-TotalPages') ?? 1);
            $totalPosts = (int) ($response->header('X-WP-Total') ?? 0);
        } catch (\Exception $e) {
            $posts = []; $totalPages = 1; $totalPosts = 0;
        }

        $videos = collect($posts)->map(fn($p) => $this->normalisePost($p));

        return view('videos.actor', compact('videos', 'actorName', 'slug', 'page', 'totalPages', 'totalPosts'));
    }

    // ─── Helpers ─────────────────────────────────────────────────────

    private function normalisePost(array $post): array
    {
        $media = $post['_embedded']['wp:featuredmedia'][0] ?? null;
        $thumb = $media['media_details']['sizes']['medium']['source_url']
            ?? $media['source_url']
            ?? 'https://via.placeholder.com/400x225?text=No+Thumb';

        // Build slug from link
        $link = $post['link'] ?? '#';
        preg_match('/\/([^\/]+)\/?$/', rtrim($link, '/'), $m);
        $slug = $m[1] ?? $post['slug'] ?? 'video';

        return [
            'id'    => $post['id'],
            'title' => html_entity_decode(strip_tags($post['title']['rendered'] ?? 'Untitled')),
            'thumb' => $thumb,
            'link'  => $link,
            'slug'  => $slug,
            'date'  => date('M j, Y', strtotime($post['date'] ?? '')),
        ];
    }

    private function extractM3u8FromPage(string $pageUrl): string
    {
        if (!$pageUrl || $pageUrl === '#') return '';

        try {
            $html = Http::withoutVerifying()
                ->timeout(12)
                ->withHeaders(['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'])
                ->get($pageUrl)
                ->body();
        } catch (\Exception $e) {
            return '';
        }

        // 1. itemprop="contentURL" content="..."
        if (preg_match('/itemprop=["\']contentURL["\'][^>]*content=["\']([^"\']+)["\']/', $html, $m)) {
            return $m[1];
        }
        // Order might be reversed: content="..." itemprop="contentURL"
        if (preg_match('/content=["\']([^"\']+)["\'][^>]*itemprop=["\']contentURL["\']/', $html, $m)) {
            return $m[1];
        }

        // 2. Decode the base64 q param from the plugin iframe
        if (preg_match('/player-x\.php\?q=([A-Za-z0-9+\/=]+)/', $html, $m)) {
            $decoded = base64_decode($m[1]);
            parse_str($decoded, $params);
            $videoHtml = urldecode($params['tag'] ?? '');
            if (preg_match('/src=["\']([^"\']+\.m3u8)["\']/', $videoHtml, $v)) {
                return $v[1];
            }
        }

        // 3. Any bare .m3u8 in the page
        if (preg_match('/(https?:\/\/[^\s"\'<>]+\.m3u8)/', $html, $m)) {
            return $m[1];
        }

        return '';
    }

    /** @deprecated kept as fallback for API content field */
    private function extractM3u8(string $html): string
    {
        if (preg_match('/(https?:\/\/[^\s"\'<>]+\.m3u8)/', $html, $m)) return $m[1];
        return '';
    }

    private function extractCategories(array $post): array
    {
        $terms = $post['_embedded']['wp:term'] ?? [];
        foreach ($terms as $group) {
            if (!empty($group) && ($group[0]['taxonomy'] ?? '') === 'category') {
                return array_map(fn($t) => ['name' => $t['name'], 'link' => $t['link']], $group);
            }
        }
        return [];
    }

    private function extractActors(array $post): array
    {
        $terms = $post['_embedded']['wp:term'] ?? [];
        foreach ($terms as $group) {
            if (!empty($group) && str_starts_with($group[0]['taxonomy'] ?? '', 'actors')) {
                return array_map(function ($t) {
                    // Extract slug from actor URL: https://fapnut.net/actor/{slug}/
                    preg_match('/\/actor\/([^\/]+)\/?$/', $t['link'] ?? '', $m);
                    return [
                        'name' => $t['name'],
                        'slug' => $m[1] ?? $t['slug'] ?? '',
                    ];
                }, $group);
            }
        }
        return [];
    }
}
