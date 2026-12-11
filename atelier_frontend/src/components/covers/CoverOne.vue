<template>

    <div class="col-12">

        <q-carousel
            v-model="slide_cover"
            animated
            :autoplay="autoplay && data_covers.length > 1 ? 7000 : false"
            :arrows="data_covers.length > 1 && $q.screen.gt.xs"
            :navigation="data_covers.length > 1"
            infinite
            :height="$q.screen.lt.sm ? '420px' : $q.screen.lt.md ? '560px' : '720px'"
            transition-duration="2000"
            transition-prev="slide-right"
            transition-next="slide-left"
            @mouseenter="autoplay = false"
            @mouseleave="autoplay = true"
        >
            <q-carousel-slide
                v-for="(slide, index) in slides"
                :key="slide.id"
                :name="index"
                :img-src="slide.image_url"
                class="q-pa-none"
            >
                <component
                    :is="slide.link ? slide.link.is : 'div'"
                    v-bind="slide.link?.attrs"
                    class="cover-slide absolute-full column justify-end no-link text-white"
                    :class="{ 'cover-slide--caption': slide.hasCaption }"
                    :aria-label="slide.link && !slide.hasCaption && !slide.image_alt ? $t('common.discover') : undefined"
                >
                    <!-- The slide image is a CSS background: its text is only read out from here. -->
                    <span v-if="slide.image_alt" class="visually-hidden">{{ slide.image_alt }}</span>
                    <div v-if="slide.hasCaption" class="cover-slide__caption">
                        <div v-if="slide.title" :class="$q.screen.lt.sm ? 'text-h4' : 'text-h3'">{{ slide.title }}</div>
                        <div v-if="slide.subtitle" class="text-h6 q-mt-sm">{{ slide.subtitle }}</div>
                        <span v-if="slide.link" class="cover-slide__cta">{{ slide.link_label || $t('common.discover') }}</span>
                    </div>
                </component>
            </q-carousel-slide>
        </q-carousel>

    </div>

</template>

<script>
import { computed, ref } from 'vue'
import { RouterLink } from 'vue-router'

// Banner links are either a page of the shop ("/shop?promo=1") or an external website.
const linkFor = (url) => {
    if (url?.startsWith('/')) return { is: RouterLink, attrs: { to: url } }
    if (/^https?:\/\//i.test(url ?? '')) return { is: 'a', attrs: { href: url, target: '_blank', rel: 'noopener' } }

    return null
}

  export default {
    name: 'CoverOne',
    props: {
        // Banners from the API: { id, title, subtitle, image_alt, image_url, link_url, link_label }
        data_covers: {
            type: Array,
            required: true
        }
    },
    setup (props) {
        const slides = computed(() => props.data_covers.map(banner => {
            const link = linkFor(banner.link_url)
            return { ...banner, link, hasCaption: Boolean(banner.title || banner.subtitle || (link && banner.link_label)) }
        }))

        return {
            slide_cover: ref(0),
            autoplay: ref(true),
            slides,
        }
    }
  }


</script>

<style scoped>
.cover-slide--caption {
    background: linear-gradient(to top, rgba(0, 0, 0, 0.55), rgba(0, 0, 0, 0) 60%);
}

.cover-slide__caption {
    width: 100%;
    max-width: 1300px;
    margin: 0 auto;
    padding: 0 24px 72px;
}

.cover-slide__cta {
    display: inline-block;
    margin-top: 24px;
    padding: 10px 32px;
    border: 1px solid currentColor;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    transition: background-color 0.2s;
}

.visually-hidden {
    position: absolute;
    width: 1px;
    height: 1px;
    overflow: hidden;
    clip: rect(0 0 0 0);
    white-space: nowrap;
}

.cover-slide:hover .cover-slide__cta,
.cover-slide:focus-visible .cover-slide__cta {
    background-color: rgba(255, 255, 255, 0.15);
}
</style>
