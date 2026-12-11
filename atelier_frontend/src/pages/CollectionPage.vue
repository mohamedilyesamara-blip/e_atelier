<template>
  <q-page class="q-px-md q-py-lg">
    <div class="collection-container">
      <q-breadcrumbs class="q-mb-lg text-grey-7" active-color="primary">
        <q-breadcrumbs-el :label="$t('nav.home')" icon="home" to="/" />
        <q-breadcrumbs-el :label="$t('nav.collections')" to="/collections" />
        <q-breadcrumbs-el v-if="collection" :label="collection.title" />
      </q-breadcrumbs>

      <!-- Chargement -->
      <template v-if="loading">
        <q-skeleton square class="collection-hero rounded-borders" />
        <q-skeleton type="text" class="q-mt-md" width="60%" />
        <div class="row q-mt-lg">
          <div v-for="n in 4" :key="n" class="col-12 col-sm-6 col-md-3 q-pa-sm">
            <q-card flat class="q-pa-sm">
              <q-skeleton square style="aspect-ratio: 5 / 6" />
              <q-skeleton type="text" class="q-mt-sm" />
              <q-skeleton type="QBtn" class="q-mt-sm full-width" />
            </q-card>
          </div>
        </div>
      </template>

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
            @click="fetchCollection(route.params.slug)"
          />
        </div>
      </div>

      <!-- Collection -->
      <template v-else-if="collection">
        <div v-if="collection.image_urls" class="img-frame rounded-borders">
          <q-img
            :src="collection.image_urls.lg"
            :alt="collection.title"
            :ratio="$q.screen.lt.sm ? 4 / 3 : 21 / 9"
            class="collection-image"
          />
          <div class="img-caption absolute-bottom">
            <div class="text-overline">{{ $t('collection.overline') }}</div>
            <h1 class="text-h4 q-my-none">{{ collection.title }}</h1>
          </div>
        </div>
        <div v-else class="column justify-end bg-primary-1 text-white rounded-borders q-pa-lg">
          <div class="text-overline">{{ $t('collection.overline') }}</div>
          <h1 class="text-h4 q-my-none">{{ collection.title }}</h1>
        </div>

        <p v-if="collection.description" class="description text-body1 text-grey-8 q-mt-md q-mb-none">
          {{ collection.description }}
        </p>

        <div class="row items-center justify-between q-mt-lg q-mb-sm q-gutter-y-sm">
          <div class="text-subtitle1">
            {{ $t('common.articles', products.length) }}
          </div>
          <q-btn
            v-if="products.length"
            flat
            no-caps
            color="primary"
            icon="tune"
            :label="$t('collection.filterInShop')"
            :to="{ path: '/shop', query: { collection: collection.slug } }"
          />
        </div>

        <!-- Aucun article -->
        <div v-if="!products.length" class="column items-center text-center q-pa-xl">
          <q-icon name="checkroom" size="56px" color="grey-6" />
          <div class="text-h6 q-mt-md">{{ $t('collection.comingSoon') }}</div>
          <q-btn class="q-mt-md" unelevated color="primary" icon="storefront" :label="$t('common.discoverShop')" to="/shop" />
        </div>

        <!-- Grille -->
        <div v-else class="row">
          <div v-for="product in products" :key="product.id" class="col-12 col-sm-6 col-md-3 q-pa-sm">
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
      </template>
    </div>
  </q-page>
</template>

<script>
import { onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import ProductTwo from 'components/ProductTwo.vue'
import { api } from 'src/boot/axios'
import { productCard } from 'src/utils/products'

export default {
  components: { ProductTwo },

  setup() {
    const route = useRoute()
    const collection = ref(null)
    const products = ref([])
    const loading = ref(true)
    const error = ref('')
    const canRetry = ref(false)

    const fetchCollection = async (slug) => {
      loading.value = true
      error.value = ''
      canRetry.value = false
      collection.value = null
      products.value = []

      try {
        const { data } = await api.get(`/collections/${encodeURIComponent(slug)}`)
        collection.value = data
        products.value = (data.products ?? []).map(productCard)
      } catch (requestError) {
        console.error('Impossible de charger la collection :', requestError)
        const notFound = requestError.response?.status === 404
        // Translation keys, shown with $t().
        error.value = notFound ? 'collection.notFound' : 'collection.loadError'
        canRetry.value = !notFound
      } finally {
        loading.value = false
      }
    }

    onMounted(() => fetchCollection(route.params.slug))
    watch(() => route.params.slug, (slug) => {
      // The watcher also fires when leaving the page, without a slug.
      if (slug) fetchCollection(slug)
    })

    return {
      route,
      collection,
      products,
      loading,
      error,
      canRetry,
      fetchCollection,
    }
  },
}
</script>

<style scoped>
.collection-container {
  max-width: 1300px;
  margin: 0 auto;
}

.collection-hero {
  width: 100%;
  aspect-ratio: 21 / 9;
  max-height: 520px;
}

.collection-image {
  max-height: 520px;
}

.description {
  max-width: 760px;
  white-space: pre-line;
  line-height: 1.6;
}

@media (max-width: 599px) {
  .collection-hero {
    aspect-ratio: 4 / 3;
  }
}
</style>
