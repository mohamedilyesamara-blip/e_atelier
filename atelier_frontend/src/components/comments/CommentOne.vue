<template>

<q-carousel
  v-model="slide_comment"
  transition-prev="scale"
  transition-next="scale"
  swipeable
  animated
  infinite
  control-color="white"
  :navigation="data_comments.length > 1"
  :arrows="data_comments.length > 1 && $q.screen.gt.xs"
  padding
  :height="$q.screen.lt.sm ? '600px' : '560px'"
  class="bg-primary-1 text-white shadow-1 rounded-borders"
>
  <q-carousel-slide
    v-for="(comment, index) in data_comments"
    :key="comment.id"
    :name="index"
    class="column no-wrap text-center scroll"
  >
    <!-- Auto margins center the review, without cutting off the top of a long one. -->
    <div class="testimonial column no-wrap items-center">
      <q-avatar :size="$q.screen.lt.sm ? '96px' : '140px'" color="secondary" text-color="primary" class="q-mb-md">
        <img v-if="comment.photo_url" :src="comment.photo_url" :alt="comment.author_name">
        <template v-else>{{ initials(comment.author_name) }}</template>
      </q-avatar>
      <div role="img" :aria-label="$t('testimonials.rating', { rating: comment.rating })">
        <q-rating
          :model-value="comment.rating"
          :max="5"
          readonly
          size="24px"
          color="amber"
          icon="star_border"
          icon-selected="star"
        />
      </div>
      <blockquote dir="auto" class="q-my-lg q-mx-none testimonial__content" :class="$q.screen.lt.sm ? 'text-body1' : 'text-h6'">
        {{ $t('common.quote', { text: comment.content }) }}
      </blockquote>
      <div class="text-h5">{{ comment.author_name }}</div>
      <div v-if="comment.author_city" class="text-subtitle1 text-secondary">{{ comment.author_city }}</div>
      <router-link
        v-if="comment.product"
        class="testimonial__product text-secondary q-mt-sm"
        :to="{ name: 'product.show', params: { id: comment.product.id } }"
      >
        {{ $t('testimonials.about', { product: comment.product.title }) }}
      </router-link>
    </div>
  </q-carousel-slide>
</q-carousel>

</template>

<script>
import { ref } from 'vue'

export default {
  name: 'CommentOne',
  setup () {
      // "Amina Benali" → "AB"
      const initials = (name) => String(name ?? '')
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map(part => part[0].toUpperCase())
        .join('')

      return {
        slide_comment: ref(0),
        initials
      }
  },
  props: {
      // Testimonials from the API: { id, author_name, author_city, content, rating, photo_url, product }
      data_comments: {
          type: Array,
          required: true
      }
  }
}


</script>

<style scoped>
.testimonial {
  margin: auto 0;
}

.testimonial__content {
  max-width: 600px;
  white-space: pre-line;
}

.testimonial__product {
  text-decoration: underline;
}
</style>
