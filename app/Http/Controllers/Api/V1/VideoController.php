<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\VideoCategoryResource;
use App\Http\Resources\VideoResource;
use App\Models\Video;
use App\Models\VideoCategory;
use App\Services\ContentCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VideoController extends Controller
{
    public function categories(): JsonResponse
    {
        $data = ContentCache::remember('video:categories', function () {
            $categories = VideoCategory::published()
                ->withCount(['videos as published_videos_count' => fn ($q) => $q->where('is_published', true)])
                ->orderBy('sort_order')->orderBy('name')->get();

            return VideoCategoryResource::collection($categories)->response()->getData(true);
        });

        return response()->json($data);
    }

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category' => ['nullable', 'string', 'max:120'],
            'featured' => ['nullable', 'boolean'],
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:60'],
            'page' => ['nullable', 'integer', 'min:1'],
            'seed' => ['nullable', 'integer', 'min:1', 'max:9999999'],
        ]);
        $perPage = (int) ($validated['per_page'] ?? 12);
        // Featured videos keep the admin order; the video page and its categories are shuffled when switched on.
        $shuffle = empty($validated['featured']) && \App\Support\Shuffle::videosOn();
        $seed = \App\Support\Shuffle::seed($validated['seed'] ?? null);

        $data = ContentCache::remember('video:index:'.md5(json_encode([$validated, $shuffle ? $seed : 'fixed'])), function () use ($validated, $perPage, $shuffle, $seed) {
            $query = Video::published()->with('category')
                ->when($validated['category'] ?? null, fn ($q, $slug) => $q->whereHas('category', fn ($c) => $c->where('slug', $slug)->where('is_published', true)))
                ->when($validated['featured'] ?? null, fn ($q) => $q->where('is_featured', true))
                ->when($validated['search'] ?? null, function ($q, $term) {
                    $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';
                    $q->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('description', 'like', $like));
                });
            if ($shuffle && empty($validated['category'])) {
                return VideoResource::collection(\App\Support\Shuffle::paginateSpread($query, 'video_category_id', $seed, $perPage, max(1, (int) ($validated['page'] ?? 1))))->response()->getData(true);
            }
            $shuffle ? \App\Support\Shuffle::apply($query, $seed, 'videos') : $query->orderBy('sort_order')->orderByDesc('id');

            return VideoResource::collection($query->paginate($perPage))->response()->getData(true);
        });

        return response()->json($data);
    }

    public function show(string $slug): JsonResponse
    {
        $data = ContentCache::remember("video:show:{$slug}", function () use ($slug) {
            $video = Video::published()->with('category')->where('slug', $slug)->firstOrFail();

            return ['data' => (new VideoResource($video))->resolve()];
        });

        return response()->json($data);
    }
}
