<template>
  <div class="product-price">
    <span class="product-price__current" :class="color ? `text-${color}` : null">
      <span v-if="onSale" class="visually-hidden">{{ $t('price.sale') }}</span>
      {{ formatPrice(current) }}
    </span>
    <template v-if="onSale">
      <s class="product-price__original">
        <span class="visually-hidden">{{ $t('price.regular') }}</span>
        {{ formatPrice(regular) }}
      </s>
      <q-badge v-if="percent >= 1" color="negative" class="product-price__badge" :label="badgeLabel" />
    </template>
  </div>
</template>

<script>
import { computed } from 'vue'
import { formatPrice } from 'src/utils/products'

const NARROW_NBSP = String.fromCharCode(0x202f)

export default {
  name: 'ProductPrice',
  props: {
    // Regular price.
    price: {
      type: [String, Number],
      required: true
    },
    // Price actually charged, lower than `price` during a promotion.
    currentPrice: {
      type: [String, Number],
      default: null
    },
    discountPercent: {
      type: Number,
      default: null
    },
    // Quasar color of the current price, inherited when empty.
    color: {
      type: String,
      default: null
    },
  },
  setup(props) {
    const regular = computed(() => Number(props.price ?? 0))
    const current = computed(() => (props.currentPrice === null ? regular.value : Number(props.currentPrice)))
    const onSale = computed(() => current.value < regular.value)

    // As computed by the API: rounded down (past float noise) and kept between 1 and 99.
    const percent = computed(() => props.discountPercent
      ?? Math.max(1, Math.min(99, Math.floor(Number(((1 - current.value / regular.value) * 100).toFixed(6))))))

    // Narrow no-break space, as in "-20 %".
    const badgeLabel = computed(() => `-${percent.value}${NARROW_NBSP}%`)

    return { regular, current, onSale, percent, badgeLabel, formatPrice }
  }
}
</script>

<style scoped>
.product-price {
  display: inline-flex;
  flex-wrap: wrap;
  align-items: center;
  column-gap: 0.5em;
  row-gap: 2px;
}

.product-price__current {
  font-weight: 500;
}

.product-price__original {
  font-size: 0.85em;
  font-weight: normal;
  opacity: 0.65;
}

.product-price__badge {
  font-size: max(12px, 0.6em);
  line-height: 1.2;
}

.visually-hidden {
  position: absolute;
  width: 1px;
  height: 1px;
  overflow: hidden;
  clip: rect(0 0 0 0);
  white-space: nowrap;
}
</style>
