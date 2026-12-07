<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class BerandaController extends Controller
{
    private const CATEGORIES = [
        'Promosi & Informasi',
        'Branding & Identitas',
        'Presentasi & Personal',
    ];

    private const CACHE_NS = 'home:v3';

    private const TTL_PAGE      = 300;
    private const TTL_PRODUCTS  = 600;
    private const TTL_REVIEWS   = 600;
    private const TTL_THUMBS    = 900;

    public function index(Request $request)
    {
        if ($request->user()) {
            return view('customer.beranda', $this->buildViewData());
        }

        $pageKey = self::CACHE_NS . ':page:guest';

        $html = Cache::get($pageKey);
        if ($html) {
            return response($html)->header('X-Cache', 'HIT');
        }

        $html = view('customer.beranda', $this->buildViewData())->render();

        Cache::put($pageKey, $html, self::TTL_PAGE);

        return response($html)->header('X-Cache', 'MISS');
    }

    private function buildViewData(): array
    {
        $heroProducts    = $this->getHeroProducts();
        $popularProducts = $this->getPopularProducts();
        $categoryGroups  = $this->getCategoryGroups();
        $categoryThumbs  = $this->getCategoryThumbs($categoryGroups);
        $reviews         = $this->getReviews();

        return compact(
            'popularProducts',
            'heroProducts',
            'categoryGroups',
            'categoryThumbs',
            'reviews'
        );
    }
    
    private function getHeroProducts(): array
    {
        return Cache::remember(self::CACHE_NS . ':hero', self::TTL_PRODUCTS, function () {
            return Product::query()
                ->select('id', 'name', 'thumbnail_url')
                ->where('is_active', true)
                ->latest()
                ->take(2)
                ->get()
                ->map(fn($p) => [
                    'id'            => $p->id,
                    'name'          => $p->name,
                    'thumbnail_url' => $p->thumbnail_url,
                ])
                ->all();
        });
    }

    private function getPopularProducts(): array
    {
        return Cache::remember(self::CACHE_NS . ':popular', self::TTL_PRODUCTS, function () {
            $products = Product::query()
                ->select('products.id', 'products.name', 'products.thumbnail_url', 'products.description', 'products.price')
                ->where('products.is_active', true)
                ->with(['tiers' => fn($q) => $q->where('is_active', true)->select('id', 'product_id', 'price')])
                ->withCount([
                    'orders' => fn($q) => $q->whereNotIn('status', [
                        Order::STATUS_CANCELLED,
                        Order::STATUS_REFUNDED,
                    ]),
                ])
                ->orderByDesc('orders_count')
                ->limit(8)
                ->get();

            if ($products->sum('orders_count') === 0) {
                $products = Product::query()
                    ->select('products.id', 'products.name', 'products.thumbnail_url', 'products.description', 'products.price')
                    ->where('products.is_active', true)
                    ->with(['tiers' => fn($q) => $q->where('is_active', true)->select('id', 'product_id', 'price')])
                    ->orderByDesc('products.created_at')
                    ->limit(8)
                    ->get();
            }

            return $products->map(fn($p) => [
                'id'            => $p->id,
                'name'          => $p->name,
                'thumbnail_url' => $p->thumbnail_url,
                'description'   => $p->description,
                'min_price'     => $p->tiers->min('price') ?? $p->price ?? 0,
            ])->all();
        });
    }

    private function getCategoryGroups(): array
    {
        return [
            'Promosi & Informasi' => [
                'slug'  => 'promosi',
                'items' => ['Banner', 'Brosur', 'Poster', 'Infografis'],
            ],
            'Branding & Identitas' => [
                'slug'  => 'branding',
                'items' => ['Logo', 'UI', 'Postingan', 'Twibbon'],
            ],
            'Presentasi & Personal' => [
                'slug'  => 'presentasi',
                'items' => ['Keychain', 'Pin', 'Sticker', 'Presentasi', 'Scrapbook'],
            ],
        ];
    }

    private function getCategoryThumbs(array $categoryGroups): array
    {
        return Cache::remember(self::CACHE_NS . ':thumbs', self::TTL_THUMBS, function () use ($categoryGroups) {
            $thumbs = [];

            foreach ($categoryGroups as $label => $group) {
                $urls = Product::where('is_active', true)
                    ->where(function ($q) use ($group) {
                        foreach ($group['items'] as $keyword) {
                            $q->orWhere('name', 'ilike', "%{$keyword}%");
                        }
                    })
                    ->whereNotNull('thumbnail_url')
                    ->select('thumbnail_url')
                    ->latest()
                    ->take(3)
                    ->pluck('thumbnail_url')
                    ->map(fn($url) => \App\Helpers\R2Helper::url($url))
                    ->values()
                    ->toArray();

                $thumbs[$label] = $urls;
            }

            return $thumbs;
        });
    }

    private function getReviews(): array
    {
        return Cache::remember(self::CACHE_NS . ':reviews', self::TTL_REVIEWS, function () {
            return Review::with(['customer' => function ($q) {
                    $q->select('id', 'full_name', 'username', 'avatar_url');
                }])
                ->where('rating', '>=', 4)
                ->select('id', 'customer_id', 'rating', 'comment')
                ->latest()
                ->take(10)
                ->get()
                ->map(function ($review) {
                    $customer = $review->customer;
                    $name     = $customer->full_name ?? $customer->username ?? 'Customer';

                    return [
                        'name'        => $name,
                        'handle'      => '@' . \Illuminate\Support\Str::slug($customer->username ?? $name),
                        'description' => $review->comment ?? 'Pelayanan ARTIV sangat memuaskan!',
                        'image'       => $customer && $customer->avatar_url
                            ? \App\Helpers\R2Helper::url($customer->avatar_url)
                            : 'https://ui-avatars.com/api/?name=' . urlencode($name) . '&background=6D28D9&color=fff',
                        'rating'      => (int) $review->rating,
                    ];
                })
                ->toArray();
        });
    }

    public static function forgetHomeCache(): void
    {
        Cache::forget(self::CACHE_NS . ':page:guest');
        Cache::forget(self::CACHE_NS . ':hero');
        Cache::forget(self::CACHE_NS . ':popular');
        Cache::forget(self::CACHE_NS . ':thumbs');
        Cache::forget(self::CACHE_NS . ':reviews');
    }

    public function katalog(Request $request)
    {
        $query = Product::where('is_active', true)
            ->with(['tiers' => function ($q) {
                $q->where('is_active', true)->orderBy('price');
            }])
            ->withCount([
                'orders' => function ($query) {
                    $query->whereNotIn('status', [
                        \App\Models\Order::STATUS_CANCELLED,
                        \App\Models\Order::STATUS_REFUNDED,
                    ]);
                }
            ]);

        if ($request->filled('q')) {
            $search = $request->q;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                    ->orWhere('description', 'ilike', "%{$search}%");
            });
        }

        if ($request->filled('category') && $request->category !== 'Semua Kategori') {
            $categoryMap = [
                'Promosi & Informasi' => ['Banner', 'Brosur', 'Poster', 'Infografis'],
                'Branding & Identitas' => ['Logo', 'UI', 'Postingan', 'Twibbon'],
                'Presentasi & Personal' => ['Keychain', 'Pin', 'Sticker', 'Presentasi', 'Scrapbook'],
            ];

            if (array_key_exists($request->category, $categoryMap)) {
                $keywords = $categoryMap[$request->category];
                $query->where(function ($q) use ($keywords) {
                    foreach ($keywords as $keyword) {
                        $q->orWhere('name', 'ilike', "%{$keyword}%");
                    }
                });
            } else {
                $query->where('name', 'ilike', "%{$request->category}%");
            }
        }
        
        elseif ($request->filled('categories')) {
            $categories = array_filter(explode(',', $request->categories));
            if (!empty($categories)) {
                $query->where(function ($q) use ($categories) {
                    foreach ($categories as $keyword) {
                        $q->orWhere('name', 'ilike', "%{$keyword}%");
                    }
                });
            }
        }

        $allProducts = $query->get();

        match ($request->sort) {
            'cheapest' => $allProducts = $allProducts->sortBy(function ($product) {
                $minTier = $product->tiers->min('price');
                return $minTier !== null ? (float) $minTier : (float) ($product->price ?? PHP_INT_MAX);
            })->values(),

            'expensive' => $allProducts = $allProducts->sortByDesc(function ($product) {
                $minTier = $product->tiers->min('price');
                return $minTier !== null ? (float) $minTier : (float) ($product->price ?? PHP_INT_MAX);
            })->values(),

            'popular' => $allProducts = $allProducts->sortByDesc('orders_count')->values(),

            default => $allProducts = $allProducts->sortBy('name')->values(),
        };

        $page = $request->get('page', 1);
        $perPage = 20;
        $products = new \Illuminate\Pagination\LengthAwarePaginator(
            $allProducts->forPage($page, $perPage)->values(),
            $allProducts->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $categories = self::CATEGORIES;

        return view('customer.katalog', compact('products', 'categories'));
    }

    public function detailKatalog(Product $product)
    {
        abort_if(!$product->is_active, 404);

        $product->load(['tiers' => function ($query) {
            $query->where('is_active', true)->orderBy('price');
        }]);

        return view('customer.katalog-detail', compact('product'));
    }

    public function pesanan(Request $request)
    {
        $tab = $request->query('tab') === 'riwayat' ? 'riwayat' : 'aktif';

        $mine = Order::where('customer_id', $request->user()->id);

        $orders = (clone $mine)
            ->with(['product', 'productTier', 'designer', 'review', 'payments'])
            ->when($tab === 'aktif', fn ($q) => $q->aktif(), fn ($q) => $q->riwayat())
            ->filter($request->only(['q', 'status', 'kategori']))
            ->urutkan($request->query('urut', 'deadline'))
            ->paginate(10)
            ->withQueryString();

        return view('customer.pesanan', [
            'orders'        => $orders,
            'tab'           => $tab,
            'countAktif'    => (clone $mine)->aktif()->count(),
            'countRiwayat'  => (clone $mine)->riwayat()->count(),
            'statusOptions' => collect($tab === 'aktif' ? Order::AKTIF : Order::RIWAYAT)
                ->mapWithKeys(fn ($s) => [$s => Order::STATUS_LABELS[$s]]),
            'categories'    => self::CATEGORIES,
        ]);
    }

    public function galeri()
    {
        return view('customer.galeri');
    }

}