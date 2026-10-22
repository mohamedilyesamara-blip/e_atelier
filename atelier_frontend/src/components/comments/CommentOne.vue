<template>

<q-carousel
  v-model="slide_comment"
  transition-prev="scale"
  transition-next="scale"
  swipeable
  animated
  control-color="white"
  navigation
  padding
  arrows
  height="800px"
  class="bg-primary-1 text-white shadow-1 rounded-borders"
>
  <q-carousel-slide v-for="(comment,index) in data_comments" :key="index" :name="index" class="column no-wrap flex-center" >
    <q-img :src="comment.image" class="q-my-md" height="400px" width="400px"/>
    <div class="text-center text-h4">{{comment.name}}</div>
    <div class="q-my-xl text-center text-h5" style="max-width: 600px;">
      {{ comment.text }}
    </div>
  </q-carousel-slide>
</q-carousel>

</template>

<script>
import { ref } from 'vue'

export default {
  name: 'CommentOne',
  setup () {
      return {
        slide_comment: ref(0)
      }
  },
  props: {
      data_comments: {
          type: Array,
          required: true
      }      
  }
}
  

</script>
