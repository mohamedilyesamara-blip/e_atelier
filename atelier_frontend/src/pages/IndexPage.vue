<template>
  <q-page class="q-pb-xl">

    <!-- *************************** COUVERTURES ***************************  -->
    <q-skeleton v-if="loading" square class="cover-skeleton" />
    <CoverOne
      v-else-if="home.banners.length"
      :data_covers = "home.banners"
    />

    <!-- ************************** CONTAINER *******************************  -->
    <div class="home-container">

      <!-- Chargement -->
      <div v-if="loading" class="q-pt-xl">
        <q-skeleton type="text" class="text-h3 q-mx-sm" width="260px" />
        <div class="row">
          <div v-for="n in 4" :key="n" class="col-6 col-md-3 product-cell">
            <q-card flat class="q-pa-sm">
              <q-skeleton square style="aspect-ratio: 5 / 6" />
              <q-skeleton type="text" class="q-mt-sm" />
              <q-skeleton type="text" width="40%" />
              <q-skeleton type="QBtn" class="q-mt-sm full-width" />
            </q-card>
          </div>
        </div>
      </div>

      <!-- Erreur -->
      <div v-else-if="home.error" class="column items-center text-center q-pa-xl">
        <q-icon name="cloud_off" size="56px" color="grey-6" />
        <div class="text-h6 q-mt-md">{{ $t(home.error) }}</div>
        <div class="row q-gutter-sm q-mt-md">
          <q-btn unelevated color="primary" icon="refresh" :label="$t('common.retry')" @click="home.load(true)" />
          <q-btn flat color="primary" icon="storefront" :label="$t('common.seeShop')" to="/shop" />
        </div>
      </div>

      <!-- Rien n'est encore publié depuis le tableau de bord -->
      <div v-else-if="home.isEmpty" class="column items-center text-center q-pa-xl">
        <q-icon name="checkroom" size="56px" color="grey-6" />
        <div class="text-h6 q-mt-md">{{ $t('home.empty') }}</div>
        <q-btn class="q-mt-md" unelevated color="primary" icon="storefront" :label="$t('common.discoverShop')" to="/shop" />
      </div>

      <template v-else>

        <!--Coups de cœur-->
        <section v-if="home.featured.length" class="q-pt-xl">
          <NeedleDivider class="text-primary q-mb-lg" />
          <div class="section-header row items-center justify-between q-px-sm">
            <h2 class="section-title text-h3 text-primary">{{ $t('home.featured') }}</h2>
          </div>
          <div class="row">
            <div v-for="product in home.featured" :key="product.id" class="col-6 col-md-3 product-cell">
              <ProductOne
                :id = "product.id"
                :title = "product.title"
                :description = "product.description"
                :image = "product.image"
                :srcset = "product.imageSrcset"
                :price = "product.price"
                :current-price = "product.currentPrice"
                :discount-percent = "product.discountPercent"
              />
            </div>
          </div>
        </section>

        <!--Promotions-->
        <section v-if="home.onSale.length" class="q-pt-xl">
          <NeedleDivider class="text-primary q-mb-lg" />
          <div class="section-header row items-center justify-between q-px-sm">
            <h2 class="section-title text-h3 text-primary">{{ $t('home.onSale') }}</h2>
            <q-btn
              class="rtl-flip"
              flat
              no-caps
              color="primary"
              icon-right="arrow_forward"
              :label="$t('home.allPromos')"
              :to="{ path: '/shop', query: { promo: '1' } }"
            />
          </div>
          <div class="row">
            <div v-for="product in home.onSale" :key="product.id" class="col-6 col-md-3 product-cell">
              <ProductTwo
                :id = "product.id"
                :title = "product.title"
                :image = "product.image"
                :srcset = "product.imageSrcset"
                :price = "product.price"
                :current-price = "product.currentPrice"
                :discount-percent = "product.discountPercent"
              />
            </div>
          </div>
        </section>

        <!--Nouveautés-->
        <section v-if="home.newArrivals.length" class="q-pt-xl">
          <NeedleDivider class="text-primary q-mb-lg" />
          <div class="section-header row items-center justify-between q-px-sm">
            <h2 class="section-title text-h3 text-primary">{{ $t('home.newArrivals') }}</h2>
            <q-btn
              class="rtl-flip"
              flat
              no-caps
              color="primary"
              icon-right="arrow_forward"
              :label="$t('home.seeAll')"
              :to="{ path: '/shop', query: { tri: 'newest' } }"
            />
          </div>
          <div class="row">
            <div v-for="product in home.newArrivals" :key="product.id" class="col-6 col-md-3 product-cell">
              <ProductTwo
                :id = "product.id"
                :title = "product.title"
                :image = "product.image"
                :srcset = "product.imageSrcset"
                :price = "product.price"
                :current-price = "product.currentPrice"
                :discount-percent = "product.discountPercent"
              />
            </div>
          </div>
        </section>

        <!--Collections-->
        <section v-if="collectionCover" class="q-pt-xl">
          <NeedleDivider class="text-primary q-mb-lg" />
          <CoverTwo
            :data_cover = "collectionCover"
          />
          <div v-if="otherCollections.length" class="row justify-center q-mt-sm">
            <div v-for="collection in otherCollections" :key="collection.id" class="col-xs-12 col-sm-6 col-md-4 q-pa-sm">
                <CollectionOne
                  :id = "collection.id"
                  :title = "collection.title"
                  :description = "collection.description"
                  :image = "collection.image_urls?.md ?? ''"
                  :srcset = "photoSrcset(collection.image_urls)"
                  :slug = "collection.slug"
                />
            </div>
          </div>
        </section>

        <!--Populaires-->
        <section v-if="home.popular.length" class="q-pt-xl">
          <NeedleDivider class="text-primary q-mb-lg" />
          <div class="section-header row items-center justify-between q-px-sm">
            <h2 class="section-title text-h3 text-primary">{{ $t('home.popular') }}</h2>
          </div>
          <div class="row">
            <div v-for="product in home.popular" :key="product.id" class="col-6 col-md-3 product-cell">
              <ProductTwo
                :id = "product.id"
                :title = "product.title"
                :image = "product.image"
                :srcset = "product.imageSrcset"
                :price = "product.price"
                :current-price = "product.currentPrice"
                :discount-percent = "product.discountPercent"
              />
            </div>
          </div>
        </section>

        <!--Avis-->
        <section v-if="home.testimonials.length" class="q-pt-xl">
          <NeedleDivider class="text-primary q-mb-lg" />
          <div class="section-header row items-center justify-between q-px-sm">
            <h2 class="section-title text-h3 text-primary">{{ $t('home.testimonials') }}</h2>
          </div>
          <CommentOne
            :data_comments = "home.testimonials"
          />
        </section>

      </template>
    </div>

  </q-page>
</template>

<script>
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import ProductOne from '../components/ProductOne.vue'
import ProductTwo from '../components/ProductTwo.vue'
import CoverOne from '../components/covers/CoverOne.vue'
import CoverTwo from '../components/covers/CoverTwo.vue'
import CollectionOne from '../components/CollectionOne.vue'
import CommentOne from '../components/comments/CommentOne.vue'
import NeedleDivider from '../components/brand/NeedleDivider.vue'
import { useHomeStore } from 'src/stores/home'
import { photoSrcset } from 'src/utils/products'

export default {
  setup () {
    // Everything on this page is managed from the dashboard ("Page d’accueil").
    const home = useHomeStore()
    const { t } = useI18n()
    // Loaded once, then again when more than 5 minutes old: meanwhile the page shows the previous content.
    home.load()

    const loading = computed(() => !home.loaded && !home.error)

    // The first collection gets the large banner, the others a card underneath.
    const collectionCover = computed(() => {
      const [collection] = home.collections
      if (!collection) return null

      return {
        overline: t('collection.overline'),
        title: collection.title,
        description: collection.description,
        image: collection.image_urls?.lg ?? '',
        link: { name: 'collection.show', params: { slug: collection.slug } },
        label: t('common.discover'),
      }
    })
    const otherCollections = computed(() => home.collections.slice(1))

    return {
      home,
      loading,
      collectionCover,
      otherCollections,
      photoSrcset,
    }
  },
  components : {
      ProductOne,
      ProductTwo,
      CoverOne,
      CoverTwo,
      CommentOne,
      CollectionOne,
      NeedleDivider
  }
}
</script>

<style scoped>
.home-container {
  max-width: 1300px;
  margin: 0 auto;
  padding: 0 8px;
}

.section-header {
  margin-bottom: 16px;
}

.section-title {
  margin: 0;
}

.cover-skeleton {
  height: 420px;
}

.collection-placeholder {
  aspect-ratio: 4 / 3;
}

.product-cell {
  padding: 8px;
}

@media (max-width: 599px) {
  /* Two cards per row on phones, closer together. */
  .product-cell {
    padding: 4px;
  }

  .section-title {
    font-size: 2rem;
    line-height: 2.5rem;
  }
}

@media (min-width: 600px) {
  .cover-skeleton {
    height: 560px;
  }
}

@media (min-width: 1024px) {
  .cover-skeleton {
    height: 720px;
  }
}
</style>
