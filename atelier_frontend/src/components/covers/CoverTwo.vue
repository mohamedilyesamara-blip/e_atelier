<template>

    <q-card class="bg-primary-1 text-secondary q-py-xl q-px-sm" flat square>
        <div class="row items-center">
          <q-card-section class="col-12" :class="data_cover.image ? 'col-md-5' : ''">
            <div class="flex justify-center items-center full-height">
              <div class="text-center" style="max-width: 450px;">
                <div v-if="data_cover.overline" class="text-overline text-secondary-1">{{ data_cover.overline }}</div>
                <div class="q-py-md cover-two__title" :class="$q.screen.lt.sm ? 'text-h4' : 'text-h3'">{{data_cover.title}}</div>
                <div v-if="data_cover.description" class="text-h6 q-py-md">{{data_cover.description}}</div>
                <q-btn
                  v-if="data_cover.link"
                  outline
                  square
                  class="q-px-xl q-my-md"
                  color="secondary"
                  :size="$q.screen.lt.sm ? 'lg' : 'xl'"
                  :label="data_cover.label || $t('common.see')"
                  :to="data_cover.link"
                />
              </div>
            </div>
          </q-card-section>
          <q-card-section v-if="data_cover.image" class="col-12 col-md-7">
            <div class="flex justify-center items-center full-height q-pa-sm">
                <q-img :src="data_cover.image" :alt="data_cover.title" class="cover-two__image" />
              </div>
          </q-card-section>
        </div>
      </q-card>

</template>

<script>
  export default {
    name: 'CoverTwo',
    props: {
        // { title, description, image, link, label, overline }
        data_cover: {
            type: Object,
            required: true
        }
    }
  }


</script>

<style scoped>
.cover-two__title {
  line-height: 1.25;
}

.cover-two__image {
  max-height: 600px;
}
</style>
