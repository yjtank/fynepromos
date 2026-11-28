<article class="purchase-option-fields" data-purchase-option>
    <header>
        <strong>Opção de compra</strong>
        <button type="button" class="purchase-option-remove" data-remove-purchase-option>Remover opção</button>
    </header>
    <div class="form-two-columns">
        <div class="form-field">
            <label for="purchase-option-{{ $index }}-store">Loja</label>
            <select id="purchase-option-{{ $index }}-store" name="purchase_options[{{ $index }}][store_id]" required>
                <option value="">Selecione uma loja</option>
                @foreach($stores as $store)
                    <option value="{{ $store->id }}" @selected(($purchaseOption['store_id'] ?? '') == $store->id)>{{ $store->name }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('purchase_options.'.$index.'.store_id')" />
        </div>
        <div class="form-field">
            <label for="purchase-option-{{ $index }}-url">Link da loja</label>
            <input id="purchase-option-{{ $index }}-url" type="url" name="purchase_options[{{ $index }}][purchase_url]" value="{{ $purchaseOption['purchase_url'] ?? '' }}" required placeholder="https://...">
            <x-input-error :messages="$errors->get('purchase_options.'.$index.'.purchase_url')" />
        </div>
    </div>
    <div class="form-two-columns">
        <div class="form-field">
            <label for="purchase-option-{{ $index }}-price">Preço à vista</label>
            <input id="purchase-option-{{ $index }}-price" type="text" inputmode="decimal" name="purchase_options[{{ $index }}][current_price]" value="{{ $purchaseOption['current_price'] ?? '' }}" required placeholder="Ex.: 2.000,00">
            <x-input-error :messages="$errors->get('purchase_options.'.$index.'.current_price')" />
        </div>
        <div class="form-field">
            <label for="purchase-option-{{ $index }}-old-price">Preço anterior <span>opcional</span></label>
            <input id="purchase-option-{{ $index }}-old-price" type="text" inputmode="decimal" name="purchase_options[{{ $index }}][old_price]" value="{{ $purchaseOption['old_price'] ?? '' }}" placeholder="Ex.: 2.500,00">
            <x-input-error :messages="$errors->get('purchase_options.'.$index.'.old_price')" />
        </div>
    </div>
    <div class="form-two-columns">
        <div class="form-field">
            <label for="purchase-option-{{ $index }}-count">Parcelas <span>opcional</span></label>
            <input id="purchase-option-{{ $index }}-count" type="number" min="2" max="24" name="purchase_options[{{ $index }}][installment_count]" value="{{ $purchaseOption['installment_count'] ?? '' }}" data-option-installment-count placeholder="Ex.: 12">
            <x-input-error :messages="$errors->get('purchase_options.'.$index.'.installment_count')" />
        </div>
        <div class="form-field" data-option-installment-amount-field>
            <label for="purchase-option-{{ $index }}-installment-amount">Valor de cada parcela <span>necessário com juros</span></label>
            <input id="purchase-option-{{ $index }}-installment-amount" type="text" inputmode="decimal" name="purchase_options[{{ $index }}][installment_amount]" value="{{ $purchaseOption['installment_amount'] ?? '' }}" data-option-installment-amount placeholder="Ex.: 199,90">
            <x-input-error :messages="$errors->get('purchase_options.'.$index.'.installment_amount')" />
        </div>
    </div>
    <label class="toggle-field">
        <input type="hidden" name="purchase_options[{{ $index }}][installment_is_interest_free]" value="0">
        <input type="checkbox" name="purchase_options[{{ $index }}][installment_is_interest_free]" value="1" data-option-interest-free @checked(array_key_exists('installment_is_interest_free', $purchaseOption) ? $purchaseOption['installment_is_interest_free'] : empty($purchaseOption['installment_count']))>
        <span class="toggle-control" aria-hidden="true"></span>
        <span><strong>Parcelamento sem juros</strong><small>O valor da parcela será calculado pelo preço à vista.</small></span>
    </label>
</article>
