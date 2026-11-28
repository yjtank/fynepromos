@extends('layouts.public')

@section('title', $offer->title)

@section('content')
    @php
        $hasPrimaryInstallments = $offer->installment_count || $offer->installment_info;
        $primaryInstallmentAmount = $offer->installment_amount !== null
            ? (float) $offer->installment_amount
            : ($offer->installment_is_interest_free && $offer->installment_count
                ? round((float) $offer->current_price / $offer->installment_count, 2)
                : null);
        $primaryInstallmentTotal = $primaryInstallmentAmount !== null && $offer->installment_count
            ? ($offer->installment_is_interest_free
                ? (float) $offer->current_price
                : $primaryInstallmentAmount * $offer->installment_count)
            : null;
        $cashOptions = $purchaseOptions->sortBy('current_price');
        $installmentOptions = $purchaseOptions
            ->filter(fn ($option) => $option['installment_count'] || $option['installment_info'])
            ->sortBy(fn ($option) => $option['installment_total'] ?? PHP_INT_MAX);
    @endphp

    <div class="container product-page">
        <nav class="product-breadcrumb" aria-label="Caminho da página">
            <a href="{{ route('promos.index') }}">Promoções</a>
            <svg aria-hidden="true" viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></svg>
            <a href="{{ route('promos.category', $offer->category) }}">{{ $offer->category->name }}</a>
            <svg aria-hidden="true" viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></svg>
            <span>{{ $offer->title }}</span>
        </nav>

        <article class="product-hero">
            <section class="product-gallery" aria-label="Imagem do produto">
                <div class="product-gallery-main {{ $offer->image_url ? '' : 'is-empty' }}">
                    @if($offer->image_url)
                        <img src="{{ $offer->image_url }}" alt="{{ $offer->title }}">
                    @else
                        <svg aria-hidden="true" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9" r="1.4"/><path d="m21 15-4.6-4.6L6 20"/></svg>
                    @endif
                </div>
            </section>

            <section class="product-summary">
                <p class="product-category">{{ $offer->category->name }}</p>
                <h1>{{ $offer->title }}</h1>
                <p class="product-summary-note">Compare preços e condições de pagamento nas lojas disponíveis.</p>
                <div class="product-primary-purchase" data-price-switcher>
                    <div class="product-price-tabs" aria-label="Pagamento da loja principal">
                        <button type="button" class="is-active" data-price-mode="cash" aria-pressed="true">À vista</button>
                        @if($hasPrimaryInstallments)
                            <button type="button" data-price-mode="installments" aria-pressed="false">Parcelado</button>
                        @endif
                    </div>
                    <div class="product-price-card">
                        <div class="product-price-panel" data-price-panel="cash">
                            @if($offer->old_price)<del>R$ {{ number_format((float) $offer->old_price, 2, ',', '.') }}</del>@endif
                            <strong class="product-current-price">R$ {{ number_format((float) $offer->current_price, 2, ',', '.') }}</strong>
                            <span>À vista</span>
                        </div>
                        @if($hasPrimaryInstallments)
                            <div class="product-price-panel product-price-panel--installments" data-price-panel="installments" hidden>
                                @if($primaryInstallmentAmount !== null && $offer->installment_count)
                                    <strong class="product-current-price">R$ {{ number_format($primaryInstallmentTotal, 2, ',', '.') }}</strong>
                                    <span>{{ $offer->installment_count }}x de R$ {{ number_format($primaryInstallmentAmount, 2, ',', '.') }}</span>
                                    <small>{{ $offer->installment_is_interest_free ? 'Sem juros' : 'Com juros' }}</small>
                                @else
                                    <strong class="product-current-price">{{ $offer->installment_info ?? $offer->installment_count.' parcelas' }}</strong>
                                    <span>Consulte as condições da loja</span>
                                @endif
                            </div>
                        @endif
                        @if($offer->coupon)
                            <div class="product-coupon">
                                <span>Cupom disponível</span>
                                <strong>{{ $offer->coupon }}</strong>
                                <button type="button" data-copy="{{ $offer->coupon }}">Copiar</button>
                            </div>
                        @endif
                    </div>
                </div>
                <a href="{{ route('promos.click', $offer) }}" class="button product-cta">Ir para loja</a>
            </section>
        </article>

        <nav class="product-tabs" aria-label="Seções do produto">
            <a href="#oferta" class="is-active">Opções de compra</a>
            @if($offer->description)<a href="#detalhes">Detalhes</a>@endif
        </nav>

        <section id="oferta" class="product-offer-section" data-purchase-comparison data-price-switcher>
            <header>
                <div><span class="section-kicker">Opções de compra</span><h2>Compare preços e lojas</h2></div>
                <div class="product-price-tabs" aria-label="Tipo de preço" data-price-tabs>
                    <button type="button" class="is-active" data-price-mode="cash" aria-pressed="true">À vista</button>
                    @if($installmentOptions->isNotEmpty())
                        <button type="button" data-price-mode="installments" aria-pressed="false">Parcelado</button>
                    @endif
                </div>
            </header>
            <div class="purchase-comparison-list" data-price-panel="cash">
                @forelse($cashOptions as $option)
                    <article class="purchase-comparison-row">
                        <div class="purchase-comparison-store">
                            <span class="section-kicker">Loja</span>
                            <strong>{{ $option['store_name'] }}</strong>
                            @if($option['coupon'])
                                <span class="purchase-comparison-coupon">Cupom {{ $option['coupon'] }}</span>
                            @endif
                        </div>
                        <div class="purchase-comparison-price">
                            @if($option['old_price'])<del>R$ {{ number_format($option['old_price'], 2, ',', '.') }}</del>@endif
                            <strong>R$ {{ number_format($option['current_price'], 2, ',', '.') }}</strong>
                            <span>À vista</span>
                        </div>
                        <a href="{{ $option['url'] }}" class="button button--quiet">Ver oferta</a>
                    </article>
                @empty
                    <p class="purchase-comparison-empty">Nenhuma opção à vista disponível.</p>
                @endforelse
            </div>
            @if($installmentOptions->isNotEmpty())
                <div class="purchase-comparison-list" data-price-panel="installments" hidden>
                    @foreach($installmentOptions as $option)
                        <article class="purchase-comparison-row purchase-comparison-row--installments">
                            <div class="purchase-comparison-store">
                                <span class="section-kicker">Loja</span>
                                <strong>{{ $option['store_name'] }}</strong>
                                @if($option['coupon'])
                                    <span class="purchase-comparison-coupon">Cupom {{ $option['coupon'] }}</span>
                                @endif
                            </div>
                            <div class="purchase-comparison-price">
                                @if($option['installment_amount'] !== null && $option['installment_count'])
                                    <strong>R$ {{ number_format($option['installment_total'], 2, ',', '.') }}</strong>
                                    <span>{{ $option['installment_count'] }}x de R$ {{ number_format($option['installment_amount'], 2, ',', '.') }}</span>
                                    <small>{{ $option['installment_is_interest_free'] ? 'Sem juros' : 'Com juros' }}</small>
                                @else
                                    <strong>{{ $option['installment_info'] }}</strong>
                                    <span>Consulte as condições da loja</span>
                                @endif
                            </div>
                            <a href="{{ $option['url'] }}" class="button button--quiet">Ver oferta</a>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        @if($offer->description)
            <section id="detalhes" class="product-details-section">
                <span class="section-kicker">Informações</span>
                <h2>Detalhes do produto</h2>
                <p>{{ $offer->description }}</p>
            </section>
        @endif
    </div>
@endsection
