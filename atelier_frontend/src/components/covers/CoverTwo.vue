<template>

    <q-card class="bg-primary-1 text-secondary q-py-xl q-px-sm" flat square>
        <q-card-section horizontal>
          <q-card-section class="col-5">
            <div class="flex justify-center items-center full-height">
              <div style="max-width: 450px;">
                <div class="text-h3 q-py-md" style ="line-height: 60px;">{{data_cover.title}}</div>
                <div class="text-h5 q-py-md">{{data_cover.description}}</div>
                <q-btn outline square class="q-px-xl q-my-md" color="secondary" size="xl" label="Voir" />
              </div>
            </div>
          </q-card-section>
          <q-card-section class="col-7">
            <div class="flex justify-center items-center full-height q-pa-sm">
                <q-img :src="data_cover.image" />
              </div>
          </q-card-section>
        </q-card-section>
      </q-card>

</template>

<script>
  export default {
    name: 'CoverTwo',
    setup () {
        return {
        }
    },
    props: {
        data_cover: {
            type: Object,
            required: true
        }      
    }
  }
  

</script>
