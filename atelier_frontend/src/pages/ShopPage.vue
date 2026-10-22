<template>
  <q-page class="row q-col-gutter-md" style="max-width: 1300px; margin:auto">

    <!-- FILTRES -->
    <div class="col-12 col-md-3">

      <div class="filters q-pa-md sticky">

        <!-- SEARCH -->
        <q-input v-model="search" label="Rechercher" dense outlined clearable />

        <!-- SIZE -->
        <div class="q-mt-md">
          <div class="text-subtitle1">Tailles</div>
          <q-option-group v-model="selectedSizes" :options="sizes" type="checkbox" />
        </div>

        <!-- COLORS -->
        <div class="q-mt-md">
          <div class="text-subtitle1">Couleurs</div>

          <q-option-group v-model="selectedColors" :options="colors" type="checkbox" />
        </div>

      </div>
    </div>

    <!-- PRODUITS -->
    <div class="col-12 col-md-9">
      <div class="row">
        <div class="col-12 col-sm-6 col-md-4 q-pa-sm" v-for="product in filteredProducts" :key="product.id">
          <ProductTwo
            :id="product.id"
            :title="product.title"
            :price="product.price"
            :image="product.image"
            :variants="product.variants"
          />
        </div>
      </div>
    </div>

  </q-page>
</template>

<script>
import { ref, computed, onMounted } from 'vue'
import ProductTwo from 'components/ProductTwo.vue'
import { api } from 'src/boot/axios'

export default {
  components: { ProductTwo },

  setup() {

    const search = ref('')
    const selectedSizes = ref([])
    const selectedColors = ref([])
    const products = ref([])

    const sizes = computed(() => [...new Set(
      products.value.flatMap(product => product.variants.map(variant => variant.size))
    )].sort().map(size => ({ label: size, value: size })))

    const colors = computed(() => [...new Set(
      products.value.flatMap(product => product.variants.map(variant => variant.color))
    )].sort().map(color => ({ label: color, value: color })))

    const filteredProducts = computed(() => {
      const query = search.value.trim().toLowerCase()

      return products.value
        .filter(product =>
          `${product.title} ${product.description ?? ''}`.toLowerCase().includes(query)
        )
        .filter(product => {
          if (selectedSizes.value.length === 0 && selectedColors.value.length === 0) {
            return true
          }

          return product.variants.some(variant =>
            variant.stock > 0 &&
            (selectedSizes.value.length === 0 || selectedSizes.value.includes(variant.size)) &&
            (selectedColors.value.length === 0 || selectedColors.value.includes(variant.color))
          )
        })
    })

    const fetchData = async () => {
      try {
        const response = await api.get('/products')
        products.value = response.data.map(product => ({
          ...product,
          title: product.title ?? product.name ?? 'Produit sans nom',
          image: product.image ?? product.images ?? '',
          price: String(product.price ?? 0),
          variants: product.variants ?? [],
        }))

      } catch (error) {
        console.error('Impossible de charger les produits :', error)
      }
    }
    
    onMounted(() => {
      fetchData()
    })

    return {
      search,
      sizes,
      colors,
      selectedSizes,
      selectedColors,
      filteredProducts
    }
  }
}
</script>

<style scoped>
.filters {
  position: sticky;
  top: 80px;
}

</style>