<template>
  <router-link class="no-link" to="/shop">
  <q-card square flat class="my-card1">
    <q-img :src="image" :ratio="1">
      <div class="bg-secondary-1 absolute-bottom">
        <div class="q-px-sm text-h5">{{ title }}</div>
        <div class="q-pa-sm">{{description}}</div>
      </div>
    </q-img>
  </q-card>
  </router-link>
</template>

<script>
  export default {
    name: 'ProductOne',
    props: {
      title: {
        type: String,
        required: true
      },
      description: {
        type: String,
        required: true
      },
      image: {
        type: String,
        required: true
      },
      
    }
  }
</script>
