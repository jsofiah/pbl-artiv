<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;

class BerandaController extends Controller
{
    private const CATEGORIES = [
        'Promosi & Informasi',
        'Branding & Identitas',
        'Presentasi & Personal',
    ];

    public function index()
    {
        $popularProducts = Product::where('is_active', true)
            ->with(['tiers' => fn($q) => $q->where('is_active', true)])
            ->withCount([
                'orders' => function ($query) {
                    $query->whereNotIn('status', [
                        Order::STATUS_CANCELLED,
                        Order::STATUS_REFUNDED,
                    ]);
                }
            ])
            ->orderByDesc('orders_count')
            ->limit(8)
            ->get();

        if ($popularProducts->sum('orders_count') === 0) {
            $popularProducts = Product::where('is_active', true)
                ->with(['tiers' => fn($q) => $q->where('is_active', true)])
                ->orderByDesc('created_at')
                ->limit(8)
                ->get();
        }

        $heroProducts = Product::where('is_active', true)
            ->with(['tiers' => fn($q) => $q->where('is_active', true)])
            ->latest()
            ->take(2)
            ->get();

        $categoryGroups = [
            'Promosi & Informasi' => [
                'slug' => 'promosi',
                'items' => ['Banner', 'Brosur', 'Poster', 'Infografis'],
            ],
            'Branding & Identitas' => [
                'slug' => 'branding',
                'items' => ['Logo', 'UI', 'Postingan', 'Twibbon'],
            ],
            'Presentasi & Personal' => [
                'slug' => 'presentasi',
                'items' => ['Keychain', 'Pin', 'Sticker', 'Presentasi', 'Scrapbook'],
            ],
        ];
        
        $categoryThumbs = [];
        foreach ($categoryGroups as $label => $group) {
            $thumbs = Product::where('is_active', true)
                ->where(function ($q) use ($group) {
                    foreach ($group['items'] as $keyword) {
                        $q->orWhere('name', 'ilike', "%{$keyword}%");
                    }
                })
                ->whereNotNull('thumbnail_url')
                ->latest()
                ->take(3)
                ->pluck('thumbnail_url')
                ->map(fn($url) => \App\Helpers\R2Helper::url($url))
                ->values()
                ->toArray();

            $categoryThumbs[$label] = $thumbs;
        }

        $reviews = \App\Models\Review::with(['customer'])
            ->where('rating', '>=', 4)
            ->latest()
            ->take(10)
            ->get()
            ->map(function ($review) {
                $customer = $review->customer;

                $name = $customer->full_name ?? $customer->username ?? 'Customer';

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

        return view('customer.beranda', compact(
            'popularProducts',
            'heroProducts',
            'categoryGroups',
            'categoryThumbs',
            'reviews'
        ));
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
            ->with(['product', 'productTier', 'designer', 'review'])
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