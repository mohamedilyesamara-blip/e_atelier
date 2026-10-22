<template>
  <router-link class="no-link" :to="id ? { name: 'product.show', params: { id } } : '/shop'">
    <q-card flat class="my-card bg-white q-pa-sm">
      <q-img :src="image" :ratio="5 / 6" />
      <q-card-section class="q-pa-xs">
        <div class="row q-pa-xs">
          <div class="col-8 ">{{ title.length > 20 ? title.slice(0, 20) + '...' : title }}</div>
          <div class="col-4 text-primary text-right">{{ price }} DA</div>
        </div>
        <div v-if="description" class="q-pb-md">{{ description }}</div>
        <!-- <div class="text-caption q-pb-sm">
          <div v-for="variant in variants" :key="variant.id">
            {{ variant.size }} · {{ variant.color }} · stock : {{ variant.stock }}
          </div>
          <div v-if="variants.length === 0">Aucune variante renseignée</div>
        </div> -->
        <q-card-actions align="center">
          <q-btn unelevated color="primary" icon="add" label="Ajouter au panier" />
        </q-card-actions>
      </q-card-section>
    </q-card>
  </router-link>
</template>

<script>
export default {
  name: 'ProductTwo',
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
      type: String,
      required: true
    },
    image: {
      type: String,
      required: true
    },
    variants: {
      type: Array,
      default: () => []
    },
  }
}
</script>
