import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { api } from 'src/boot/axios'
import { productCard } from 'src/utils/products'

const listOf = (value) => (Array.isArray(value) ? value : [])

// Past this age, the homepage is reloaded on the next visit (the old content stays shown meanwhile).
const MAX_AGE_MS = 5 * 60 * 1000

export const useHomeStore = defineStore('home', () => {
  // Every section of the homepage, managed from the dashboard and loaded in a single request.
  const banners = ref([])
  const featured = ref([])
  const collections = ref([])
  const onSale = ref([])
  const newArrivals = ref([])
  const popular = ref([])
  const testimonials = ref([])

  const loading = ref(false)
  const loaded = ref(false)
  const loadedAt = ref(0)
  const error = ref('')

  // The last response, kept to re-check the promotions' end dates on each visit.
  let lastData = null

  const isEmpty = computed(() => [banners, featured, collections, onSale, newArrivals, popular, testimonials]
    .every(section => section.value.length === 0))

  const show = (data) => {
    const products = (list) => listOf(list).map(productCard)

    banners.value = listOf(data.banners)
    featured.value = products(data.featured)
    collections.value = listOf(data.collections)
    onSale.value = products(data.on_sale).filter(product => product.isOnSale)
    newArrivals.value = products(data.new_arrivals)
    popular.value = products(data.popular)
    testimonials.value = listOf(data.testimonials)
  }

  /**
   * Loads the homepage, again once it is more than 5 minutes old; pass `force` to reload it now.
   */
  const load = async (force = false) => {
    if (loading.value) return

    if (loaded.value && !force && Date.now() - loadedAt.value < MAX_AGE_MS) {
      // Recent enough: just hide the promotions that ended since.
      show(lastData)
      return
    }

    loading.value = true
    error.value = ''

    try {
      const { data } = await api.get('/home')

      show(data)
      lastData = data
      loaded.value = true
      loadedAt.value = Date.now()
    } catch (requestError) {
      console.error('Impossible de charger la page d’accueil :', requestError)
      // A failed refresh keeps the content already shown.
      // A translation key, so the message follows the language shown.
      if (!loaded.value) error.value = 'home.loadError'
    } finally {
      loading.value = false
    }
  }

  return {
    banners,
    featured,
    collections,
    onSale,
    newArrivals,
    popular,
    testimonials,
    loading,
    loaded,
    loadedAt,
    error,
    isEmpty,
    load,
  }
})
