<template>
  <q-page class="bg-primary row justify-center q-pa-md">

    <div style="max-width: 900px; width: 100%" class="bg-secondary q-pa-md q-mt-xl q-mb-xl q-px-lg rounded-borders">

      <div class="text-h4 text-primary q-mb-sm">{{ $t('policy.title') }}</div>
      <div class="text-grey-7 q-mb-md">{{ $t('policy.lastUpdate', { date: lastUpdate }) }}</div>
      <NeedleDivider class="text-primary q-mb-xl" align="left" :lines="false" :width="120" />

      <p>{{ $t('policy.intro') }}</p>

      <!-- SECTIONS -->
      <div v-for="section in $tm('policy.sections')" :key="$rt(section.title)" class="q-mt-lg">
        <div class="text-h6 text-primary q-mb-sm">{{ $rt(section.title) }}</div>
        <p v-if="section.text">{{ $rt(section.text) }}</p>
        <ul v-if="section.items" class="q-mt-none">
          <li v-for="item in section.items" :key="$rt(item)" class="q-mb-xs">{{ $rt(item) }}</li>
        </ul>
      </div>

      <!-- CONTACT -->
      <div class="q-mt-lg">
        <div class="text-h6 text-primary q-mb-sm">{{ $t('policy.contactTitle') }}</div>
        <i18n-t keypath="policy.contactText" tag="p">
          <template #email><strong>contact@amounia.com</strong></template>
        </i18n-t>
        <q-btn :label="$t('policy.contactButton')" color="primary" unelevated to="/contact" />
      </div>

    </div>

  </q-page>
</template>

<script>
import { computed } from 'vue'
import NeedleDivider from 'src/components/brand/NeedleDivider.vue'
import { intlLocale } from 'src/boot/i18n'

export default {
  components: { NeedleDivider },
  setup() {
    const lastUpdate = computed(() => new Intl.DateTimeFormat(intlLocale(), { dateStyle: 'long' })
      .format(new Date(2026, 9, 28)))

    return { lastUpdate }
  }
}
</script>

<style scoped></style>
