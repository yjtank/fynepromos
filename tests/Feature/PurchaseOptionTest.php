<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Offer;
use App\Models\PurchaseOption;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseOptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_add_store_options_and_public_page_compares_payment_modes_separately(): void
    {
        $category = Category::create(['name' => 'Tecnologia', 'slug' => 'tecnologia']);
        $mainStore = Store::create(['name' => 'Loja principal', 'slug' => 'loja-principal']);
        $otherStore = Store::create(['name' => 'Outra loja', 'slug' => 'outra-loja']);

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('offers.create'))
            ->assertOk()
            ->assertSee('offer-form-column', false)
            ->assertSee('data-purchase-option-template', false)
            ->assertSee('data-remove-purchase-option', false)
            ->assertSee('Remover opção');

        $this->actingAs($admin)
            ->post(route('offers.store'), [
                'category_id' => $category->id,
                'store_id' => $mainStore->id,
                'title' => 'Produto comparável',
                'current_price' => '2.500,00',
                'purchase_url' => 'https://principal.example/produto',
                'purchase_options' => [
                    [
                        'store_id' => $otherStore->id,
                        'current_price' => '2.400,00',
                        'purchase_url' => 'https://outra.example/produto',
                        'installment_count' => '10',
                        'installment_amount' => '260,00',
                    ],
                ],
                'is_active' => '1',
            ])->assertRedirect(route('offers.index'));

        $offer = Offer::sole();
        $purchaseOption = PurchaseOption::sole();
        $this->assertSame((int) $offer->id, (int) $purchaseOption->offer_id);
        $this->assertSame('2400.00', $purchaseOption->current_price);
        $this->assertSame('260.00', $purchaseOption->installment_amount);

        $this->actingAs($admin)
            ->get(route('offers.edit', $offer))
            ->assertOk()
            ->assertSee('data-remove-purchase-option', false)
            ->assertSee('Remover opção');

        $this->get(route('promos.show', $offer))
            ->assertOk()
            ->assertSee('Ir para loja')
            ->assertSee(route('promos.click', $offer), false)
            ->assertSee('Outra loja')
            ->assertDontSee('Loja principal')
            ->assertSee('R$ 2.500,00', false)
            ->assertSee('R$ 2.400,00', false)
            ->assertSee('data-price-panel="cash"', false)
            ->assertSee('data-price-panel="installments" hidden', false)
            ->assertSee('R$ 2.600,00', false)
            ->assertSee('10x de R$ 260,00', false)
            ->assertSee('Com juros', false)
            ->assertDontSee('Total parcelado', false);

        $this->get(route('promos.index', ['search' => 'Outra loja']))
            ->assertOk()
            ->assertSee('Produto comparável');
        $this->get(route('promos.index', ['store' => $otherStore->id]))
            ->assertOk()
            ->assertSee('Produto comparável');

        $this->get(route('promos.purchase-option-click', [$offer, $purchaseOption]))
            ->assertRedirect('https://outra.example/produto');
        $this->get(route('promos.click', $offer))
            ->assertRedirect('https://principal.example/produto');
        $this->assertDatabaseHas('offers', [
            'id' => $offer->id,
            'clicks_count' => 2,
        ]);

        $this->actingAs($admin)->put(route('offers.update', $offer), [
            'category_id' => $category->id,
            'store_id' => $mainStore->id,
            'title' => 'Produto comparável',
            'current_price' => '2.500,00',
            'purchase_url' => 'https://principal.example/produto',
            'purchase_options' => [
                [
                    'store_id' => $otherStore->id,
                    'current_price' => '2.350,00',
                    'purchase_url' => 'https://outra.example/produto-atualizado',
                ],
            ],
            'is_active' => '1',
        ])->assertRedirect(route('offers.index'));

        $this->assertDatabaseCount('purchase_options', 1);
        $updatedOption = PurchaseOption::sole();
        $this->assertSame('2350.00', $updatedOption->current_price);
        $this->assertSame('https://outra.example/produto-atualizado', $updatedOption->purchase_url);
    }

    public function test_interest_charged_purchase_option_requires_installment_amount(): void
    {
        $category = Category::create(['name' => 'Tecnologia', 'slug' => 'tecnologia']);
        $mainStore = Store::create(['name' => 'Loja principal', 'slug' => 'loja-principal']);
        $otherStore = Store::create(['name' => 'Outra loja', 'slug' => 'outra-loja']);

        $this->actingAs(User::factory()->admin()->create())
            ->from(route('offers.create'))
            ->post(route('offers.store'), [
                'category_id' => $category->id,
                'store_id' => $mainStore->id,
                'title' => 'Produto com opção sem parcela informada',
                'current_price' => '2.500,00',
                'purchase_url' => 'https://principal.example/produto',
                'purchase_options' => [
                    [
                        'store_id' => $otherStore->id,
                        'current_price' => '2.400,00',
                        'purchase_url' => 'https://outra.example/produto',
                        'installment_count' => '10',
                    ],
                ],
            ])->assertSessionHasErrors('purchase_options.0.installment_amount');

        $this->assertDatabaseCount('offers', 0);
    }
}
