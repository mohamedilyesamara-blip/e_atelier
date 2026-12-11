<template>
    <q-page class="bg-primary">
        <div class="col-12 q-col-gutter-md row items-start q-py-xl q-px-md" style="max-width: 720px;margin:auto">
            <p class="text-center text-h3 text-secondary col-12 q-pt-xl q-pb-md q-mb-none">{{ $t('about.title') }}</p>
            <NeedleDivider class="text-secondary col-12 q-pb-xl" />
            <q-img :ratio="4 / 3"
                src="https://pixabay.com/fr/photos/machine-%C3%A0-coudre-atelier-dispositif-6517447/" />
            <div class="text-secondary text-body1 q-py-xl">
                <div class="text-h5 q-py-md">{{ $t('about.subtitle') }}</div>
                <p>{{ $t('about.intro') }}</p>
                <ul>
                    <li v-for="feature in $tm('about.features')" :key="$rt(feature.name)">
                        <strong>{{ $rt(feature.name) }}</strong> {{ $rt(feature.text) }}
                    </li>
                </ul>
                <p>{{ $t('about.outro') }}</p>
            </div>
        </div>
    </q-page>
</template>

<script>
import NeedleDivider from 'src/components/brand/NeedleDivider.vue'

export default {
  components: { NeedleDivider },
}
</script>
