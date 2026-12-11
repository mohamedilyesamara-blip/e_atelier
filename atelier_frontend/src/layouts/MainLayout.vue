<template>
  <q-layout view="lHh Lpr lFf">
    <!--TOOLBAR-->
    <q-header reveal>
      <q-toolbar class="font-catana">
        <q-btn flat round dense icon="menu" class="lt-md q-mr-sm" :aria-label="$t('nav.menu')" @click="drawer = !drawer" />

        <q-toolbar-title class="col-auto">
          <router-link class="no-link brand-link" to="/" :aria-label="$t('nav.brandHome')">
            <img :src="logoHeader" alt="Amounia" class="brand-logo" width="150">
          </router-link>
        </q-toolbar-title>
        <q-separator vertical inset dark class="gt-xs q-mx-sm cart-separator" />
        <q-space />        

        <!-- Les onglets suivent la route courante (rechargement, liens internes, bouton retour) -->
        <q-tabs shrink stretch class="gt-sm text-secondary" active-color="white" indicator-color="white">
          <q-route-tab v-for="onglet in onglets" :key="onglet.to" :to="onglet.to" :label="$t(onglet.label)"
            :exact="onglet.to === '/'"
            :class="{ 'tab--with-menu': aUnMenu(onglet) }"
            @mouseenter="aUnMenu(onglet) && ouvrirMenu(onglet.menu)"
            @mouseleave="aUnMenu(onglet) && fermerMenuBientot()"
            @keydown.down.prevent="aUnMenu(onglet) && ouvrirMenu(onglet.menu)">
            <!-- Sous-menus (catégories, collections) : au survol ou avec la flèche du bas -->
            <template v-if="aUnMenu(onglet)">
              <q-icon name="expand_more" size="18px" class="q-ml-xs" />
              <q-menu :model-value="menuOuvert === onglet.menu" no-parent-event anchor="bottom start" self="top start"
                class="nav-menu font-catana" @update:model-value="(ouvert) => !ouvert && fermerMenu(onglet.menu)">
                <!-- Boutique : les catégories -->
                <q-list v-if="onglet.menu === 'categories'" :aria-label="$t('nav.categories')"
                  @mouseenter="annulerFermeture" @mouseleave="fermerMenuBientot">
                  <q-item clickable v-close-popup :to="SHOP_PATH" :active="route.path === SHOP_PATH && !route.query.categorie"
                    active-class="text-primary text-weight-bold">
                    <q-item-section>{{ $t('nav.allShop') }}</q-item-section>
                  </q-item>
                  <q-separator />
                  <q-item v-for="category in categories" :key="category.slug" clickable v-close-popup
                    :to="categoryLink(category)" :active="isCurrentCategory(category)"
                    active-class="text-primary text-weight-bold">
                    <q-item-section>{{ category.name }}</q-item-section>
                    <q-item-section side class="text-caption">{{ category.products_count }}</q-item-section>
                  </q-item>
                </q-list>
                <!-- Collections : vignette, nom et nombre d'articles -->
                <q-list v-else :aria-label="$t('nav.collections')"
                  @mouseenter="annulerFermeture" @mouseleave="fermerMenuBientot">
                  <q-item clickable v-close-popup :to="COLLECTIONS_PATH" exact
                    active-class="text-primary text-weight-bold">
                    <q-item-section>{{ $t('nav.allCollections') }}</q-item-section>
                  </q-item>
                  <q-separator />
                  <q-item v-for="collection in collections" :key="collection.slug" clickable v-close-popup
                    :to="collectionLink(collection)" active-class="text-primary text-weight-bold">
                    <q-item-section avatar>
                      <q-avatar rounded size="40px" color="secondary">
                        <img v-if="collectionThumb(collection)" :src="collectionThumb(collection)" alt="">
                      </q-avatar>
                    </q-item-section>
                    <q-item-section>
                      <q-item-label>{{ collection.title }}</q-item-label>
                      <q-item-label caption>{{ $t('common.articles', collection.products_count) }}</q-item-label>
                    </q-item-section>
                  </q-item>
                </q-list>
              </q-menu>
            </template>
          </q-route-tab>
        </q-tabs>
        <q-space />
        <form class="gt-xs" role="search" @submit.prevent="rechercher">
          <q-input
            v-model="recherche"
            dark
            dense
            rounded
            standout="bg-white text-primary"
            clearable
            type="search"
            class="nav-search"
            :placeholder="$t('nav.searchPlaceholder')"
            :aria-label="$t('nav.search')"
            @clear="effacerRecherche"
          >
            <template #prepend><q-icon name="search" size="20px" /></template>
          </q-input>
        </form>
        <div class="gt-md q-ml-sm">
          <q-btn
            flat
            round
            dense
            href="https://www.instagram.com/amounia_brand/"
            target="_blank"
            aria-label="Instagram"
            icon="mdi-instagram"
            color="secondary"
          />
          <!-- <q-icon class="q-mx-xs" name="mdi-facebook" color="secondary" size="sm" /> -->
          <!-- <q-icon class="q-mx-xs" name="mdi-youtube" color="secondary" size="sm" /> -->
        </div>

        <!-- Langue : le drapeau de la langue affichée -->
        <q-btn-dropdown flat dense no-caps class="q-ml-sm lang-btn"
          :aria-label="`${$t('nav.language')} : ${currentLanguage.label}`">
          <template #label>
            <img :src="currentLanguage.flag" alt="" class="flag" width="24" height="16">
            <span class="gt-xs q-ml-xs">{{ currentLanguage.short }}</span>
          </template>
          <q-list>
            <q-item v-for="language in languages" :key="language.code" v-close-popup clickable
              :active="language.code === locale" :lang="language.code" @click="setLanguage(language.code)">
              <q-item-section avatar class="lang-item__flag">
                <img :src="language.flag" alt="" class="flag" width="24" height="16">
              </q-item-section>
              <q-item-section>{{ language.label }}</q-item-section>
            </q-item>
          </q-list>
        </q-btn-dropdown>

        <!-- Panier : toujours en bout de barre, en bouton plein pour se détacher des autres icônes -->
        <q-separator vertical inset dark class="gt-xs q-mx-sm cart-separator" />
        <q-btn
          unelevated

          no-caps
          color="secondary"
          text-color="primary"
          class="cart-btn q-ml-xs"
          :class="{ 'cart-btn--round': !$q.screen.gt.md }"
          no-wrap
          icon="shopping_cart"
          :label="$q.screen.gt.md ? $t('nav.cart') : undefined"
          :to="{ name: 'cart' }"
          :aria-label="cart.count ? $t('nav.cartCount', cart.count) : $t('nav.cart')"
        >
          <q-badge v-if="cart.count" color="negative" floating rounded>
            {{ cart.count > 99 ? '99+' : cart.count }}
          </q-badge>
          <q-tooltip>{{ $t('nav.myCart') }}</q-tooltip>
        </q-btn>
      </q-toolbar>
    </q-header>

    <!-- Menu mobile -->
    <q-drawer v-model="drawer" :side="$q.lang.rtl ? 'right' : 'left'" overlay behavior="mobile" class="bg-secondary text-primary font-catana">
      <form class="xs q-px-md q-pt-md" role="search" @submit.prevent="rechercher">
        <q-input
          v-model="recherche"
          dense
          outlined
          clearable
          type="search"
          color="primary"
          :placeholder="$t('nav.searchPlaceholder')"
          :aria-label="$t('nav.search')"
          @clear="effacerRecherche"
        >
          <template #prepend><q-icon name="search" size="20px" /></template>
        </q-input>
      </form>
      <q-list padding>
        <template v-for="onglet in onglets" :key="onglet.to">
          <!-- Boutique : se déplie sur la liste des catégories -->
          <q-expansion-item v-if="onglet.menu === 'categories' && categories.length" :label="$t(onglet.label)"
            :default-opened="route.path === SHOP_PATH" header-class="text-primary">
            <q-item clickable v-ripple :to="SHOP_PATH" :inset-level="0.4" @click="drawer = false"
              :active="route.path === SHOP_PATH && !route.query.categorie"
              active-class="text-bold bg-secondary-1 text-white">
              <q-item-section>{{ $t('nav.allShop') }}</q-item-section>
            </q-item>
            <q-item v-for="category in categories" :key="category.slug" clickable v-ripple :inset-level="0.4"
              :to="categoryLink(category)" :active="isCurrentCategory(category)"
              active-class="text-bold bg-secondary-1 text-white" @click="drawer = false">
              <q-item-section>{{ category.name }}</q-item-section>
              <q-item-section side>{{ category.products_count }}</q-item-section>
            </q-item>
          </q-expansion-item>
          <!-- Collections : se déplie sur la liste des collections -->
          <q-expansion-item v-else-if="onglet.menu === 'collections' && collections.length" :label="$t(onglet.label)"
            :default-opened="route.path.startsWith(COLLECTIONS_PATH)" header-class="text-primary">
            <q-item clickable v-ripple :to="COLLECTIONS_PATH" exact :inset-level="0.4" @click="drawer = false"
              active-class="text-bold bg-secondary-1 text-white">
              <q-item-section>{{ $t('nav.allCollections') }}</q-item-section>
            </q-item>
            <q-item v-for="collection in collections" :key="collection.slug" clickable v-ripple :inset-level="0.4"
              :to="collectionLink(collection)" active-class="text-bold bg-secondary-1 text-white" @click="drawer = false">
              <q-item-section>{{ collection.title }}</q-item-section>
              <q-item-section side>{{ collection.products_count }}</q-item-section>
            </q-item>
          </q-expansion-item>
          <q-item v-else clickable v-ripple :to="onglet.to"
            :exact="onglet.to === '/'" active-class="text-bold bg-secondary-1 text-white" @click="drawer = false">
            <q-item-section>{{ $t(onglet.label) }}</q-item-section>
          </q-item>
        </template>
      </q-list>
    </q-drawer>


    <q-page-container class="bg-secondary font-catana">
      <router-view />
    </q-page-container>

    <div class="bg-secondary text-primary q-px-xl q-pb-xl font-catana">
      <NeedleDivider class="q-pt-xl q-pb-md" />
      <div class="container row justify-between q-col-gutter-md">
        <!-- Logo et description -->
        <div class="col-12 col-md-3">
          <img :src="logoFooter" alt="Amounia Brand" class="footer-logo q-mt-lg" width="240" height="148">
          <p class="q-mt-md">{{ $t('footer.tagline') }}</p>

          <div class="row q-gutter-sm q-py-xl text-bold" dir="ltr">
            ilyes.amara24@gmail.com <br>
            +33 6 88 67 05 48
          </div>
        </div>

        <!-- Liens rapides -->
        <div class="col-12 col-md-3">
          <h6 class="text-h6">{{ $t('footer.quickLinks') }}</h6>
          <q-list dense>
            <q-item clickable v-ripple to="/shop"><q-item-section>{{ $t('nav.shop') }}</q-item-section></q-item>
            <q-item clickable v-ripple to="/about"><q-item-section>{{ $t('nav.about') }}</q-item-section></q-item>
            <q-item clickable v-ripple to="/contact"><q-item-section>{{ $t('nav.contact') }}</q-item-section></q-item>
            <!-- <q-item clickable v-ripple to="/faq"><q-item-section>FAQ</q-item-section></q-item> -->
            <q-item clickable v-ripple to="/politique-de-confidentialite"><q-item-section>{{ $t('policy.title') }}</q-item-section></q-item>
          </q-list>
        </div>

        <!-- Réseaux sociaux -->
        <div class="col-12 col-md-3">
          <h6 class="text-h6">{{ $t('footer.followUs') }}</h6>
          <div class="row q-gutter-sm">
            <!-- <q-btn round flat icon="fab fa-facebook" href="#" target="_blank" /> -->
            <q-btn round flat icon="fab fa-instagram" href="https://www.instagram.com/amounia_brand/" target="_blank" />
            <!-- <q-btn round flat icon="fab fa-twitter" href="#" target="_blank" /> -->
          </div>
        </div>
      </div>

    </div>

    <!-- Copyright -->
    <div class=" bg-grey-2 text-center text-grey-6">
      &copy; {{ new Date().getFullYear() }} Amounia - {{ $t('footer.rights') }}
      <span class="q-mx-sm">|</span>
      {{ $t('footer.developedBy') }} Ilyes AMARA
    </div>

  </q-layout>
</template>

<script>

import { computed, onMounted, ref, watch } from 'vue'
import { api } from 'src/boot/axios'
import { useI18n } from 'vue-i18n'
import { LANGUAGES, setLanguage } from 'src/boot/i18n'
import { useRoute, useRouter } from 'vue-router'
import { useCartStore } from 'src/stores/cart'
import NeedleDivider from 'src/components/brand/NeedleDivider.vue'
import logoHeader from 'src/assets/brand/amounia-signature-blanc.svg'
import logoFooter from 'src/assets/brand/amounia-logo-mauve.svg'

const SHOP_PATH = '/shop'
const COLLECTIONS_PATH = '/collections'

export default {
  components: { NeedleDivider },
  setup() {
    const cart = useCartStore()
    const route = useRoute()
    const router = useRouter()
    const { locale } = useI18n()
    const currentLanguage = computed(() => LANGUAGES.find((language) => language.code === locale.value))

    const drawer = ref(false)
    const recherche = ref('')

    // Le champ reflète la recherche de la boutique (y compris celle tapée dans ses filtres).
    watch(() => [route.path, route.query.q], ([path, q]) => {
      recherche.value = path === SHOP_PATH && typeof q === 'string' ? q : ''
    }, { immediate: true })

    // Une nouvelle recherche repart des filtres par défaut de la boutique.
    const rechercher = () => {
      const terme = (recherche.value ?? '').trim()
      router.push({ path: SHOP_PATH, query: terme ? { q: terme } : {} })
      drawer.value = false
    }

    const effacerRecherche = () => {
      if (route.path === SHOP_PATH) rechercher()
    }

    const onglets = [
      // Translation keys.
      { label: 'nav.home', to: '/' },
      { label: 'nav.shop', to: '/shop', menu: 'categories' },
      { label: 'nav.collections', to: COLLECTIONS_PATH, menu: 'collections' },
      { label: 'nav.about', to: '/about' },
      { label: 'nav.contact', to: '/contact' }
    ]

    // Contenu des sous-menus : catégories qui ont des articles, collections actives (l'API ne renvoie que
    // celles qui ont des articles). En cas d'échec, l'onglet reste un simple lien.
    const categories = ref([])
    const collections = ref([])
    onMounted(() => {
      api.get('/categories')
        .then(({ data }) => { categories.value = data.filter((category) => category.products_count > 0) })
        .catch((error) => console.error('Impossible de charger les catégories :', error))
      api.get('/collections')
        .then(({ data }) => { collections.value = data })
        .catch((error) => console.error('Impossible de charger les collections :', error))
    })

    const aUnMenu = (onglet) => (onglet.menu === 'categories' && categories.value.length > 0)
      || (onglet.menu === 'collections' && collections.value.length > 0)
    const collectionLink = (collection) => ({ name: 'collection.show', params: { slug: collection.slug } })
    const collectionThumb = (collection) => collection.image_urls?.sm ?? collection.image_urls?.md ?? ''

    const categoryLink = (category) => ({ path: SHOP_PATH, query: { categorie: category.slug } })
    // Le routeur ignore la query pour l'état actif : on compare la catégorie affichée nous-mêmes.
    const isCurrentCategory = (category) => route.path === SHOP_PATH && route.query.categorie === category.slug

    // Ouvert au survol de l'onglet ; un court délai laisse le temps de passer de l'onglet au menu.
    // Un seul sous-menu ouvert à la fois : 'categories', 'collections' ou null.
    const menuOuvert = ref(null)
    let fermeture = null
    const annulerFermeture = () => clearTimeout(fermeture)
    const ouvrirMenu = (menu) => {
      annulerFermeture()
      menuOuvert.value = menu
    }
    const fermerMenu = (menu) => {
      if (menuOuvert.value === menu) menuOuvert.value = null
    }
    const fermerMenuBientot = () => {
      annulerFermeture()
      fermeture = setTimeout(() => { menuOuvert.value = null }, 200)
    }
    watch(() => route.fullPath, () => { menuOuvert.value = null })

    return {
      SHOP_PATH,
      route,
      categories,
      categoryLink,
      isCurrentCategory,
      COLLECTIONS_PATH,
      collections,
      aUnMenu,
      collectionLink,
      collectionThumb,
      menuOuvert,
      ouvrirMenu,
      fermerMenu,
      fermerMenuBientot,
      annulerFermeture,
      logoHeader,
      logoFooter,
      cart,
      drawer,
      languages: LANGUAGES,
      locale,
      currentLanguage,
      setLanguage,
      onglets,
      recherche,
      rechercher,
      effacerRecherche
    }
  }
}
</script>

<style scoped>
.brand-link {
  display: inline-flex;
  align-items: center;
  padding: 4px 0;
}

.brand-logo {
  display: block;
  height: 44px;
  width: auto;
}

.footer-logo {
  display: block;
  width: 240px;
  height: auto;
  margin : auto;
}

@media (max-width: 599px) {
  .brand-logo {
    height: 36px;
  }
}

.nav-search {
  width: 220px;
}

/* La flèche du sous-menu à côté du libellé (le contenu d'un onglet est en colonne par défaut). */
.tab--with-menu :deep(.q-tab__content) {
  flex-direction: row;
  flex-wrap: nowrap;
}

/* Écrans moyens (1024-1439 px) : onglets plus serrés pour que tout tienne sur une ligne. */
@media (max-width: 1439px) {
  .q-tabs :deep(.q-tab) {
    padding: 0 10px;
  }
}

@media (max-width: 1279px) {
  .q-tabs :deep(.q-tab) {
    padding: 0 6px;
  }
}

.flag {
  display: block;
  width: 24px;
  height: 16px;
  object-fit: cover;
  border-radius: 2px;
  box-shadow: 0 0 0 1px rgba(0, 0, 0, 0.15);
}

.lang-item__flag {
  min-width: 0;
}

.cart-separator {
  opacity: 0.4;
}

.cart-btn {
  font-weight: 600;
  padding: 4px 14px;
}

.cart-btn--round {
  padding: 4px 8px;
}

@media (min-width: 1024px) {
  .nav-search {
    width: 190px;
  }
}

@media (min-width: 1440px) {
  .nav-search {
    width: 280px;
  }
}
</style>

<style>
/* Le sous-menu est rendu hors du layout (portail) : style non scopé. */
.nav-menu {
  min-width: 240px;
}
</style>
