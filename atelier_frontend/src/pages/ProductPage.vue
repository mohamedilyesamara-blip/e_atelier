<template>
  <q-page class="q-px-md q-py-lg">
    <div class="product-container">
      <q-breadcrumbs class="q-mb-lg text-grey-7" active-color="primary">
        <q-breadcrumbs-el :label="$t('nav.home')" icon="home" to="/" />
        <q-breadcrumbs-el :label="$t('nav.shop')" to="/shop" />
        <q-breadcrumbs-el
          v-if="product?.category"
          :label="product.category.name"
          :to="{ path: '/shop', query: { categorie: product.category.slug } }"
        />
        <q-breadcrumbs-el v-if="product" :label="product.title" />
      </q-breadcrumbs>

      <!-- Chargement -->
      <div v-if="loading" class="row q-col-gutter-xl">
        <div class="col-12 col-md-6">
          <q-skeleton class="product-media rounded-borders" square />
        </div>
        <div class="col-12 col-md-6">
          <q-skeleton type="text" class="text-h4" width="70%" />
          <q-skeleton type="text" class="text-h5 q-mt-sm" width="30%" />
          <q-skeleton type="text" class="q-mt-lg" />
          <q-skeleton type="text" width="85%" />
          <q-skeleton type="QBtn" class="q-mt-xl" width="100%" height="48px" />
        </div>
      </div>

      <!-- Erreur -->
      <div v-else-if="error" class="column items-center text-center q-pa-xl">
        <q-icon name="sentiment_dissatisfied" size="64px" color="grey-5" />
        <div class="text-h6 q-mt-md">{{ $t(error) }}</div>
        <div class="row q-gutter-sm q-mt-lg">
          <q-btn flat color="primary" class="rtl-flip" icon="arrow_back" :label="$t('common.backToShop')" to="/shop" />
          <q-btn
            v-if="canRetry"
            unelevated
            color="primary"
            icon="refresh"
            :label="$t('common.retry')"
            @click="fetchProduct(route.params.id)"
          />
        </div>
      </div>

      <!-- Produit -->
      <div v-else-if="product" class="row q-col-gutter-xl">
        <div class="col-12 col-md-6">
          <q-carousel
            v-if="images.length"
            v-model="slide"
            v-model:fullscreen="fullscreen"
            swipeable
            animated
            :arrows="images.length > 1"
            :infinite="images.length > 1"
            control-color="primary"
            class="product-media bg-secondary rounded-borders"
            control-type="regular"
            control-text-color="secondary"
          >
            <q-carousel-slide v-for="(image, index) in images" :key="image.lg" :name="index" class="q-pa-none">
              <q-img :src="image.lg" :alt="$t('product.photoAlt', { title: product.title, n: index + 1 })" fit="contain" class="full-height" />
            </q-carousel-slide>

            <template #control>
              <q-carousel-control position="top-right" :offset="[12, 12]">
                <q-btn
                  round
                  dense
                  unelevated
                  color="white"
                  text-color="primary"
                  :icon="fullscreen ? 'fullscreen_exit' : 'fullscreen'"
                  :aria-label="fullscreen ? $t('product.exitFullscreen') : $t('product.enlarge')"
                  @click="fullscreen = !fullscreen"
                />
              </q-carousel-control>
            </template>
          </q-carousel>
          <div v-else class="product-media column flex-center bg-secondary rounded-borders text-grey-7">
            <q-icon name="image_not_supported" size="48px" />
            <div class="q-mt-sm">{{ $t('product.noImage') }}</div>
          </div>

          <!-- Miniatures -->
          <div v-if="images.length > 1" class="row justify-center q-gutter-sm q-mt-sm">
            <button
              v-for="(image, index) in images"
              :key="image.sm"
              type="button"
              class="thumbnail bg-secondary rounded-borders"
              :class="{ 'thumbnail--active': slide === index }"
              :aria-label="$t('product.seePhoto', { n: index + 1 })"
              :aria-pressed="slide === index"
              @click="slide = index"
            >
              <q-img :src="image.sm" :alt="$t('product.thumbnailAlt', { title: product.title, n: index + 1 })" fit="cover" class="full-height" />
            </button>
          </div>
        </div>

        <div class="col-12 col-md-6">
          <div class="product-info">
            <router-link
              v-if="product.category"
              class="category-link text-overline text-grey-7"
              :to="{ path: '/shop', query: { categorie: product.category.slug } }"
            >
              {{ product.category.name }}
            </router-link>
            <h1 class="text-h4 text-primary q-my-none">{{ product.title }}</h1>
            <ProductPrice
              class="text-h5 q-mt-sm"
              :price="product.price"
              :current-price="product.current_price"
              :discount-percent="product.discount_percent"
            />
            <div v-if="saleEndsAt" class="row items-center q-gutter-x-xs text-negative q-mt-xs">
              <q-icon name="schedule" size="18px" />
              <span>{{ $t('product.saleEndsAt', { date: saleEndsAt }) }}</span>
            </div>


            <!-- Description -->
            <q-list v-if="product.description" class="q-mt-xs text-primary-1" separator>
              <q-expansion-item
                default-opened
                :label="$t('product.description')"
                header-class="text-subtitle1 q-px-none"
              >
                <p class="q-mb-md description">{{ product.description }}</p>
              </q-expansion-item>
            </q-list>

            <q-separator class="q-my-lg" />

            <!-- Taille -->
            <div v-if="sizeOptions.length">
              <div class="row items-center justify-between q-mb-sm">
                <div class="text-subtitle1">
                  {{ $t('product.size') }} <span class="text-weight-medium">{{ selectedSize || '—' }}</span>
                </div>
              </div>
              <div class="row q-gutter-sm">
                <q-btn
                  v-for="size in sizeOptions"
                  :key="size.value"
                  :label="size.value"
                  no-caps
                  unelevated
                  class="size-btn"
                  :class="{ 'size-btn--unavailable': !size.available }"
                  :color="selectedSize === size.value ? 'primary' : 'grey-2'"
                  :text-color="selectedSize === size.value ? 'white' : 'dark'"
                  :aria-pressed="selectedSize === size.value"
                  :title="size.available ? size.value : $t('product.sizeSoldOut', { size: size.value })"
                  @click="selectSize(size.value)"
                />
              </div>
            </div>

            <!-- Couleur -->
            <div v-if="colorOptions.length" class="q-mt-lg">
              <div class="text-subtitle1 q-mb-sm">
                {{ $t('product.color') }} <span class="text-weight-medium">{{ selectedColor || '—' }}</span>
              </div>
              <div class="row q-gutter-sm">
                <button
                  v-for="color in colorOptions"
                  :key="color.value"
                  type="button"
                  class="color-swatch"
                  :class="{
                    'color-swatch--selected': selectedColor === color.value,
                    'color-swatch--unavailable': !color.available,
                  }"
                  :style="{ backgroundColor: color.hex }"
                  :aria-label="color.available ? color.value : $t('product.colorUnavailable', { color: color.value })"
                  :aria-pressed="selectedColor === color.value"
                  @click="selectColor(color.value)"
                >
                  <q-tooltip>{{ color.available ? color.value : $t('product.colorUnavailable', { color: color.value }) }}</q-tooltip>
                </button>
              </div>
            </div>

            <!-- Disponibilité -->
            <div class="q-mt-lg">
              <q-chip
                v-if="availability"
                square
                :color="availability.color"
                text-color="white"
                :icon="availability.icon"
                class="q-ml-none"
              >
                {{ availability.label }}
              </q-chip>
              <router-link v-if="quantityInCart" :to="{ name: 'cart' }" class="in-cart-link text-caption q-ml-sm">
                <q-icon name="shopping_cart" size="16px" /> {{ $t('product.alreadyInCart', { n: quantityInCart }) }}
              </router-link>
            </div>

            <!-- Quantité + panier -->
            <div class="row items-center q-gutter-md q-mt-md">
              <div class="quantity row items-center no-wrap">
                <q-btn
                  flat
                  dense
                  icon="remove"
                  :aria-label="$t('common.decrease')"
                  :disable="!canAddToCart || quantity <= 1"
                  @click="quantity--"
                />
                <div class="quantity__value" aria-live="polite">{{ quantity }}</div>
                <q-btn
                  flat
                  dense
                  icon="add"
                  :aria-label="$t('common.increase')"
                  :disable="!canAddToCart || quantity >= maxQuantity"
                  @click="quantity++"
                />
              </div>

              <q-btn
                class="col"
                size="lg"
                unelevated
                no-caps
                color="primary"
                icon="add_shopping_cart"
                :label="$t('product.addToCart')"
                :disable="!canAddToCart"
                @click="addCart"
              />
            </div>
          </div>
        </div>
      </div>

      <!-- Guide des tailles -->
      <SizeGuide v-if="product && sizeOptions.length" :selected-size="selectedSize" class="q-mt-xl q-pt-lg" />

      <!-- Produits similaires -->
      <section v-if="product && relatedProducts.length" class="q-mt-xl q-pt-lg">
        <h2 class="text-h5 text-primary q-mt-none q-mb-md">{{ $t('product.related') }}</h2>
        <div class="row">
          <div v-for="related in relatedProducts" :key="related.id" class="col-6 col-md-3 product-cell">
            <ProductTwo
              :id="related.id"
              :title="related.title"
              :image="related.image"
              :srcset="related.imageSrcset"
              :price="related.price"
              :current-price="related.currentPrice"
              :discount-percent="related.discountPercent"
            />
          </div>
        </div>
      </section>
    </div>
  </q-page>
</template>

<script>
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useCartStore, MAX_QUANTITY_PER_LINE } from 'src/stores/cart'
import { useQuasar } from 'quasar'
import { useI18n } from 'vue-i18n'
import { intlLocale } from 'src/boot/i18n'
import ProductPrice from 'components/ProductPrice.vue'
import ProductTwo from 'components/ProductTwo.vue'
import SizeGuide from 'components/SizeGuide.vue'
import { api } from 'src/boot/axios'
import { productCard, productPhotos } from 'src/utils/products'

const LOW_STOCK_THRESHOLD = 5

// "31 octobre à 23:59", in the language shown.
const formatSaleEnd = (date) => new Intl.DateTimeFormat(intlLocale(), {
  day: 'numeric',
  month: 'long',
  hour: '2-digit',
  minute: '2-digit',
}).format(date)

export default {
  components: { ProductPrice, ProductTwo, SizeGuide },

  setup() {
    const $q = useQuasar()
    const { t } = useI18n()
    const route = useRoute()
    const router = useRouter()
    const cart = useCartStore()
    const product = ref(null)
    const loading = ref(true)
    const error = ref('')
    const canRetry = ref(false)
    const slide = ref(0)
    const fullscreen = ref(false)
    const selectedSize = ref(null)
    const selectedColor = ref(null)
    const quantity = ref(1)
    const relatedProducts = ref([])

    const variants = computed(() => product.value?.variants ?? [])

    // { sm, md, lg } of each photo: the page shows the large ones, the cart the small one.
    const images = computed(() => productPhotos(product.value))

    const saleEndsAt = computed(() => {
      if (!product.value?.is_on_sale || !product.value.sale_ends_at) return ''

      const date = new Date(product.value.sale_ends_at)
      return Number.isNaN(date.getTime()) ? '' : formatSaleEnd(date)
    })

    const hasStock = (size, color) => variants.value.some(variant =>
      (size === null || variant.size === size) &&
      (color === null || variant.color === color) &&
      variant.stock > 0
    )

    const sizeOptions = computed(() => [...new Set(variants.value.map(variant => variant.size))]
      .map(size => ({ value: size, available: hasStock(size, null) })))

    const colorOptions = computed(() => {
      const seen = new Map()

      variants.value.forEach(variant => {
        if (!seen.has(variant.color)) seen.set(variant.color, variant.color_code || '#BDBDBD')
      })

      return [...seen].map(([color, hex]) => ({
        value: color,
        hex,
        available: hasStock(selectedSize.value, color),
      }))
    })

    const selectedVariant = computed(() => variants.value.find(variant =>
      variant.size === selectedSize.value && variant.color === selectedColor.value
    ))

    const quantityInCart = computed(() =>
      cart.items.find(item => item.variantId === selectedVariant.value?.id)?.quantity ?? 0
    )

    // What can still be added, given the stock, the per-line limit and what is already in the cart.
    const maxQuantity = computed(() => Math.max(0,
      Math.min(selectedVariant.value?.stock ?? 0, MAX_QUANTITY_PER_LINE) - quantityInCart.value
    ))
    const canAddToCart = computed(() => maxQuantity.value > 0)

    const availability = computed(() => {
      if (!variants.value.length) {
        return { color: 'grey-7', icon: 'block', label: t('product.unavailable') }
      }
      if (!selectedVariant.value) {
        return { color: 'negative', icon: 'error_outline', label: t('product.comboUnavailable') }
      }

      const { stock } = selectedVariant.value
      if (stock < 1) return { color: 'negative', icon: 'remove_shopping_cart', label: t('product.soldOut') }
      if (stock <= LOW_STOCK_THRESHOLD) {
        return { color: 'warning', icon: 'schedule', label: t('product.lowStock', { n: stock }) }
      }

      return { color: 'positive', icon: 'check_circle', label: t('product.inStock') }
    })

    // The color stays as chosen: the availability chip tells when this combination is out of stock.
    const selectSize = (size) => {
      selectedSize.value = size
    }

    const selectColor = (color) => {
      selectedColor.value = color

      if (!hasStock(selectedSize.value, color)) {
        const fallback = variants.value.find(variant => variant.color === color && variant.stock > 0)
        if (fallback) selectedSize.value = fallback.size
      }
    }

    watch(selectedVariant, () => {
      quantity.value = 1
    })

    // Secondary content: on failure the section simply stays hidden.
    const fetchRelated = async (id) => {
      try {
        const response = await api.get(`/products/${id}/related`)
        // The visitor may have moved to another product meanwhile.
        if (String(route.params.id) === String(id)) relatedProducts.value = response.data.map(productCard)
      } catch (requestError) {
        console.error('Impossible de charger les produits similaires :', requestError)
      }
    }

    const fetchProduct = async (id) => {
      relatedProducts.value = []
      loading.value = true
      error.value = ''
      canRetry.value = false
      product.value = null
      slide.value = 0
      selectedSize.value = null
      selectedColor.value = null

      if (!id || !/^\d+$/.test(String(id))) {
        // Translation keys, shown with $t().
        error.value = 'product.invalidId'
        loading.value = false
        return
      }

      try {
        const response = await api.get(`/products/${id}`)
        product.value = {
          ...response.data,
          title: response.data.title ?? response.data.name ?? t('product.untitled'),
          price: response.data.price ?? 0,
          variants: response.data.variants ?? [],
        }

        const firstVariant = product.value.variants.find(variant => variant.stock > 0)
          ?? product.value.variants[0]

        if (firstVariant) {
          selectedSize.value = firstVariant.size
          selectedColor.value = firstVariant.color
        }

        fetchRelated(id)
      } catch (requestError) {
        console.error('Impossible de charger le produit :', requestError)
        const notFound = requestError.response?.status === 404
        error.value = notFound ? 'product.notFound' : 'product.loadError'
        canRetry.value = !notFound
      } finally {
        loading.value = false
      }
    }

    const addCart = () => {
      if (!canAddToCart.value) return

      const variant = selectedVariant.value
      const added = cart.add(product.value, variant, quantity.value, images.value[0]?.sm ?? '')

      if (added < 1) {
        $q.notify({ type: 'warning', message: t('product.allStockInCart') })
        return
      }

      $q.notify({
        type: 'positive',
        icon: 'shopping_cart',
        message: t('product.added', { title: product.value.title }),
        caption: t('product.addedCaption', { size: variant.size, color: variant.color, n: added }),
        position: $q.lang.rtl ? 'top-left' : 'top-right',
        timeout: 3000,
        actions: [{ label: t('product.seeCart'), color: 'white', handler: () => router.push({ name: 'cart' }) }],
      })
      quantity.value = 1
    }

    onMounted(() => fetchProduct(route.params.id))
    watch(() => route.params.id, fetchProduct)

    return {
      route,
      product,
      loading,
      error,
      canRetry,
      slide,
      fullscreen,
      images,
      saleEndsAt,
      sizeOptions,
      colorOptions,
      selectedSize,
      selectedColor,
      selectedVariant,
      quantity,
      maxQuantity,
      quantityInCart,
      canAddToCart,
      availability,
      selectSize,
      selectColor,
      fetchProduct,
      addCart,
      relatedProducts,
    }
  },
}
</script>

<style scoped>
.product-container {
  max-width: 1100px;
  margin: 0 auto;
}

.product-media {
  width: 100%;
  height: auto;
  aspect-ratio: 4 / 5;
  max-height: 80vh;
}

.product-media.fullscreen {
  aspect-ratio: auto;
  max-height: none;
}

.thumbnail {
  width: 72px;
  aspect-ratio: 4 / 5;
  padding: 0;
  border: 1px solid rgba(0, 0, 0, 0.12);
  overflow: hidden;
  cursor: pointer;
  opacity: 0.7;
  transition: opacity 0.15s;
}

.thumbnail:hover,
.thumbnail--active {
  opacity: 1;
}

.thumbnail:focus-visible,
.thumbnail--active {
  outline: 2px solid var(--q-primary);
  outline-offset: 2px;
}

.product-cell {
  padding: 8px;
}

@media (max-width: 599px) {
  .product-cell {
    padding: 4px;
  }
}

@media (min-width: 1024px) {
  .product-info {
    position: sticky;
    top: 80px;
  }
}

.category-link,
.in-cart-link {
  text-decoration: none;
}

.in-cart-link {
  color: var(--q-primary);
}

.category-link:hover {
  color: var(--q-primary) !important;
}

.size-btn {
  min-width: 48px;
}

.size-btn--unavailable {
  opacity: 0.55;
  text-decoration: line-through;
}

.color-swatch {
  position: relative;
  width: 36px;
  height: 36px;
  padding: 0;
  border: 1px solid rgba(0, 0, 0, 0.2);
  border-radius: 50%;
  cursor: pointer;
  transition: transform 0.15s;
}

.color-swatch:hover {
  transform: scale(1.08);
}

.color-swatch:focus-visible,
.color-swatch--selected {
  outline: 3px solid var(--q-primary);
  outline-offset: 2px;
}

.color-swatch--unavailable {
  opacity: 0.45;
}

.color-swatch--unavailable::after {
  content: '';
  position: absolute;
  top: 50%;
  left: 10%;
  width: 80%;
  height: 2px;
  background: rgba(0, 0, 0, 0.6);
  transform: rotate(-45deg);
}

.quantity {
  border: 1px solid rgba(0, 0, 0, 0.15);
  border-radius: 4px;
  height: 48px;
  padding: 0 4px;
}

.quantity__value {
  min-width: 32px;
  text-align: center;
  font-weight: 500;
}

.description {
  white-space: pre-line;
  line-height: 1.6;
}
</style>
