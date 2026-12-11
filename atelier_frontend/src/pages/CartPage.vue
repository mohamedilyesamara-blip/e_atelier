<template>
  <q-page class="q-px-md q-py-lg">
    <div class="cart-container">
      <q-breadcrumbs class="q-mb-lg text-grey-7" active-color="primary">
        <q-breadcrumbs-el label="Accueil" icon="home" to="/" />
        <q-breadcrumbs-el label="Boutique" to="/shop" />
        <q-breadcrumbs-el label="Panier" />
      </q-breadcrumbs>

      <h1 class="text-h4 text-primary q-mt-none q-mb-lg">
        {{ step === 'cart' ? 'Mon panier' : 'Finaliser ma commande' }}
      </h1>

      <!-- Panier vide -->
      <div v-if="cart.isEmpty" class="column items-center text-center bg-white rounded-borders q-pa-xl">
        <q-icon name="shopping_cart" size="64px" color="grey-5" />
        <div class="text-h6 q-mt-md">Votre panier est vide</div>
        <p class="text-grey-7">Parcourez la boutique et ajoutez les articles qui vous plaisent.</p>
        <q-btn unelevated color="primary" icon="storefront" label="Découvrir la boutique" to="/shop" />
      </div>

      <div v-else class="row q-col-gutter-lg">
        <!-- COLONNE PRINCIPALE -->
        <div class="col-12 col-md-8">
          <q-banner v-if="notices.length" class="bg-orange-1 text-orange-10 rounded-borders q-mb-md">
            <template #avatar><q-icon name="info" color="warning" /></template>
            <div v-for="notice in notices" :key="notice">{{ notice }}</div>
          </q-banner>

          <!-- Étape 1 : articles -->
          <q-list v-if="step === 'cart'" class="bg-white rounded-borders" separator>
            <q-item v-for="item in cart.items" :key="item.variantId" class="q-py-md">
              <q-item-section avatar top>
                <router-link :to="{ name: 'product.show', params: { id: item.productId } }">
                  <q-img v-if="item.image" :src="item.image" :ratio="5 / 6" width="88px" class="rounded-borders" />
                  <div v-else class="cart-thumb flex flex-center bg-secondary rounded-borders">
                    <q-icon name="image" color="grey-6" />
                  </div>
                </router-link>
              </q-item-section>

              <q-item-section top>
                <router-link class="item-title text-subtitle1 text-primary" :to="{ name: 'product.show', params: { id: item.productId } }">
                  {{ item.title }}
                </router-link>
                <div class="row items-center q-gutter-x-sm text-grey-8 q-mt-xs">
                  <span>Taille {{ item.size }}</span>
                  <span>·</span>
                  <span v-if="item.colorCode" class="color-dot" :style="{ backgroundColor: item.colorCode }" />
                  <span>{{ item.color }}</span>
                </div>
                <div class="row items-center q-gutter-x-xs text-grey-8 q-mt-xs">
                  <ProductPrice :price="item.originalPrice ?? item.price" :current-price="item.price" />
                  <span>l’unité</span>
                </div>

                <div class="row items-center q-gutter-sm q-mt-sm">
                  <div class="quantity row items-center no-wrap">
                    <q-btn
                      flat
                      dense
                      icon="remove"
                      aria-label="Diminuer la quantité"
                      :disable="item.quantity <= 1"
                      @click="cart.setQuantity(item.variantId, item.quantity - 1)"
                    />
                    <div class="quantity__value" aria-live="polite">{{ item.quantity }}</div>
                    <q-btn
                      flat
                      dense
                      icon="add"
                      aria-label="Augmenter la quantité"
                      :disable="item.quantity >= cart.maxFor(item)"
                      @click="cart.setQuantity(item.variantId, item.quantity + 1)"
                    />
                  </div>
                  <q-btn flat dense no-caps color="negative" icon="delete_outline" label="Supprimer" @click="removeItem(item)" />
                </div>
                <div v-if="item.quantity >= cart.maxFor(item)" class="text-caption text-grey-7 q-mt-xs">
                  Quantité maximale disponible atteinte
                </div>
                <div v-if="itemErrors[item.variantId]" class="text-caption text-negative q-mt-xs">
                  {{ itemErrors[item.variantId] }}
                </div>
              </q-item-section>

              <q-item-section side top class="text-subtitle1 text-weight-medium text-dark">
                {{ formatPrice(item.price * item.quantity) }}
              </q-item-section>
            </q-item>
          </q-list>

          <!-- Étape 2 : coordonnées -->
          <q-card v-else flat class="rounded-borders">
            <q-card-section>
              <div class="text-h6">Vos coordonnées</div>
              <div class="text-grey-7">Nous vous contacterons pour confirmer votre commande avant l’expédition.</div>
            </q-card-section>

            <q-card-section>
              <q-form ref="form" class="row q-col-gutter-md" greedy @submit="submitOrder">
                <q-input
                  v-model.trim="customer.first_name"
                  class="col-12 col-sm-6"
                  outlined
                  label="Prénom *"
                  autocomplete="given-name"
                  maxlength="100"
                  :rules="[required('Votre prénom est requis')]"
                  :error="!!fieldErrors.first_name"
                  :error-message="fieldErrors.first_name"
                />
                <q-input
                  v-model.trim="customer.last_name"
                  class="col-12 col-sm-6"
                  outlined
                  label="Nom *"
                  autocomplete="family-name"
                  maxlength="100"
                  :rules="[required('Votre nom est requis')]"
                  :error="!!fieldErrors.last_name"
                  :error-message="fieldErrors.last_name"
                />
                <q-input
                  v-model.trim="customer.phone"
                  class="col-12 col-sm-6"
                  outlined
                  type="tel"
                  label="Téléphone *"
                  placeholder="05 55 12 34 56"
                  autocomplete="tel"
                  :rules="[required('Votre numéro est requis'), validPhone]"
                  :error="!!fieldErrors.phone"
                  :error-message="fieldErrors.phone"
                >
                  <template #prepend><q-icon name="phone" /></template>
                </q-input>
                <q-input
                  v-model.trim="customer.email"
                  class="col-12 col-sm-6"
                  outlined
                  type="email"
                  label="Email (optionnel)"
                  autocomplete="email"
                  :rules="[validEmail]"
                  :error="!!fieldErrors.email"
                  :error-message="fieldErrors.email"
                >
                  <template #prepend><q-icon name="mail" /></template>
                </q-input>
                <q-select
                  v-model="customer.wilaya_id"
                  class="col-12 col-sm-6"
                  outlined
                  label="Wilaya *"
                  :options="wilayaOptions"
                  option-value="id"
                  option-label="label"
                  emit-value
                  map-options
                  use-input
                  fill-input
                  hide-selected
                  input-debounce="0"
                  :loading="wilayasLoading"
                  :rules="[required('Choisissez votre wilaya')]"
                  :error="!!fieldErrors.wilaya_id"
                  :error-message="fieldErrors.wilaya_id"
                  @filter="filterWilayas"
                  @update:model-value="fieldErrors.wilaya_id = null"
                >
                  <template #prepend><q-icon name="map" /></template>
                  <template #option="{ itemProps, opt }">
                    <q-item v-bind="itemProps">
                      <q-item-section>{{ opt.label }}</q-item-section>
                      <q-item-section side class="text-caption">
                        {{ opt.delivery_price === null ? 'Prix par téléphone' : formatPrice(opt.delivery_price) }}
                      </q-item-section>
                    </q-item>
                  </template>
                  <template #no-option>
                    <q-item><q-item-section class="text-grey-7">Aucune wilaya trouvée</q-item-section></q-item>
                  </template>
                </q-select>
                <q-input
                  v-model.trim="customer.commune"
                  class="col-12 col-sm-6"
                  outlined
                  label="Commune *"
                  autocomplete="address-level2"
                  maxlength="100"
                  :rules="[required('Votre commune est requise')]"
                  :error="!!fieldErrors.commune"
                  :error-message="fieldErrors.commune"
                >
                  <template #prepend><q-icon name="location_city" /></template>
                </q-input>
                <q-input
                  v-model.trim="customer.address"
                  class="col-12"
                  outlined
                  autogrow
                  type="textarea"
                  label="Adresse ou lien de localisation (optionnel)"
                  hint="Rue, numéro, bâtiment… ou collez un lien Google Maps pour une position exacte"
                  autocomplete="street-address"
                  maxlength="500"
                  :error="!!fieldErrors.address"
                  :error-message="fieldErrors.address"
                >
                  <template #prepend><q-icon :name="addressIsLink ? 'place' : 'home'" /></template>
                  <template v-if="addressIsLink" #append>
                    <q-btn
                      flat
                      round
                      dense
                      icon="open_in_new"
                      :href="customer.address"
                      target="_blank"
                      rel="noopener"
                      title="Vérifier la localisation"
                    />
                  </template>
                </q-input>
                <q-input
                  v-model.trim="customer.note"
                  class="col-12"
                  outlined
                  autogrow
                  type="textarea"
                  label="Informations complémentaires (optionnel)"
                  hint="Horaires de livraison, point de repère, précision sur un article…"
                  maxlength="1000"
                  counter
                  :error="!!fieldErrors.note"
                  :error-message="fieldErrors.note"
                >
                  <template #prepend><q-icon name="chat" /></template>
                </q-input>
              </q-form>
            </q-card-section>
          </q-card>

          <q-btn
            v-if="step === 'cart'"
            class="q-mt-md"
            flat
            no-caps
            color="primary"
            icon="arrow_back"
            label="Continuer mes achats"
            to="/shop"
          />
          <q-btn
            v-else
            class="q-mt-md"
            flat
            no-caps
            color="primary"
            icon="arrow_back"
            label="Retour au panier"
            :disable="submitting"
            @click="step = 'cart'"
          />
        </div>

        <!-- RÉCAPITULATIF -->
        <div class="col-12 col-md-4">
          <q-card flat class="summary rounded-borders">
            <q-card-section>
              <div class="text-h6">Récapitulatif</div>
            </q-card-section>
            <q-card-section class="q-pt-none">
              <div class="row justify-between q-mb-sm">
                <span>Articles ({{ cart.count }})</span>
                <span>{{ formatPrice(cart.total + cart.savings) }}</span>
              </div>
              <div v-if="cart.savings > 0" class="row justify-between text-negative q-mb-sm">
                <span>Promotions</span>
                <span>-{{ formatPrice(cart.savings) }}</span>
              </div>
              <div class="row justify-between q-mb-sm" :class="{ 'text-grey-7': deliveryPrice === null }">
                <span>Livraison<template v-if="selectedWilaya"> ({{ selectedWilaya.name }})</template></span>
                <span v-if="!selectedWilaya">Selon la wilaya</span>
                <span v-else-if="deliveryPrice === null">Communiquée par téléphone</span>
                <span v-else>{{ formatPrice(deliveryPrice) }}</span>
              </div>
              <q-separator class="q-my-md" />
              <div class="row justify-between text-h6">
                <span>Total</span>
                <span class="text-primary">{{ formatPrice(grandTotal) }}</span>
              </div>
              <div class="row items-center no-wrap q-mt-md text-grey-8">
                <q-icon name="payments" size="20px" class="q-mr-sm" />
                <span>Paiement à la livraison, en espèces.</span>
              </div>
            </q-card-section>
            <q-card-actions class="q-pa-md">
              <q-btn
                v-if="step === 'cart'"
                class="full-width"
                size="lg"
                unelevated
                no-caps
                color="primary"
                icon-right="arrow_forward"
                label="Valider mon panier"
                :loading="refreshing"
                @click="goToCheckout"
              />
              <q-btn
                v-else
                class="full-width"
                size="lg"
                unelevated
                no-caps
                color="primary"
                icon="check"
                label="Confirmer la commande"
                :loading="submitting"
                @click="form?.submit()"
              />
            </q-card-actions>
          </q-card>
        </div>
      </div>
    </div>
  </q-page>
</template>

<script>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useQuasar } from 'quasar'
import ProductPrice from 'components/ProductPrice.vue'
import { api } from 'src/boot/axios'
import { useCartStore } from 'src/stores/cart'
import { formatPrice } from 'src/utils/products'

const PHONE_PATTERN = /^(\+|00)?\d{9,15}$/
const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/

export default {
  components: { ProductPrice },

  setup() {
    const $q = useQuasar()
    const router = useRouter()
    const cart = useCartStore()

    const step = ref('cart')
    const form = ref(null)
    const refreshing = ref(false)
    const submitting = ref(false)
    const notices = ref([])
    const fieldErrors = ref({})
    const itemErrors = ref({})

    const customer = reactive({
      first_name: '',
      last_name: '',
      phone: '',
      email: '',
      wilaya_id: null,
      commune: '',
      address: '',
      note: '',
    })

    // Wilayas the shop delivers to, with their delivery price (null: quoted by phone).
    const wilayas = ref([])
    const wilayasLoading = ref(false)
    const wilayaSearch = ref('')

    const loadWilayas = async () => {
      wilayasLoading.value = true
      try {
        const { data } = await api.get('/wilayas')
        wilayas.value = data.map(wilaya => ({
          ...wilaya,
          delivery_price: wilaya.delivery_price === null ? null : Number(wilaya.delivery_price),
          label: `${String(wilaya.code).padStart(2, '0')} - ${wilaya.name}`,
        }))
      } catch (error) {
        console.error('Impossible de charger les wilayas :', error)
      } finally {
        wilayasLoading.value = false
      }
    }

    // Accents ignored, so "bejaia" finds Béjaïa; the number works too ("16").
    const normalize = text => text.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase()

    const wilayaOptions = computed(() => {
      const search = normalize(wilayaSearch.value.trim())
      return search ? wilayas.value.filter(wilaya => normalize(wilaya.label).includes(search)) : wilayas.value
    })

    const filterWilayas = (value, update) => update(() => { wilayaSearch.value = value })

    const selectedWilaya = computed(() => wilayas.value.find(wilaya => wilaya.id === customer.wilaya_id) ?? null)
    const deliveryPrice = computed(() => selectedWilaya.value?.delivery_price ?? null)
    const grandTotal = computed(() => cart.total + (deliveryPrice.value ?? 0))
    const addressIsLink = computed(() => /^https?:\/\/\S+$/i.test(customer.address))

    const required = (message) => (value) => !!value || message
    const validPhone = (value) => PHONE_PATTERN.test(value.replace(/[\s.\-()]/g, '')) || 'Numéro de téléphone invalide'
    const validEmail = (value) => !value || EMAIL_PATTERN.test(value) || 'Adresse email invalide'

    const refreshCart = async () => {
      refreshing.value = true
      try {
        notices.value = await cart.refresh()
      } catch (error) {
        console.error('Impossible de vérifier le panier :', error)
      } finally {
        refreshing.value = false
      }
    }

    const removeItem = (item) => {
      cart.remove(item.variantId)
      $q.notify({
        message: `${item.title} retiré du panier`,
        timeout: 4000,
        actions: [{
          label: 'Annuler',
          color: 'white',
          handler: () => cart.add(
            { id: item.productId, title: item.title, price: item.originalPrice ?? item.price, current_price: item.price },
            { id: item.variantId, size: item.size, color: item.color, color_code: item.colorCode, stock: item.stock },
            item.quantity,
            item.image,
          ),
        }],
      })
    }

    const goToCheckout = async () => {
      // Check prices and stock one last time before asking for the customer's details.
      await refreshCart()
      if (!cart.isEmpty && !notices.value.length) step.value = 'checkout'
    }

    const submitOrder = async () => {
      submitting.value = true
      fieldErrors.value = {}
      itemErrors.value = {}

      // The price shown in the cart: the order is refused if it changed in the meantime.
      const items = cart.items.map(item => ({ variant_id: item.variantId, quantity: item.quantity, expected_price: item.price }))

      try {
        const { data: order } = await api.post('/orders', {
          ...customer,
          // The delivery price shown: the order is refused if it changed in the meantime.
          expected_delivery_price: deliveryPrice.value,
          items,
        })

        cart.clear()
        router.replace({
          name: 'order.confirmation',
          params: { reference: order.reference },
          state: {
            order: JSON.parse(JSON.stringify({
              reference: order.reference,
              first_name: order.first_name,
              phone: order.phone,
              email: order.email,
              total: order.total,
            })),
          },
        })
      } catch (error) {
        const errors = error.response?.status === 422 ? error.response.data.errors ?? {} : null

        if (!errors) {
          $q.notify({ type: 'negative', message: 'La commande n’a pas pu être envoyée. Vérifiez votre connexion et réessayez.' })
          return
        }

        const fields = {}
        const lines = {}
        Object.entries(errors).forEach(([key, messages]) => {
          const match = key.match(/^items\.(\d+)\./)
          if (match) {
            const line = items[Number(match[1])]
            if (line) lines[line.variant_id] = messages[0]
          } else {
            fields[key] = messages[0]
          }
        })
        fieldErrors.value = fields
        itemErrors.value = lines

        // Delivery price changed or wilaya no longer delivered: show the current list.
        if (fields.wilaya_id) await loadWilayas()

        if (Object.keys(lines).length || errors.items) {
          // A stock or price problem: update the cart and send the customer back to it.
          const priceChanged = Object.keys(errors).some(key => /^items\.\d+\.price$/.test(key))
          await refreshCart()
          step.value = 'cart'
          $q.notify({
            type: 'warning',
            message: priceChanged
              ? 'Le prix de certains articles a changé. Votre panier a été mis à jour : vérifiez-le avant de commander.'
              : 'Certains articles ne sont plus disponibles en quantité suffisante. Votre panier a été mis à jour.',
          })
        }
      } finally {
        submitting.value = false
      }
    }

    onMounted(() => {
      if (!cart.isEmpty) {
        refreshCart()
        loadWilayas()
      }
    })

    return {
      cart,
      step,
      form,
      refreshing,
      submitting,
      notices,
      fieldErrors,
      itemErrors,
      customer,
      wilayaOptions,
      wilayasLoading,
      filterWilayas,
      selectedWilaya,
      deliveryPrice,
      grandTotal,
      addressIsLink,
      formatPrice,
      required,
      validPhone,
      validEmail,
      removeItem,
      goToCheckout,
      submitOrder,
    }
  },
}
</script>

<style scoped>
.cart-container {
  max-width: 1100px;
  margin: 0 auto;
}

.cart-thumb {
  width: 88px;
  aspect-ratio: 5 / 6;
}

.item-title {
  text-decoration: none;
}

.item-title:hover {
  text-decoration: underline;
}

.color-dot {
  display: inline-block;
  width: 14px;
  height: 14px;
  border-radius: 50%;
  border: 1px solid rgba(0, 0, 0, 0.2);
}

.quantity {
  border: 1px solid rgba(0, 0, 0, 0.15);
  border-radius: 4px;
  height: 36px;
  padding: 0 2px;
}

.quantity__value {
  min-width: 28px;
  text-align: center;
  font-weight: 500;
}

@media (min-width: 1024px) {
  .summary {
    position: sticky;
    top: 80px;
  }
}
</style>
