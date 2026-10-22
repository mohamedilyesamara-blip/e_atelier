<template>
  <q-page class="q-py-xl">
    <div v-if="loading" class="flex flex-center q-pa-xl">
      <q-spinner color="primary" size="3em" />
    </div>

    <q-banner v-else-if="error" class="bg-negative text-white q-ma-md" rounded>
      {{ error }}
    </q-banner>

    <div v-else-if="product" class="row q-col-gutter-xl" style="max-width: 1100px; margin: auto">
      <div class="col-12 col-md-6">
        <q-carousel
          v-if="images.length"
          v-model="slide"
          swipeable
          animated
          thumbnails
          :infinite="images.length > 1"
          height="630px"
          class="bg-secondary rounded-borders"
        >
          <q-carousel-slide
            v-for="(image, index) in images"
            :key="image"
            :name="index"
            :img-src="image"
          />
        </q-carousel>
        <div v-else class="flex flex-center bg-grey-2 rounded-borders" style="height: 400px">
          Aucune image disponible
        </div>
      </div>

      <div class="col-12 col-md-6 q-pt-md">
        <div class="text-h4 text-primary">{{ product.title }}</div>
        <div class="text-h5 q-mt-md">{{ product.price }} DA</div>
        <p v-if="product.description" class="q-mt-lg">{{ product.description }}</p>

        <div v-if="sizeOptions.length" class="q-mt-lg">
          <div class="text-subtitle1 q-mb-sm">Taille</div>
          <q-btn-toggle
            v-model="selectedSize"
            :options="sizeOptions"
            no-caps
            unelevated
            toggle-color="primary"
            color="grey-2"
            text-color="dark"
          />
        </div>

        <div v-if="colorOptions.length" class="q-mt-lg">
          <div class="text-subtitle1 q-mb-sm">Couleur : {{ selectedColor || '—' }}</div>
          <div class="row q-gutter-sm">
            <q-btn
              v-for="color in colorOptions"
              :key="color.value"
              round
              unelevated
              :aria-label="color.value"
              :title="color.value"
              :style="{ backgroundColor: color.hex }"
              :class="{ 'color-selected': selectedColor === color.value }"
              @click="selectedColor = color.value"
            />
          </div>
        </div>

        <div v-if="product.variants.length" class="q-mt-lg">
          <template v-if="selectedVariant">
            <div v-if="selectedVariant.stock > 0" class="text-positive">
              En stock : {{ selectedVariant.stock }}
            </div>
            <div v-else class="text-negative">Cette variante est épuisée</div>
          </template>
          <div v-else class="text-negative">Cette combinaison taille/couleur n’est pas disponible</div>
        </div>
        <div v-else class="q-mt-lg text-negative">Aucune variante disponible pour ce produit</div>

        <q-btn
          class="q-mt-xl"
          unelevated
          color="primary"
          icon="add_shopping_cart"
          label="Ajouter au panier"
          :disable="!selectedVariant || selectedVariant.stock < 1"
          @click="addCart"
        />
      </div>
    </div>
  </q-page>
</template>

<script>
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { api } from 'src/boot/axios'

export default {
  setup() {
    const route = useRoute()
    const product = ref(null)
    const loading = ref(true)
    const error = ref('')
    const slide = ref(0)
    const selectedSize = ref(null)
    const selectedColor = ref(null)

    const images = computed(() => {
      if (!product.value?.images) return []
      if (Array.isArray(product.value.images)) return product.value.images

      try {
        const parsed = JSON.parse(product.value.images)
        if (Array.isArray(parsed)) return parsed
      } catch {
        // A single image path is also supported.
      }

      return [product.value.images]
    })

    const sizeOptions = computed(() => [...new Set(
      (product.value?.variants ?? []).map(variant => variant.size)
    )].map(size => ({ label: size, value: size })))

    const colorOptions = computed(() => {
      const variants = product.value?.variants ?? []
      const seen = new Set()

      return variants
        .filter(variant => {
          if (seen.has(variant.color)) return false
          seen.add(variant.color)
          return true
        })
        .map(variant => ({
          label: variant.color,
          value: variant.color,
          hex: variant.color_code || '#BDBDBD',
        }))
    })

    const selectedVariant = computed(() => (product.value?.variants ?? []).find(variant =>
      variant.size === selectedSize.value && variant.color === selectedColor.value
    ))

    const fetchProduct = async (id) => {
      loading.value = true
      error.value = ''
      product.value = null
      selectedSize.value = null
      selectedColor.value = null

      if (!id || !/^\d+$/.test(String(id))) {
        error.value = 'Identifiant de produit invalide.'
        loading.value = false
        return
      }

      try {
        const response = await api.get(`/products/${id}`)
        product.value = {
          ...response.data,
          title: response.data.title ?? response.data.name ?? 'Produit sans nom',
          price: String(response.data.price ?? 0),
          variants: response.data.variants ?? [],
        }

        const firstVariant = product.value.variants.find(variant => variant.stock > 0)
          ?? product.value.variants[0]

        if (firstVariant) {
          selectedSize.value = firstVariant.size
          selectedColor.value = firstVariant.color
        }
      } catch (requestError) {
        console.error('Impossible de charger le produit :', requestError)
        error.value = requestError.response?.status === 404
          ? 'Produit introuvable.'
          : 'Impossible de charger ce produit. Réessayez plus tard.'
      } finally {
        loading.value = false
      }
    }

    const addCart = () => {
      if (!selectedVariant.value || selectedVariant.value.stock < 1) return

      console.info('Produit prêt à être ajouté au panier :', {
        productId: product.value.id,
        variantId: selectedVariant.value.id,
        size: selectedVariant.value.size,
        color: selectedVariant.value.color,
      })
    }

    onMounted(() => fetchProduct(route.params.id))
    watch(() => route.params.id, fetchProduct)

    return {
      product,
      loading,
      error,
      slide,
      images,
      sizeOptions,
      colorOptions,
      selectedSize,
      selectedColor,
      selectedVariant,
      addCart,
    }
  },
}
</script>

<style scoped>
.color-selected {
  outline: 3px solid var(--q-primary);
  outline-offset: 2px;
}
</style>
