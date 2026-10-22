<template>

    <div class="col-12">
        
        <q-carousel
            animated
            autoplay
            interval="12000"
            v-model="slide_cover"
            arrows
            navigation
            infinite
            height="720px"
            transition-duration="2000"
            
      transition-prev="slide-right"
      transition-next="slide-left"
        >
            <q-carousel-slide v-for="(item, index) in data_covers" :name="index" :img-src="item.url" :key="index"/>
        </q-carousel>

    </div>

</template>

<script>
import { ref } from 'vue'
  export default {
    name: 'ProductOne',
    setup () {
        return {
            slide_cover: ref(0),
        }
    },
    props: {
        data_covers: {
            type: Array,
            required: true
        }      
    }
  }
  

</script>
