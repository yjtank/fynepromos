<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Offer;
use App\Models\PurchaseOption;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicOfferController extends Controller
{
    public function index(Request $request): View
    {
        return $this->catalog($request);
    }

    public function featured(Request $request): View
    {
        return $this->catalog($request, featuredOnly: true);
    }

    public function category(Request $request, Category $category): View
    {
        abort_unless($category->active, 404);

        return $this->catalog($request, category: $category);
    }

    private function catalog(Request $request, bool $featuredOnly = false, ?Category $category = null): View
    {
        $search = trim($request->string('search')->toString());
        $activeCategory = $category ?? ($request->filled('category')
            ? Category::where('active', true)->find($request->integer('category'))
            : null);
        $categoryId = $activeCategory?->id;
        $showingFeatured = $featuredOnly || $request->boolean('featured');

        $offers = Offer::with(['category', 'store'])
            ->where('is_active', true)
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->when($search !== '', function ($query) use ($search) {
                foreach (preg_split('/\s+/', $search, flags: PREG_SPLIT_NO_EMPTY) as $term) {
                    $term = '%'.addcslashes($term, '\\%_').'%';

                    $query->where(fn ($searchQuery) => $searchQuery
                        ->where('title', 'like', $term)
                        ->orWhere('description', 'like', $term)
                        ->orWhere('coupon', 'like', $term)
                        ->orWhereHas('store', fn ($storeQuery) => $storeQuery->where('name', 'like', $term))
                        ->orWhereHas('purchaseOptions.store', fn ($storeQuery) => $storeQuery->where('name', 'like', $term))
                        ->orWhereHas('category', fn ($categoryQuery) => $categoryQuery->where('name', 'like', $term))
                    );
                }
            })
            ->when($categoryId, fn ($query) => $query->where('category_id', $categoryId))
            ->when($request->filled('store'), fn ($query) => $query->where(function ($storeQuery) use ($request) {
                $storeId = $request->integer('store');
                $storeQuery->where('store_id', $storeId)
                    ->orWhereHas('purchaseOptions', fn ($optionQuery) => $optionQuery->where('store_id', $storeId));
            }))
            ->when($showingFeatured, fn ($query) => $query->where('is_featured', true))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('home', [
            'offers' => $offers,
            'categories' => Category::where('active', true)->orderBy('name')->get(),
            'activeCategory' => $activeCategory,
            'showingFeatured' => $showingFeatured,
        ]);
    }

    public function show(Offer $offer): View
    {
        abort_unless($offer->is_active && ! $offer->isExpired(), 404);

        $offer->load(['category', 'store', 'purchaseOptions.store']);
        $purchaseOptions = collect([[
            'store_name' => $offer->store->name,
            'current_price' => (float) $offer->current_price,
            'old_price' => $offer->old_price !== null ? (float) $offer->old_price : null,
            'installment_count' => $offer->installment_count,
            'installment_amount' => $offer->installment_amount !== null
                ? (float) $offer->installment_amount
                : ($offer->installment_is_interest_free && $offer->installment_count
                    ? round((float) $offer->current_price / $offer->installment_count, 2)
                    : null),
            'installment_is_interest_free' => $offer->installment_is_interest_free,
            'installment_info' => $offer->installment_info,
            'coupon' => $offer->coupon,
            'url' => route('promos.click', $offer),
        ]])->concat($offer->purchaseOptions->map(fn (PurchaseOption $option) => [
            'store_name' => $option->store->name,
            'current_price' => (float) $option->current_price,
            'old_price' => $option->old_price !== null ? (float) $option->old_price : null,
            'installment_count' => $option->installment_count,
            'installment_amount' => $option->installment_amount !== null
                ? (float) $option->installment_amount
                : ($option->installment_is_interest_free && $option->installment_count
                    ? round((float) $option->current_price / $option->installment_count, 2)
                    : null),
            'installment_is_interest_free' => $option->installment_is_interest_free,
            'installment_info' => null,
            'coupon' => null,
            'url' => route('promos.purchase-option-click', [$offer, $option]),
        ]))->map(function (array $option): array {
            $option['installment_total'] = $option['installment_amount'] !== null && $option['installment_count']
                ? ($option['installment_is_interest_free']
                    ? $option['current_price']
                    : $option['installment_amount'] * $option['installment_count'])
                : null;

            return $option;
        })->values();

        return view('offers.public-show', [
            'offer' => $offer,
            'purchaseOptions' => $purchaseOptions,
            'categories' => Category::where('active', true)->orderBy('name')->get(),
        ]);
    }

    public function click(Offer $offer): RedirectResponse
    {
        abort_unless($offer->is_active && ! $offer->isExpired(), 404);
        $offer->increment('clicks_count');

        return redirect()->away($offer->purchase_url);
    }

    public function clickPurchaseOption(Offer $offer, PurchaseOption $purchaseOption): RedirectResponse
    {
        abort_unless($offer->is_active && ! $offer->isExpired(), 404);
        abort_unless((int) $purchaseOption->offer_id === (int) $offer->id, 404);

        $offer->increment('clicks_count');

        return redirect()->away($purchaseOption->purchase_url);
    }
}
