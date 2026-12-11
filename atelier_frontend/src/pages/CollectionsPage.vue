<template>
  <q-page class="q-px-md q-py-lg">
    <div class="collections-container">
      <q-breadcrumbs class="q-mb-lg text-grey-7" active-color="primary">
        <q-breadcrumbs-el :label="$t('nav.home')" icon="home" to="/" />
        <q-breadcrumbs-el :label="$t('nav.collections')" />
      </q-breadcrumbs>

      <h1 class="text-h4 text-primary q-mt-none q-mb-xs">{{ $t('collections.title') }}</h1>
      <p class="text-body1 text-grey-8 q-mb-lg">{{ $t('collections.subtitle') }}</p>

      <!-- Chargement -->
      <div v-if="loading" class="row">
        <div v-for="n in 3" :key="n" class="col-6 col-md-4 q-pa-sm">
          <q-skeleton square style="aspect-ratio: 1" />
        </div>
      </div>

      <!-- Erreur -->
      <div v-else-if="error" class="column items-center text-center q-pa-xl">
        <q-icon name="cloud_off" size="56px" color="grey-6" />
        <div class="text-h6 q-mt-md">{{ $t('collections.loadError') }}</div>
        <q-btn class="q-mt-md" unelevated color="primary" icon="refresh" :label="$t('common.retry')" @click="load" />
      </div>

      <!-- Aucune collection -->
      <div v-else-if="!collections.length" class="column items-center text-center q-pa-xl">
        <q-icon name="checkroom" size="56px" color="grey-6" />
        <div class="text-h6 q-mt-md">{{ $t('collections.empty') }}</div>
        <q-btn class="q-mt-md" unelevated color="primary" icon="storefront" :label="$t('common.discoverShop')" to="/shop" />
      </div>

      <!-- Grille : deux par rangée sur mobile, trois sur ordinateur -->
      <div v-else class="row">
        <div v-for="collection in collections" :key="collection.id" class="col-6 col-md-4 q-pa-sm">
          <CollectionOne
            :id="collection.id"
            :title="collection.title"
            :description="collection.description"
            :image="collection.image_urls?.md ?? ''"
            :srcset="photoSrcset(collection.image_urls)"
            :slug="collection.slug"
          />
        </div>
      </div>
    </div>
  </q-page>
</template>

<script>
import { onMounted, ref } from 'vue'
import CollectionOne from 'components/CollectionOne.vue'
import { api } from 'src/boot/axios'
import { photoSrcset } from 'src/utils/products'

export default {
  components: { CollectionOne },

  setup() {
    const collections = ref([])
    const loading = ref(true)
    const error = ref(false)

    const load = async () => {
      loading.value = true
      error.value = false

      try {
        const { data } = await api.get('/collections')
        collections.value = data
      } catch (requestError) {
        console.error('Impossible de charger les collections :', requestError)
        error.value = true
      } finally {
        loading.value = false
      }
    }

    onMounted(load)

    return { collections, loading, error, load, photoSrcset }
  },
}
</script>

<style scoped>
.collections-container {
  max-width: 1300px;
  margin: 0 auto;
}
</style>
