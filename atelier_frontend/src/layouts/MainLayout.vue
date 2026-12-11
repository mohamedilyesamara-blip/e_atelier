<template>
  <q-layout view="lHh Lpr lFf">
    <!--TOOLBAR-->
    <q-header reveal>
      <q-toolbar class="font-catana">
        <q-btn flat round dense icon="menu" class="lt-md q-mr-sm" :aria-label="$t('nav.menu')" @click="drawer = !drawer" />

        <q-toolbar-title>
          <router-link class="no-link brand-link" to="/" :aria-label="$t('nav.brandHome')">
            <img :src="logoHeader" alt="Amounia" class="brand-logo" width="110" height="44">
          </router-link>
        </q-toolbar-title>

        <!-- Les onglets suivent la route courante (rechargement, liens internes, bouton retour) -->
        <q-tabs shrink stretch class="gt-sm text-secondary-1" active-color="white" indicator-color="white">
          <q-route-tab v-for="onglet in onglets" :key="onglet.to" :to="onglet.to" :label="$t(onglet.label)"
            :exact="onglet.to === '/'" />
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
        <q-btn
          flat
          round
          class="q-mx-sm"
          icon="shopping_cart"
          :to="{ name: 'cart' }"
          :aria-label="cart.count ? $t('nav.cartCount', cart.count) : $t('nav.cart')"
        >
          <q-badge v-if="cart.count" color="white" text-color="primary" floating rounded>
            {{ cart.count > 99 ? '99+' : cart.count }}
          </q-badge>
          <q-tooltip>{{ $t('nav.myCart') }}</q-tooltip>
        </q-btn>
        <q-btn-dropdown flat dense no-caps class="q-mr-sm" icon="translate" :label="currentLanguage.short"
          :aria-label="$t('nav.language')">
          <q-list>
            <q-item v-for="language in languages" :key="language.code" v-close-popup clickable
              :active="language.code === locale" :lang="language.code" @click="setLanguage(language.code)">
              <q-item-section>{{ language.label }}</q-item-section>
            </q-item>
          </q-list>
        </q-btn-dropdown>
        <div class="gt-sm">
          <q-icon class="q-mx-sm" name="mdi-instagram" color="secondary" size="sm" />
          <q-icon class="q-mx-sm" name="mdi-facebook" color="secondary" size="sm" />
          <q-icon class="q-mx-sm" name="mdi-youtube" color="secondary" size="sm" />
        </div>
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
        <q-item v-for="onglet in onglets" :key="onglet.to" clickable v-ripple :to="onglet.to"
          :exact="onglet.to === '/'" active-class="text-bold bg-secondary-1 text-white" @click="drawer = false">
          <q-item-section>{{ $t(onglet.label) }}</q-item-section>
        </q-item>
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
            <q-btn round flat icon="fab fa-facebook" href="#" target="_blank" />
            <q-btn round flat icon="fab fa-instagram" href="#" target="_blank" />
            <q-btn round flat icon="fab fa-twitter" href="#" target="_blank" />
          </div>
        </div>
      </div>

    </div>

    <!-- Copyright -->
    <div class=" bg-grey-2 text-center text-grey-6">
      &copy; {{ new Date().getFullYear() }} Mohamed AMARA - {{ $t('footer.rights') }}
    </div>

  </q-layout>
</template>

<script>

import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { LANGUAGES, setLanguage } from 'src/boot/i18n'
import { useRoute, useRouter } from 'vue-router'
import { useCartStore } from 'src/stores/cart'
import NeedleDivider from 'src/components/brand/NeedleDivider.vue'
import logoHeader from 'src/assets/brand/amounia-signature-blanc.svg'
import logoFooter from 'src/assets/brand/amounia-logo-mauve.svg'

const SHOP_PATH = '/shop'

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
      { label: 'nav.shop', to: '/shop' },
      { label: 'nav.about', to: '/about' },
      { label: 'nav.contact', to: '/contact' }
    ]

    return {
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
}

@media (max-width: 599px) {
  .brand-logo {
    height: 36px;
  }
}

.nav-search {
  width: 220px;
}

@media (min-width: 1024px) {
  .nav-search {
    width: 280px;
  }
}
</style>
