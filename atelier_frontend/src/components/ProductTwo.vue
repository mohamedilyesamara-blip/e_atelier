<template>
  <router-link class="no-link" :to="id ? { name: 'product.show', params: { id } } : '/shop'">
    <q-card flat class="my-card bg-white q-pa-sm full-height">
      <q-img v-if="image" :src="image" :srcset="srcset" :sizes="cardSizes" :alt="title" :ratio="5 / 6" />
      <div v-else class="product-placeholder flex flex-center bg-secondary">
        <q-icon name="image" size="40px" color="grey-6" />
      </div>
      <q-card-section class="q-pa-xs">
        <div class="q-pa-xs">
          <div class="ellipsis text-primary-1" :title="title">{{ title }}</div>
          <ProductPrice
            class="q-mt-xs"
            color="primary"
            :price="price"
            :current-price="currentPrice"
            :discount-percent="discountPercent"
          />
        </div>
        <!-- <div v-if="description" class="q-pb-md">{{ description }}</div> -->
        <!-- <div class="text-caption q-pb-sm">
          <div v-for="variant in variants" :key="variant.id">
            {{ variant.size }} · {{ variant.color }} · stock : {{ variant.stock }}
          </div>
          <div v-if="variants.length === 0">Aucune variante renseignée</div>
        </div> -->
        <q-card-actions align="center" class="product-two__actions">
          <!-- Dense on phones, where two cards share the row. -->
          <q-btn class="col-12" unelevated no-wrap :dense="$q.screen.xs" color="primary" icon="checkroom" :label="$t('common.see')" />
        </q-card-actions>
      </q-card-section>
    </q-card>
  </router-link>
</template>

<script>
import ProductPrice from 'components/ProductPrice.vue'
import { CARD_SIZES } from 'src/utils/products'

export default {
  name: 'ProductTwo',
  components: { ProductPrice },
  props: {
    title: {
      type: String,
      required: true
    },
    id: {
      type: Number,
      default: null
    },
    description: {
      type: String,
      default: ''
    },
    price: {
      type: [String, Number],
      required: true
    },
    // Promotional price, when the product is on sale.
    currentPrice: {
      type: [String, Number],
      default: null
    },
    discountPercent: {
      type: Number,
      default: null
    },
    image: {
      type: String,
      default: ''
    },
    // Medium and large photo, for high-density screens.
    srcset: {
      type: String,
      default: ''
    },
    variants: {
      type: Array,
      default: () => []
    },
  },
  setup () {
    return { cardSizes: CARD_SIZES }
  }
}
</script>

<style scoped>
.product-placeholder {
  aspect-ratio: 5 / 6;
}

@media (max-width: 599px) {
  .product-two__actions {
    padding: 4px 0;
  }
}
</style>
