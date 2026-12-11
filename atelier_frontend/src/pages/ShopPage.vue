<template>
  <q-page class="q-px-md">
    <div class="shop-container row q-col-gutter-lg">

      <!-- FILTRES -->
      <div class="col-12 col-md-3">
        <!-- Mobile : le panneau s'ouvre en volet depuis le bas de l'écran -->
        <q-btn
          v-if="$q.screen.lt.md"
          class="filters-trigger full-width"
          unelevated
          no-caps
          color="white"
          text-color="primary"
          icon="tune"
          :label="$t('shop.filterAndSearch')"
          @click="filtersOpen = true"
        >
          <q-badge v-if="activeFilterCount" class="q-ml-sm" color="primary" rounded :label="activeFilterCount" />
        </q-btn>

        <transition name="fade">
          <div v-if="$q.screen.lt.md && filtersOpen" class="filters-backdrop" @click="filtersOpen = false" />
        </transition>

        <aside
          class="filters"
          :class="{ 'filters--sheet': $q.screen.lt.md, 'filters--open': filtersOpen }"
          :aria-label="$t('shop.filters')"
        >
          <div class="filters__header">
            <div class="row items-center q-gutter-x-sm">
              <span class="text-h6">{{ $t('shop.filters') }}</span>
              <q-badge v-if="activeFilterCount" color="primary" rounded :label="activeFilterCount" />
            </div>
            <q-space />
            <q-btn
              v-if="activeFilterCount"
              flat
              dense
              no-caps
              size="sm"
              color="primary"
              :label="$t('shop.clearAll')"
              @click="resetFilters"
            />
            <q-btn
              v-if="$q.screen.lt.md"
              flat
              round
              dense
              icon="close"
              :aria-label="$t('shop.closeFilters')"
              @click="filtersOpen = false"
            />
          </div>

          <div class="filters__body">
            <!-- RECHERCHE -->
            <q-input
              v-model="search"
              class="filters__search"
              :placeholder="$t('nav.searchPlaceholder')"
              dense
              borderless
              clearable
              :debounce="250"
            >
              <template #prepend><q-icon name="search" size="20px" /></template>
            </q-input>

            <!-- DISPONIBILITÉ -->
            <q-expansion-item
              class="filter-section"
              header-class="filter-section__header"
              :label="$t('shop.availability')"
              default-opened
            >
              <!-- Par défaut seuls les articles en stock sont affichés : l'interrupteur ajoute les épuisés. -->
              <q-item v-if="soldOutCount || showSoldOut" tag="label" dense class="filter-option">
                <q-item-section avatar><q-icon name="inventory_2" size="20px" color="grey-7" /></q-item-section>
                <q-item-section>
                  <q-item-label>{{ $t('shop.showSoldOut') }}</q-item-label>
                  <q-item-label caption>{{ $t('common.articles', soldOutCount) }}</q-item-label>
                </q-item-section>
                <q-item-section side><q-toggle v-model="showSoldOut" dense color="primary" /></q-item-section>
              </q-item>
              <q-item v-if="saleCount || onlyOnSale" tag="label" dense class="filter-option">
                <q-item-section avatar><q-icon name="local_offer" size="20px" color="negative" /></q-item-section>
                <q-item-section>
                  <q-item-label>{{ $t('shop.onSale') }}</q-item-label>
                  <q-item-label caption>{{ $t('common.articles', saleCount) }}</q-item-label>
                </q-item-section>
                <q-item-section side><q-toggle v-model="onlyOnSale" dense color="negative" /></q-item-section>
              </q-item>
            </q-expansion-item>

            <!-- TAILLES -->
            <q-expansion-item
              v-if="sizeFacets.length"
              class="filter-section"
              header-class="filter-section__header"
              :label="$t('shop.sizes')"
              :caption="selectedSizes.join(', ')"
              default-opened
            >
              <div class="size-grid">
                <button
                  v-for="size in sizeFacets"
                  :key="size.value"
                  v-ripple
                  type="button"
                  class="size-tile relative-position"
                  :class="{ 'is-active': selectedSizes.includes(size.value) }"
                  :disabled="size.count === 0 && !selectedSizes.includes(size.value)"
                  :aria-pressed="selectedSizes.includes(size.value)"
                  @click="toggle(selectedSizes, size.value)"
                >
                  {{ size.value }}
                  <q-tooltip>{{ $t('common.articles', size.count) }}</q-tooltip>
                </button>
              </div>
            </q-expansion-item>

            <!-- COULEURS -->
            <q-expansion-item
              v-if="colorFacets.length"
              class="filter-section"
              header-class="filter-section__header"
              :label="$t('shop.colors')"
              :caption="selectedColors.join(', ')"
              default-opened
            >
              <div class="color-grid">
                <button
                  v-for="color in colorFacets"
                  :key="color.value"
                  type="button"
                  class="color-swatch"
                  :class="{ 'is-active': selectedColors.includes(color.value) }"
                  :disabled="color.count === 0 && !selectedColors.includes(color.value)"
                  :aria-pressed="selectedColors.includes(color.value)"
                  :aria-label="`${color.value} (${color.count})`"
                  @click="toggle(selectedColors, color.value)"
                >
                  <span class="color-swatch__dot" :style="{ backgroundColor: color.hex }">
                    <q-icon v-if="selectedColors.includes(color.value)" name="check" size="16px" />
                  </span>
                  <span class="color-swatch__name ellipsis">{{ color.value }}</span>
                  <span class="color-swatch__count">{{ color.count }}</span>
                </button>
              </div>
            </q-expansion-item>

            <!-- PRIX -->
            <q-expansion-item
              v-if="priceBounds.max > priceBounds.min"
              class="filter-section"
              header-class="filter-section__header"
              :label="$t('shop.price')"
              default-opened
            >
              <q-range
                v-model="priceRange"
                class="q-px-sm"
                :min="priceBounds.min"
                :max="priceBounds.max"
                :step="priceStep"
                color="primary"
                thumb-size="18px"
              />
              <div class="row no-wrap items-center q-mt-xs">
                <div class="price-pill">
                  <span class="price-pill__label">{{ $t('shop.min') }}</span>
                  {{ formatPrice(priceRange.min) }}
                </div>
                <span class="q-px-sm text-grey-6">—</span>
                <div class="price-pill">
                  <span class="price-pill__label">{{ $t('shop.max') }}</span>
                  {{ formatPrice(priceRange.max) }}
                </div>
              </div>
            </q-expansion-item>
          </div>

          <!-- Mobile : actions toujours visibles en bas du volet -->
          <div v-if="$q.screen.lt.md" class="filters__footer">
            <q-btn
              flat
              no-caps
              color="primary"
              :label="$t('shop.clear')"
              :disable="!activeFilterCount"
              @click="resetFilters"
            />
            <q-btn
              class="col"
              unelevated
              no-caps
              color="primary"
              :label="$t('shop.seeResults', filteredProducts.length)"
              @click="filtersOpen = false"
            />
          </div>
        </aside>
      </div>

      <!-- PRODUITS -->
      <div class="col-12 col-md-9">
        <!-- CATÉGORIES -->
        <q-tabs
          v-model="selectedCategory"
          class="category-tabs rounded-borders text-grey-8 q-mb-md"
          active-color="secondary"
          indicator-color="transparent"
          align="left"
          dense
          no-caps
          outside-arrows
          mobile-arrows
        >
          <q-tab :name="ALL_CATEGORIES">
            <div class="row items-center no-wrap q-gutter-x-xs">
              <span>{{ $t('shop.all') }}</span>
              <q-badge rounded color="grey-3" text-color="grey-8" :label="categoryTotal" />
            </div>
          </q-tab>
          <q-tab
            v-for="category in categoryFacets"
            :key="category.slug"
            :name="category.slug"
            :disable="category.count === 0 && selectedCategory !== category.slug"
          >
            <div class="row items-center no-wrap q-gutter-x-xs">
              <span>{{ category.name }}</span>
              <q-badge rounded color="grey-3" text-color="grey-8" :label="category.count" />
            </div>
          </q-tab>
        </q-tabs>

        <div v-if="heading" class="q-mb-md">
          <div v-if="heading.overline" class="text-overline text-grey-7">{{ heading.overline }}</div>
          <h1 class="text-h5 text-primary q-my-none">{{ heading.title }}</h1>
          <p v-if="heading.description" class="q-mt-xs q-mb-none text-grey-8">
            {{ heading.description }}
          </p>
        </div>

        <div class="row items-center justify-between q-mb-sm q-gutter-y-sm">
          <div class="text-primary-1 text-subtitle1">
            <template v-if="!loading">
              {{ $t('common.articles', filteredProducts.length) }}
            </template>
          </div>
          <q-select
            v-model="sort"
            :options="sortOptions"
            emit-value
            map-options
            dense
            standout
            bg-color="white"
            :label="$t('shop.sortBy')"
            style="min-width: 200px"
          />
        </div>

        <!-- Filtres actifs -->
        <div v-if="activeChips.length" class="row items-center q-gutter-xs q-mb-md">
          <q-chip
            v-for="chip in activeChips"
            :key="chip.key"
            removable
            dense
            color="white"
            text-color="primary"
            @remove="chip.remove"
          >
            {{ chip.label }}
          </q-chip>
          <q-btn flat dense no-caps size="sm" color="primary" :label="$t('shop.clearAll')" @click="resetFilters" />
        </div>

        <!-- Chargement -->
        <div v-if="loading" class="row">
          <div v-for="n in 6" :key="n" class="col-12 col-sm-6 col-md-4 q-pa-sm">
            <q-card flat class="q-pa-sm">
              <q-skeleton square style="aspect-ratio: 5 / 6" />
              <q-skeleton type="text" class="q-mt-sm" />
              <q-skeleton type="QBtn" class="q-mt-sm full-width" />
            </q-card>
          </div>
        </div>

        <!-- Erreur -->
        <div v-else-if="error" class="column items-center text-center q-pa-xl">
          <q-icon name="cloud_off" size="56px" color="grey-6" />
          <div class="text-h6 q-mt-md">{{ $t(error) }}</div>
          <q-btn class="q-mt-md" unelevated color="primary" icon="refresh" :label="$t('common.retry')" @click="fetchData" />
        </div>

        <!-- Aucun résultat -->
        <div v-else-if="!filteredProducts.length" class="column items-center text-center q-pa-xl">
          <q-icon name="search_off" size="56px" color="grey-6" />
          <div class="text-h6 q-mt-md">
            {{ onlyOnSale && !saleCount ? $t('shop.noPromo') : $t('shop.noResults') }}
          </div>
          <q-btn class="q-mt-md" flat color="primary" icon="filter_alt_off" :label="$t('shop.resetFilters')" @click="resetFilters" />
        </div>

        <!-- Grille -->
        <template v-else>
          <div class="row">
            <div v-for="product in visibleProducts" :key="product.id" class="col-12 col-sm-6 col-md-4 q-pa-sm">
              <ProductTwo
                :id="product.id"
                :title="product.title"
                :price="product.price"
                :current-price="product.currentPrice"
                :discount-percent="product.discountPercent"
                :image="product.image"
                :srcset="product.imageSrcset"
                :variants="product.variants"
              />
            </div>
          </div>

          <div v-if="visibleProducts.length < filteredProducts.length" class="column items-center q-mt-lg">
            <div class="text-caption text-grey-8 q-mb-sm">
              {{ visibleProducts.length }} sur {{ filteredProducts.length }} articles
            </div>
            <q-btn unelevated color="primary" :label="$t('shop.seeMore')" @click="visibleCount += PAGE_SIZE" />
          </div>
        </template>
      </div>

    </div>
  </q-page>
</template>

<script>
import { ref, computed, onMounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { intlLocale } from 'src/boot/i18n'
import ProductTwo from 'components/ProductTwo.vue'
import { api } from 'src/boot/axios'
import { formatPrice, productCard } from 'src/utils/products'

const PAGE_SIZE = 12
const SIZE_ORDER = ['XXS', 'XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL']
const DEFAULT_SORT = 'relevance'
const ALL_CATEGORIES = 'tout'
const UNCATEGORIZED = 'autres'

// Lowercase and strip accents so "chemisier" also matches "Chémisier".
const normalize = (value) => String(value ?? '')
  .normalize('NFD')
  .replace(/[̀-ͯ]/g, '')
  .toLowerCase()
  .trim()

const compareSizes = (a, b) => {
  const rank = (size) => {
    const index = SIZE_ORDER.indexOf(size.toUpperCase())
    if (index !== -1) return [0, index]
    if (!Number.isNaN(Number(size))) return [1, Number(size)]
    return [2, 0]
  }
  const [groupA, valueA] = rank(a)
  const [groupB, valueB] = rank(b)

  return groupA - groupB || valueA - valueB || a.localeCompare(b)
}

const splitQuery = (value) => (typeof value === 'string' && value ? value.split(',') : [])

const queryString = (value) => (typeof value === 'string' ? value : '')

// Compares two URL queries whatever the order of their parameters.
const queryKey = (query) => JSON.stringify(Object.keys(query).sort().map(key => [key, query[key]]))

export default {
  components: { ProductTwo },

  setup() {
    const { t } = useI18n()
    const route = useRoute()
    const router = useRouter()

    const products = ref([])
    const categories = ref([])
    const currentCollection = ref(null)
    const loading = ref(true)
    const error = ref('')
    const filtersOpen = ref(false)
    const visibleCount = ref(PAGE_SIZE)

    // Filters are read from the URL so a filtered list can be shared or bookmarked.
    const selectedCategory = ref(ALL_CATEGORIES)
    const search = ref('')
    const selectedSizes = ref([])
    const selectedColors = ref([])
    // Sold-out products are hidden unless the visitor asks for them (?stock=all).
    const onlyInStock = ref(true)
    const showSoldOut = computed({
      get: () => !onlyInStock.value,
      set: (value) => { onlyInStock.value = !value },
    })
    const onlyOnSale = ref(false)
    // A collection narrows the products loaded from the API, the other filters apply on top of it.
    const collectionSlug = ref('')
    const sort = ref(DEFAULT_SORT)
    const priceRange = ref({ min: 0, max: 0 })

    // The price range needs the loaded products: see applyPriceQuery().
    const applyQuery = (query) => {
      selectedCategory.value = queryString(query.categorie) || ALL_CATEGORIES
      search.value = queryString(query.q)
      selectedSizes.value = splitQuery(query.tailles)
      selectedColors.value = splitQuery(query.couleurs)
      onlyInStock.value = query.stock !== 'all'
      onlyOnSale.value = query.promo === '1'
      collectionSlug.value = queryString(query.collection)
      sort.value = queryString(query.tri) || DEFAULT_SORT
    }
    applyQuery(route.query)

    const sortOptions = computed(() => [
      { label: t('shop.sort.relevance'), value: 'relevance' },
      { label: t('shop.sort.newest'), value: 'newest' },
      { label: t('shop.sort.priceAsc'), value: 'price-asc' },
      { label: t('shop.sort.priceDesc'), value: 'price-desc' },
      { label: t('shop.sort.name'), value: 'name' },
    ])

    const priceBounds = computed(() => {
      if (!products.value.length) return { min: 0, max: 0 }
      const prices = products.value.map(product => product.priceValue)

      return { min: Math.floor(Math.min(...prices)), max: Math.ceil(Math.max(...prices)) }
    })

    const priceStep = computed(() => {
      const span = priceBounds.value.max - priceBounds.value.min
      return span > 5000 ? 100 : span > 500 ? 10 : 1
    })

    const priceFiltered = computed(() =>
      priceRange.value.min > priceBounds.value.min || priceRange.value.max < priceBounds.value.max
    )

    const searchTerms = computed(() => normalize(search.value).split(/\s+/).filter(Boolean))

    /**
     * Applies every filter except the ones listed in `skip`, so each facet can show
     * how many products would match if that option were selected.
     */
    const applyFilters = (skip = '') => {
      const terms = searchTerms.value
      const category = skip === 'category' ? ALL_CATEGORIES : selectedCategory.value
      const sizes = skip === 'size' ? [] : selectedSizes.value
      const colors = skip === 'color' ? [] : selectedColors.value
      const { min, max } = priceRange.value
      const checkPrice = priceFiltered.value

      return products.value.filter(product => {
        if (category !== ALL_CATEGORIES && product.categorySlug !== category) return false
        if (onlyOnSale.value && !product.isOnSale) return false
        if (terms.length && !terms.every(term => product.searchText.includes(term))) return false
        if (checkPrice && (product.priceValue < min || product.priceValue > max)) return false
        if (!sizes.length && !colors.length && !onlyInStock.value) return true

        return product.variants.some(variant =>
          (!onlyInStock.value || variant.stock > 0) &&
          (!sizes.length || sizes.includes(variant.size)) &&
          (!colors.length || colors.includes(variant.color))
        )
      })
    }

    const facetCount = (list, key, value) => list.filter(product =>
      product.variants.some(variant =>
        variant[key] === value &&
        (!onlyInStock.value || variant.stock > 0) &&
        (key === 'size'
          ? !selectedColors.value.length || selectedColors.value.includes(variant.color)
          : !selectedSizes.value.length || selectedSizes.value.includes(variant.size))
      )
    ).length

    const categoryFacets = computed(() => {
      const counts = new Map()
      applyFilters('category').forEach(product => {
        counts.set(product.categorySlug, (counts.get(product.categorySlug) ?? 0) + 1)
      })

      const list = categories.value.map(category => ({
        slug: category.slug,
        name: category.name,
        description: category.description,
        count: counts.get(category.slug) ?? 0,
      }))

      if (products.value.some(product => product.categorySlug === UNCATEGORIZED)) {
        list.push({ slug: UNCATEGORIZED, name: t('shop.otherCategory'), description: null, count: counts.get(UNCATEGORIZED) ?? 0 })
      }

      return list
    })

    const categoryTotal = computed(() => categoryFacets.value.reduce((total, category) => total + category.count, 0))

    const currentCategory = computed(() =>
      categoryFacets.value.find(category => category.slug === selectedCategory.value) ?? null
    )

    const heading = computed(() => {
      if (currentCollection.value) {
        return { overline: t('collection.overline'), title: currentCollection.value.title, description: currentCollection.value.description }
      }
      if (currentCategory.value) {
        return { title: currentCategory.value.name, description: currentCategory.value.description }
      }
      if (onlyOnSale.value) {
        return { title: t('home.onSale'), description: t('shop.promoDescription') }
      }

      return null
    })

    const saleCount = computed(() => products.value.filter(product => product.isOnSale).length)
    const soldOutCount = computed(() => products.value
      .filter(product => !product.variants.some(variant => variant.stock > 0)).length)

    const allSizes = computed(() => [...new Set(
      products.value.flatMap(product => product.variants.map(variant => variant.size))
    )].sort(compareSizes))

    const allColors = computed(() => {
      const colors = new Map()
      products.value.forEach(product => product.variants.forEach(variant => {
        if (!colors.has(variant.color)) colors.set(variant.color, variant.color_code || '#BDBDBD')
      }))

      return [...colors].sort(([a], [b]) => a.localeCompare(b, intlLocale()))
    })

    const sizeFacets = computed(() => {
      const base = applyFilters('size')
      return allSizes.value.map(size => ({ value: size, count: facetCount(base, 'size', size) }))
    })

    const colorFacets = computed(() => {
      const base = applyFilters('color')
      return allColors.value.map(([color, hex]) => ({ value: color, hex, count: facetCount(base, 'color', color) }))
    })

    const filteredProducts = computed(() => {
      const list = applyFilters()

      switch (sort.value) {
        case 'newest': return [...list].sort((a, b) => b.id - a.id)
        case 'price-asc': return [...list].sort((a, b) => a.priceValue - b.priceValue)
        case 'price-desc': return [...list].sort((a, b) => b.priceValue - a.priceValue)
        case 'name': return [...list].sort((a, b) => a.title.localeCompare(b.title, intlLocale()))
        default: return list
      }
    })

    const visibleProducts = computed(() => filteredProducts.value.slice(0, visibleCount.value))

    const activeChips = computed(() => [
      ...(collectionSlug.value ? [{
        key: 'collection',
        label: t('shop.chip.collection', { name: currentCollection.value?.title ?? collectionSlug.value }),
        remove: () => { collectionSlug.value = '' },
      }] : []),
      ...(currentCategory.value ? [{
        key: 'category',
        label: currentCategory.value.name,
        remove: () => { selectedCategory.value = ALL_CATEGORIES },
      }] : []),
      ...(search.value ? [{ key: 'q', label: t('common.quote', { text: search.value }), remove: () => { search.value = '' } }] : []),
      ...(showSoldOut.value ? [{ key: 'stock', label: t('shop.chip.soldOutShown'), remove: () => { onlyInStock.value = true } }] : []),
      ...(onlyOnSale.value ? [{ key: 'promo', label: t('shop.onSale'), remove: () => { onlyOnSale.value = false } }] : []),
      ...selectedSizes.value.map(size => ({
        key: `size-${size}`,
        label: t('cart.size', { size }),
        remove: () => toggle(selectedSizes.value, size),
      })),
      ...selectedColors.value.map(color => ({
        key: `color-${color}`,
        label: color,
        remove: () => toggle(selectedColors.value, color),
      })),
      ...(priceFiltered.value ? [{
        key: 'price',
        label: `${formatPrice(priceRange.value.min)} – ${formatPrice(priceRange.value.max)}`,
        remove: () => { priceRange.value = { ...priceBounds.value } },
      }] : []),
    ])

    const activeFilterCount = computed(() => activeChips.value.length)

    const toggle = (list, value) => {
      const index = list.indexOf(value)
      if (index === -1) list.push(value)
      else list.splice(index, 1)
    }

    const resetFilters = () => {
      collectionSlug.value = ''
      selectedCategory.value = ALL_CATEGORIES
      search.value = ''
      selectedSizes.value = []
      selectedColors.value = []
      onlyInStock.value = true
      onlyOnSale.value = false
      priceRange.value = { ...priceBounds.value }
    }

    // Back to the first page whenever the result set changes.
    watch([collectionSlug, selectedCategory, searchTerms, selectedSizes, selectedColors, onlyInStock, onlyOnSale, priceRange, sort], () => {
      visibleCount.value = PAGE_SIZE
    }, { deep: true })

    // The last query written below, to tell it apart from a navigation to other filters.
    let writtenQueryKey = null

    // Mirror the filters in the URL without adding history entries.
    watch([collectionSlug, selectedCategory, search, selectedSizes, selectedColors, onlyInStock, onlyOnSale, priceRange, sort], () => {
      if (loading.value) return

      const query = {
        ...(collectionSlug.value ? { collection: collectionSlug.value } : {}),
        ...(selectedCategory.value !== ALL_CATEGORIES ? { categorie: selectedCategory.value } : {}),
        ...(search.value ? { q: search.value } : {}),
        ...(selectedSizes.value.length ? { tailles: selectedSizes.value.join(',') } : {}),
        ...(selectedColors.value.length ? { couleurs: selectedColors.value.join(',') } : {}),
        ...(showSoldOut.value ? { stock: 'all' } : {}),
        ...(onlyOnSale.value ? { promo: '1' } : {}),
        ...(priceFiltered.value ? { prix: `${priceRange.value.min}-${priceRange.value.max}` } : {}),
        ...(sort.value !== DEFAULT_SORT ? { tri: sort.value } : {}),
      }

      writtenQueryKey = queryKey(query)
      router.replace({ query })
    }, { deep: true })

    const applyPriceQuery = (query) => {
      const [urlMin, urlMax] = String(query.prix ?? '').split('-').map(Number)
      const { min, max } = priceBounds.value
      priceRange.value = {
        min: Number.isFinite(urlMin) && urlMin > min ? Math.min(urlMin, max) : min,
        max: Number.isFinite(urlMax) && urlMax > 0 && urlMax < max ? Math.max(urlMax, min) : max,
      }
    }

    // Only the latest request may update the page, when the collection changes quickly.
    let lastRequest = 0

    const fetchData = async () => {
      const request = ++lastRequest
      loading.value = true
      error.value = ''

      try {
        const collection = collectionSlug.value
        const [productsResponse, categoriesResponse, collectionsResponse] = await Promise.all([
          api.get('/products', { params: collection ? { collection } : {} }),
          api.get('/categories'),
          // Only needed for the collection's title: the list still works without it.
          collection ? api.get('/collections').catch(() => ({ data: [] })) : { data: [] },
        ])

        if (request !== lastRequest) return

        categories.value = categoriesResponse.data
        currentCollection.value = collection
          ? collectionsResponse.data.find(item => item.slug === collection) ?? { slug: collection, title: collection }
          : null

        // Precompute everything the filters need once, instead of on every keystroke.
        products.value = productsResponse.data.map(product => {
          const card = productCard(product)
          const variants = product.variants ?? []

          return {
            ...product,
            ...card,
            // Filters and sorting use the price actually charged.
            priceValue: Number(card.currentPrice),
            variants,
            categorySlug: product.category?.slug ?? UNCATEGORIZED,
            searchText: normalize([
              card.title,
              product.category?.name,
              product.description,
              ...variants.map(variant => variant.color),
            ].join(' ')),
          }
        })

        applyPriceQuery(route.query)
      } catch (requestError) {
        if (request !== lastRequest) return
        console.error('Impossible de charger les produits :', requestError)
        // A translation key, shown with $t().
        error.value = 'shop.loadError'
      } finally {
        if (request === lastRequest) loading.value = false
      }
    }

    onMounted(fetchData)
    watch(collectionSlug, fetchData)

    // A link to other filters while the shop is open (e.g. a banner to ?promo=1): apply them.
    // Leaving the shop also changes the query: that one is ignored.
    const shopPath = route.path
    watch(() => route.query, (query) => {
      if (route.path !== shopPath || queryKey(query) === writtenQueryKey) return

      const sameCollection = queryString(query.collection) === collectionSlug.value
      applyQuery(query)
      // Otherwise fetchData() reads the price range once the collection is loaded.
      if (sameCollection && !loading.value) applyPriceQuery(query)
    })

    return {
      PAGE_SIZE,
      ALL_CATEGORIES,
      selectedCategory,
      categoryFacets,
      categoryTotal,
      heading,
      saleCount,
      loading,
      error,
      filtersOpen,
      visibleCount,
      search,
      selectedSizes,
      selectedColors,
      onlyInStock,
      showSoldOut,
      soldOutCount,
      onlyOnSale,
      sort,
      sortOptions,
      priceRange,
      priceBounds,
      priceStep,
      sizeFacets,
      colorFacets,
      filteredProducts,
      visibleProducts,
      activeChips,
      activeFilterCount,
      formatPrice,
      toggle,
      resetFilters,
      fetchData,
    }
  }
}
</script>

<style lang="scss" scoped>
.shop-container {
  max-width: 1440px;
  margin: 0 auto;
}

.category-tabs :deep(.q-tab) {

    background-color: white;
    height: 40.6px;
    border-radius: 20px;
    padding: 0px 17px;
    margin: 0px 5px;
}

.category-tabs :deep(.q-tab.q-tab--active) {

    background-color: $primary;
    height: 40.6px;
    border-radius: 20px;
    padding: 0px 17px;
    margin: 0px 5px;
}

/* ---------- Panneau de filtres ---------- */

.filters {
  display: flex;
  flex-direction: column;
  background: #fff;
  border-radius: 16px;
  box-shadow: 0 4px 24px rgba($primary_1, 0.08);
}

@media (min-width: 1024px) {
  .filters {
    position: sticky;
    top: 80px;
    max-height: calc(100vh - 100px);
  }
}

.filters__header {
  display: flex;
  align-items: center;
  gap: 4px;
  padding: 16px 16px 8px 20px;
}

.filters__body {
  flex: 1;
  overflow-y: auto;
  overscroll-behavior: contain;
  padding: 0 16px 16px;
}

.filters__search {
  margin: 4px 0 8px;
  padding: 0 12px;
  border-radius: 999px;
  background: rgba($secondary, 0.6);
  transition: box-shadow 0.2s;

  &:focus-within {
    box-shadow: 0 0 0 2px rgba($primary, 0.35);
  }
}

.filter-section {
  border-bottom: 1px solid rgba($primary, 0.12);

  &:last-child {
    border-bottom: none;
  }

  :deep(.filter-section__header) {
    padding: 12px 4px;
    min-height: 0;
    font-weight: 600;
    color: $primary_1;
  }

  :deep(.q-item__label--caption) {
    color: $secondary_1;
    font-weight: 400;
  }

  :deep(.q-expansion-item__content) {
    padding: 0 4px 16px;
  }
}

.filter-option {
  padding: 4px 0;
  min-height: 40px;
  border-radius: 8px;

  :deep(.q-item__section--avatar) {
    min-width: 32px;
  }
}

/* Tailles */
.size-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(52px, 1fr));
  gap: 8px;
}

.size-tile {
  height: 40px;
  border: 1px solid rgba($primary, 0.3);
  border-radius: 10px;
  background: #fff;
  color: $primary_1;
  font: inherit;
  font-size: 0.85rem;
  cursor: pointer;
  transition: background-color 0.15s, border-color 0.15s, color 0.15s;

  &:hover:not(:disabled) {
    border-color: $primary;
  }

  &.is-active {
    background: $primary;
    border-color: $primary;
    color: #fff;
  }

  &:disabled {
    cursor: not-allowed;
    opacity: 0.35;
    text-decoration: line-through;
  }
}

/* Couleurs */
.color-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(68px, 1fr));
  gap: 12px 8px;
}

.color-swatch {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 4px;
  min-width: 0;
  padding: 4px 2px;
  border: none;
  border-radius: 10px;
  background: none;
  color: $primary_1;
  font: inherit;
  cursor: pointer;

  &:disabled {
    cursor: not-allowed;
    opacity: 0.35;
  }

  &:focus-visible {
    outline: 2px solid $primary;
  }
}

.color-swatch__dot {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 32px;
  height: 32px;
  border-radius: 50%;
  border: 1px solid rgba(0, 0, 0, 0.15);
  color: #fff;
  transition: box-shadow 0.15s, transform 0.15s;

  .q-icon {
    filter: drop-shadow(0 0 2px rgba(0, 0, 0, 0.7));
  }
}

.color-swatch:hover:not(:disabled) .color-swatch__dot {
  transform: scale(1.08);
}

.color-swatch.is-active .color-swatch__dot {
  box-shadow: 0 0 0 2px #fff, 0 0 0 4px $primary;
}

.color-swatch__name {
  max-width: 100%;
  font-size: 0.75rem;
  line-height: 1.2;
}

.color-swatch__count {
  font-size: 0.68rem;
  color: $secondary_1;
}

/* Prix */
.price-pill {
  flex: 1;
  display: flex;
  flex-direction: column;
  padding: 6px 12px;
  border: 1px solid rgba($primary, 0.2);
  border-radius: 10px;
  font-size: 0.9rem;
  color: $primary_1;
}

.price-pill__label {
  font-size: 0.68rem;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  color: $secondary_1;
}

/* ---------- Mobile : volet depuis le bas ---------- */

.filters-trigger {
  border-radius: 12px;
  padding: 10px 16px;
}

.filters-backdrop {
  position: fixed;
  inset: 0;
  z-index: 2999;
  background: rgba(0, 0, 0, 0.4);
}

.filters--sheet {
  position: fixed;
  left: 0;
  right: 0;
  bottom: 0;
  z-index: 3000;
  max-height: 85vh;
  border-radius: 20px 20px 0 0;
  transform: translateY(100%);
  visibility: hidden;
  transition: transform 0.3s ease, visibility 0s linear 0.3s;

  &.filters--open {
    transform: none;
    visibility: visible;
    transition: transform 0.3s ease;
  }

  // Poignée du volet
  &::before {
    content: '';
    align-self: center;
    width: 40px;
    height: 4px;
    margin-top: 8px;
    border-radius: 2px;
    background: rgba($primary, 0.25);
  }
}

.filters__footer {
  display: flex;
  gap: 8px;
  padding: 12px 16px calc(12px + env(safe-area-inset-bottom));
  border-top: 1px solid rgba($primary, 0.12);
}

.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.3s;
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}
</style>
