<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\GalleryCategoryResource;
use App\Http\Resources\GalleryImageResource;
use App\Models\GalleryCategory;
use App\Models\GalleryImage;
use App\Services\ContentCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GalleryController extends Controller
{
    public function categories(): JsonResponse
    {
        $data = ContentCache::remember('gallery:categories', function () {
            $categories = GalleryCategory::published()
                ->withCount(['publishedImages as published_images_count'])
                ->orderBy('sort_order')->orderBy('name')->get();

            return GalleryCategoryResource::collection($categories)->response()->getData(true);
        });

        return response()->json($data);
    }

    public function category(Request $request, string $slug): JsonResponse
    {
        $perPage = $this->perPage($request);
        $page = max(1, (int) $request->query('page', 1));

        $shuffle = \App\Support\Shuffle::photosOn();
        $seed = \App\Support\Shuffle::seed($request->query('seed'));
        $exclude = max(0, (int) $request->query('exclude', 0));
        $data = ContentCache::remember("gallery:category:{$slug}:{$perPage}:{$page}:".($shuffle ? $seed : 'fixed').":x{$exclude}", function () use ($slug, $perPage, $shuffle, $seed, $exclude) {
            $category = GalleryCategory::published()
                ->withCount(['publishedImages as published_images_count'])
                ->where('slug', $slug)->firstOrFail();

            $query = $category->publishedImages()->when($exclude, fn ($q) => $q->whereKeyNot($exclude));
            if ($shuffle) {
                \App\Support\Shuffle::apply($query, $seed, 'gallery_images');
            }
            $images = $query->paginate($perPage);

            return [
                'category' => (new GalleryCategoryResource($category))->resolve(),
                'images' => GalleryImageResource::collection($images)->response()->getData(true),
            ];
        });

        return response()->json($data);
    }

    public function images(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category' => ['nullable', 'string', 'max:120'],
            'featured' => ['nullable', 'boolean'],
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:60'],
            'page' => ['nullable', 'integer', 'min:1'],
            'seed' => ['nullable', 'integer', 'min:1', 'max:9999999'],
            'exclude' => ['nullable', 'integer', 'min:1'],
        ]);

        $perPage = $this->perPage($request);
        // Featured photos keep the order chosen in the admin (Featured photos); everything else is shuffled when switched on.
        $featured = (bool) ($validated['featured'] ?? false);
        $shuffle = ! $featured && \App\Support\Shuffle::photosOn();
        $seed = \App\Support\Shuffle::seed($validated['seed'] ?? null);
        $key = 'gallery:images:'.md5(json_encode([$validated, $shuffle ? $seed : 'fixed']));

        $data = ContentCache::remember($key, function () use ($validated, $perPage, $featured, $shuffle, $seed) {
            $query = GalleryImage::published()->with('category')
                ->when($validated['category'] ?? null, fn ($q, $slug) => $q->whereHas('category', fn ($c) => $c->where('slug', $slug)))
                ->when($validated['featured'] ?? null, fn ($q) => $q->where('is_featured', true))
                ->when($validated['exclude'] ?? null, fn ($q, $id) => $q->whereKeyNot($id))
                ->when($validated['search'] ?? null, function ($q, $term) {
                    $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';
                    $q->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('description', 'like', $like));
                });
            if ($shuffle && empty($validated['category'])) {
                // all galleries mixed: never two photos of the same category (e.g. Engagement) side by side
                $page = (int) ($validated['page'] ?? 1);

                return GalleryImageResource::collection(\App\Support\Shuffle::paginateSpread($query, 'gallery_category_id', $seed, $perPage, max(1, $page)))->response()->getData(true);
            }
            if ($shuffle) {
                \App\Support\Shuffle::apply($query, $seed, 'gallery_images');
            } elseif ($featured) {
                $query->orderBy('featured_sort')->orderBy('sort_order')->orderByDesc('id');
            } else {
                $query->orderBy('sort_order')->orderByDesc('id');
            }

            return GalleryImageResource::collection($query->paginate($perPage))->response()->getData(true);
        });

        return response()->json($data);
    }

    private function perPage(Request $request): int
    {
        return min(60, max(1, (int) $request->query('per_page', 24)));
    }
}
