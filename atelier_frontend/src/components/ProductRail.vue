<template>
  <!-- Rangée de produits qui défile horizontalement : au doigt sur mobile, avec les flèches sur ordinateur. -->
  <div class="product-rail" role="region" :aria-label="label">
    <div ref="track" class="product-rail__track" @scroll.passive="updateArrows">
      <div v-for="product in products" :key="product.id" class="product-rail__cell">
        <ProductTwo
          :id="product.id"
          :title="product.title"
          :image="product.image"
          :srcset="product.imageSrcset"
          :price="product.price"
          :current-price="product.currentPrice"
          :discount-percent="product.discountPercent"
        />
      </div>
    </div>

    <q-btn
      v-show="canGoBack"
      round
      unelevated
      color="white"
      text-color="primary"
      class="product-rail__arrow product-rail__arrow--start gt-xs rtl-flip"
      icon="chevron_left"
      :aria-label="$t('home.rail.previous')"
      @click="scrollByPage(-1)"
    />
    <q-btn
      v-show="canGoForward"
      round
      unelevated
      color="white"
      text-color="primary"
      class="product-rail__arrow product-rail__arrow--end gt-xs rtl-flip"
      icon="chevron_right"
      :aria-label="$t('home.rail.next')"
      @click="scrollByPage(1)"
    />
  </div>
</template>

<script>
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useQuasar } from 'quasar'
import ProductTwo from 'components/ProductTwo.vue'

export default {
  name: 'ProductRail',
  components: { ProductTwo },
  props: {
    // Product cards, as built by productCard().
    products: { type: Array, required: true },
    // Accessible name of the rail (the section title).
    label: { type: String, default: '' },
  },
  setup(props) {
    const $q = useQuasar()
    const track = ref(null)
    const canGoBack = ref(false)
    const canGoForward = ref(false)

    // In RTL, scrollLeft runs from 0 down to negative values: Math.abs() gives the distance from the start.
    const updateArrows = () => {
      const el = track.value
      if (!el) return

      const scrolled = Math.abs(el.scrollLeft)
      canGoBack.value = scrolled > 4
      canGoForward.value = scrolled + el.clientWidth < el.scrollWidth - 4
    }

    // Scrolls by almost a full view, towards the end (1) or the start (-1), whatever the reading direction.
    const scrollByPage = (direction) => {
      const el = track.value
      const sign = $q.lang.rtl ? -1 : 1
      el.scrollBy({ left: direction * sign * el.clientWidth * 0.9, behavior: 'smooth' })
    }

    let observer = null
    onMounted(() => {
      updateArrows()
      observer = new ResizeObserver(updateArrows)
      observer.observe(track.value)
    })
    onBeforeUnmount(() => observer?.disconnect())

    watch(() => props.products, async () => {
      await nextTick()
      updateArrows()
    })
    // Switching to or from Arabic reverses the rail: back to its start.
    watch(() => $q.lang.rtl, async () => {
      await nextTick()
      track.value.scrollLeft = 0
      updateArrows()
    })

    return { track, canGoBack, canGoForward, updateArrows, scrollByPage }
  },
}
</script>

<style scoped lang="scss">
.product-rail {
  position: relative;
}

.product-rail__track {
  display: flex;
  overflow-x: auto;
  scroll-snap-type: x mandatory;
  scroll-padding-inline: 8px;
  padding: 0 0 8px;
  scrollbar-width: none;
  -webkit-overflow-scrolling: touch;

  &::-webkit-scrollbar {
    display: none;
  }
}

/* Four cards on desktops, three on tablets, two and a peek of the next one on phones (it shows the row scrolls). */
.product-rail__cell {
  flex: 0 0 25%;
  /* Without it, a long title (kept on one line) widens its card, and the whole row grows with it. */
  min-width: 0;
  padding: 8px;
  scroll-snap-align: start;

  /* The card link fills the cell, so every card of the row has the same height. */
  > a {
    display: block;
    height: 100%;
  }
}

@media (max-width: 1023px) {
  .product-rail__cell {
    flex-basis: 33.333%;
  }
}

@media (max-width: 599px) {
  .product-rail__cell {
    flex-basis: 43%;
    padding: 4px;
  }
}

.product-rail__arrow {
  position: absolute;
  top: 40%;
  transform: translateY(-50%);
  z-index: 1;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.18);
}

.product-rail__arrow--start {
  left: 4px;
}

.product-rail__arrow--end {
  right: 4px;
}
</style>
