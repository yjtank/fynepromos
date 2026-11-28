<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Offer;
use App\Models\PurchaseOption;
use App\Models\Store;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OfferController extends Controller
{
    public function index(): View
    {
        return view('offers.index', [
            'offers' => Offer::with(['category', 'store'])->withCount('purchaseOptions')->latest()->paginate(10),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return view('offers.create', $this->formData());
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        [$data, $purchaseOptions] = $this->validated($request);
        $data = $this->withImage($request, $data);
        $data['slug'] = $this->uniqueSlug($data['title']);
        DB::transaction(function () use ($data, $purchaseOptions): void {
            $offer = Offer::create($data);
            $this->savePurchaseOptions($offer, $purchaseOptions);
        });

        return to_route('offers.index')->with('status', 'Oferta criada com sucesso.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Offer $offer): View
    {
        return view('offers.show', compact('offer'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Offer $offer): View
    {
        return view('offers.edit', array_merge([
            'offer' => $offer->load('purchaseOptions'),
        ], $this->formData($offer)));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Offer $offer): RedirectResponse
    {
        [$data, $purchaseOptions] = $this->validated($request);
        $data = $this->withImage($request, $data, $offer);
        $data['slug'] = $offer->title !== $data['title'] ? $this->uniqueSlug($data['title'], $offer->id) : $offer->slug;
        DB::transaction(function () use ($offer, $data, $purchaseOptions): void {
            $offer->update($data);
            $this->savePurchaseOptions($offer, $purchaseOptions);
        });

        return to_route('offers.index')->with('status', 'Oferta atualizada com sucesso.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Offer $offer): RedirectResponse
    {
        $this->deleteStoredImage($offer->image_url);
        $offer->delete();

        return to_route('offers.index')->with('status', 'Oferta removida com sucesso.');
    }

    private function formData(?Offer $offer = null): array
    {
        $stores = Store::where('active', true);
        if ($offer) {
            $stores->orWhereIn('id', $offer->purchaseOptions()->pluck('store_id')->push($offer->store_id));
        }

        return [
            'categories' => Category::where('active', true)->orderBy('name')->get(),
            'stores' => $stores->orderBy('name')->get(),
        ];
    }

    private function validated(Request $request): array
    {
        foreach (['current_price', 'old_price', 'installment_amount'] as $field) {
            $request->merge([$field => $this->normalizeBrazilianAmount($request->input($field))]);
        }

        $purchaseOptionInputs = $request->input('purchase_options', []);
        if (is_array($purchaseOptionInputs)) {
            foreach ($purchaseOptionInputs as $index => $purchaseOption) {
                if (! is_array($purchaseOption)) {
                    continue;
                }

                foreach (['current_price', 'old_price', 'installment_amount'] as $field) {
                    $purchaseOptionInputs[$index][$field] = $this->normalizeBrazilianAmount($purchaseOption[$field] ?? null);
                }
            }
        }
        $request->merge(['purchase_options' => $purchaseOptionInputs]);

        $installmentAmountRules = ['nullable', 'numeric', 'decimal:0,2', 'min:0'];
        if ($request->filled('installment_count') && ! $request->boolean('installment_is_interest_free')) {
            array_unshift($installmentAmountRules, 'required');
        }

        $validationRules = [
            'category_id' => ['required', 'exists:categories,id'],
            'store_id' => ['required', 'exists:stores,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'image_url' => ['nullable', 'url', 'max:2048'],
            'image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,avif', 'max:4096'],
            'current_price' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'old_price' => ['nullable', 'numeric', 'decimal:0,2', 'min:0'],
            'installment_count' => ['nullable', 'integer', 'min:2', 'max:24'],
            'installment_is_interest_free' => ['boolean'],
            'installment_amount' => $installmentAmountRules,
            'coupon' => ['nullable', 'string', 'max:255'],
            'purchase_url' => ['required', 'url', 'max:2048'],
            'expires_at' => ['nullable', 'date'],
            'is_featured' => ['boolean'],
            'is_active' => ['boolean'],
            'purchase_options' => ['nullable', 'array'],
            'purchase_options.*.store_id' => ['required', 'exists:stores,id'],
            'purchase_options.*.current_price' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'purchase_options.*.old_price' => ['nullable', 'numeric', 'decimal:0,2', 'min:0'],
            'purchase_options.*.purchase_url' => ['required', 'url', 'max:2048'],
            'purchase_options.*.installment_count' => ['nullable', 'integer', 'min:2', 'max:24'],
            'purchase_options.*.installment_is_interest_free' => ['boolean'],
            'purchase_options.*.installment_amount' => ['nullable', 'numeric', 'decimal:0,2', 'min:0'],
        ];

        if (is_array($purchaseOptionInputs)) {
            foreach ($purchaseOptionInputs as $index => $purchaseOption) {
                if (
                    is_array($purchaseOption)
                    && ! empty($purchaseOption['installment_count'])
                    && empty($purchaseOption['installment_is_interest_free'])
                ) {
                    $validationRules["purchase_options.{$index}.installment_amount"] = [
                        'required',
                        'numeric',
                        'decimal:0,2',
                        'min:0',
                    ];
                }
            }
        }

        $data = $request->validate($validationRules) + [
            'installment_is_interest_free' => $request->boolean('installment_is_interest_free'),
            'is_featured' => $request->boolean('is_featured'),
            'is_active' => $request->boolean('is_active'),
        ];

        $count = (int) ($data['installment_count'] ?? 0);
        $interestFree = $request->boolean('installment_is_interest_free');
        $data['installment_count'] = $count ?: null;
        $data['installment_is_interest_free'] = $count > 0 && $interestFree;
        $data['installment_amount'] = match (true) {
            $count === 0 => null,
            $interestFree => number_format(round(((float) $data['current_price']) * 100 / $count) / 100, 2, '.', ''),
            default => $data['installment_amount'],
        };
        $data['installment_info'] = $count
            ? $this->installmentInfo($count, $interestFree, (float) $data['installment_amount'])
            : null;

        $purchaseOptions = $data['purchase_options'] ?? [];
        unset($data['purchase_options']);

        return [$data, $purchaseOptions];
    }

    private function savePurchaseOptions(Offer $offer, array $purchaseOptions): void
    {
        $offer->purchaseOptions()->delete();

        foreach ($purchaseOptions as $purchaseOption) {
            $count = (int) ($purchaseOption['installment_count'] ?? 0);
            $interestFree = (bool) ($purchaseOption['installment_is_interest_free'] ?? false);
            $price = (float) $purchaseOption['current_price'];

            $offer->purchaseOptions()->create([
                'store_id' => $purchaseOption['store_id'],
                'current_price' => $price,
                'old_price' => $purchaseOption['old_price'] ?? null,
                'purchase_url' => $purchaseOption['purchase_url'],
                'installment_count' => $count ?: null,
                'installment_is_interest_free' => $count > 0 && $interestFree,
                'installment_amount' => match (true) {
                    $count === 0 => null,
                    $interestFree => number_format(round($price * 100 / $count) / 100, 2, '.', ''),
                    default => $purchaseOption['installment_amount'],
                },
            ]);
        }
    }

    private function normalizeBrazilianAmount(mixed $value): mixed
    {
        if (! \is_string($value)) {
            return $value;
        }

        $value = preg_replace('/\s+/', '', trim($value));
        if ($value === '') {
            return null;
        }

        if (str_contains($value, ',')) {
            if (preg_match('/^(?:\d{1,3}(?:\.\d{3})+|\d+)(?:,\d{1,2})$/', $value)) {
                return str_replace(',', '.', str_replace('.', '', $value));
            }

            return $value;
        }

        if (preg_match('/^\d{1,3}(?:\.\d{3})+$/', $value)) {
            return str_replace('.', '', $value);
        }

        return $value;
    }

    private function installmentInfo(int $count, bool $interestFree, float $installmentAmount): string
    {
        $label = $count.'x de R$ '.number_format($installmentAmount, 2, ',', '.');
        $label .= $interestFree ? ' sem juros' : ' com juros';

        return $label;
    }

    private function withImage(Request $request, array $data, ?Offer $offer = null): array
    {
        unset($data['image_file']);

        if ($request->hasFile('image_file')) {
            $this->deleteStoredImage($offer?->image_url);
            $data['image_url'] = Storage::disk('public')->url(
                $request->file('image_file')->store('offers', 'public')
            );

            return $data;
        }

        if ($request->filled('image_url')) {
            if ($request->string('image_url')->toString() !== $offer?->image_url) {
                $this->deleteStoredImage($offer?->image_url);
            }

            return $data;
        }

        if ($offer) {
            unset($data['image_url']);
        }

        return $data;
    }

    private function deleteStoredImage(?string $imageUrl): void
    {
        if (! $imageUrl || ! Str::startsWith($imageUrl, '/storage/')) {
            return;
        }

        Storage::disk('public')->delete(Str::after($imageUrl, '/storage/'));
    }

    private function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'oferta';
        $slug = $base;
        $counter = 2;
        while (Offer::where('slug', $slug)->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }
}
