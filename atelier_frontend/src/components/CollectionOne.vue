<template>
  <router-link class="no-link" :to="id ? { name: 'collection.show', params: { slug: slug } } : '/shop'">
  <q-card square flat class="my-card1">
    <div v-if="image" class="img-frame">
      <q-img :src="image" :srcset="srcset" :sizes="cardSizes" :alt="title" :ratio="1" />
      <div class="img-caption bg-secondary-1 absolute-bottom">
        <div class="q-px-sm text-h6 ellipsis collection-one__title">{{ title }}</div>
        <!-- A margin, not a padding: the clamped lines would show through a padding. -->
        <div v-if="description" class="q-ma-sm collection-one__description">{{ description }}</div>
      </div>
    </div>
    <div v-else class="collection-one__placeholder column justify-end bg-secondary-1 text-white">
      <div class="q-px-sm text-h6 ellipsis collection-one__title">{{ title }}</div>
    </div>
  </q-card>
  </router-link>
</template>

<script>
  import { CARD_SIZES } from 'src/utils/products'

  export default {
    name: 'CollectionOne',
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
      image: {
        type: String,
        default: ''
      },
      // Medium and large photo, for high-density screens.
      srcset: {
        type: String,
        default: ''
      },
      price: {
        type: [String, Number],
        default: null
      },
      // Promotional price, when the collection is on sale.
      currentPrice: {
        type: [String, Number],
        default: null
      },
      discountPercent: {
        type: Number,
        default: null
      },
      slug: {
        type: String,
        default: ''
      },
    },
    setup () {
      return { cardSizes: CARD_SIZES }
    }
  }
</script>

<style scoped>
.collection-one__description {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.collection-one__placeholder {
  aspect-ratio: 1;
}

/* Two cards per row on phones (~170px wide): a smaller title, no description over the photo. */
@media (max-width: 599px) {
  .img-caption {
    padding: 8px 4px;
  }

  .collection-one__title {
    font-size: 1rem;
    line-height: 1.4rem;
  }

  .collection-one__description {
    display: none;
  }
}
</style>
