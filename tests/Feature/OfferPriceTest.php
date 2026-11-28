<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Offer;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OfferPriceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_save_brazilian_prices_and_interest_installment_amount(): void
    {
        $category = Category::create(['name' => 'Tecnologia', 'slug' => 'tecnologia']);
        $store = Store::create(['name' => 'Loja teste', 'slug' => 'loja-teste']);

        $this->actingAs(User::factory()->admin()->create())->post(route('offers.store'), [
            'category_id' => $category->id,
            'store_id' => $store->id,
            'title' => 'Produto parcelado com juros',
            'current_price' => '2.000,50',
            'old_price' => '3.500,00',
            'installment_count' => '12',
            'installment_amount' => '200,75',
            'coupon' => '',
            'purchase_url' => 'https://example.com/produto',
            'is_active' => '1',
        ])->assertRedirect(route('offers.index'));

        $offer = Offer::sole();
        $this->assertSame('2000.50', $offer->current_price);
        $this->assertSame('3500.00', $offer->old_price);
        $this->assertSame('200.75', $offer->installment_amount);
        $this->assertFalse($offer->installment_is_interest_free);

        $this->get(route('promos.show', $offer))
            ->assertOk()
            ->assertSee('12x de R$ 200,75', false)
            ->assertSee('Total parcelado: R$ 2.409,00', false)
            ->assertSee('Com juros', false);
    }

    public function test_interest_free_installment_amount_is_calculated_and_interest_requires_a_value(): void
    {
        $category = Category::create(['name' => 'Tecnologia', 'slug' => 'tecnologia']);
        $store = Store::create(['name' => 'Loja teste', 'slug' => 'loja-teste']);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('offers.store'), [
            'category_id' => $category->id,
            'store_id' => $store->id,
            'title' => 'Produto sem juros',
            'current_price' => '2.000',
            'installment_count' => '4',
            'installment_is_interest_free' => '1',
            'purchase_url' => 'https://example.com/sem-juros',
            'is_active' => '1',
        ])->assertRedirect(route('offers.index'));

        $interestFreeOffer = Offer::where('title', 'Produto sem juros')->sole();
        $this->assertSame('500.00', $interestFreeOffer->installment_amount);

        $this->actingAs($admin)->from(route('offers.create'))->post(route('offers.store'), [
            'category_id' => $category->id,
            'store_id' => $store->id,
            'title' => 'Produto com juros sem valor',
            'current_price' => '2.000,00',
            'installment_count' => '4',
            'purchase_url' => 'https://example.com/com-juros',
            'is_active' => '1',
        ])->assertSessionHasErrors('installment_amount');
    }
}
