<template>
  <q-page class="q-px-md q-py-xl">
    <q-card flat class="confirmation rounded-borders text-center q-pa-lg">
      <q-icon name="check_circle" color="positive" size="80px" />
      <h1 class="text-h4 text-primary q-mt-md q-mb-sm">
        {{ order?.first_name ? $t('confirmation.thanksName', { name: order.first_name }) : $t('confirmation.thanks') }}
      </h1>
      <div class="text-subtitle1 text-grey-8">
        {{ $t('confirmation.number') }} <span class="text-weight-bold text-dark">{{ reference }}</span>
      </div>

      <q-separator class="q-my-lg" />

      <div class="text-body1">
        <i18n-t keypath="confirmation.processing" tag="span">
          <template #status><strong>{{ $t('confirmation.status') }}</strong></template>
        </i18n-t>
        {{ ' ' }}
        <i18n-t v-if="order" :keypath="order.email ? 'confirmation.byPhoneOrEmail' : 'confirmation.byPhone'" tag="span">
          <template #phone><strong dir="ltr">{{ order.phone }}</strong></template>
          <template #email><strong>{{ order.email }}</strong></template>
        </i18n-t>
        <template v-else>{{ $t('confirmation.byPhoneOrEmailGeneric') }}</template>
      </div>

      <div v-if="order?.total" class="row items-center justify-center q-gutter-sm q-mt-md text-grey-8">
        <q-icon name="payments" size="20px" />
        <span>{{ $t('confirmation.cashOnDelivery', { total: formattedTotal }) }}</span>
      </div>

      <q-btn class="q-mt-xl" unelevated color="primary" icon="storefront" :label="$t('common.continueShopping')" to="/shop" />
    </q-card>
  </q-page>
</template>

<script>
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import { formatPrice } from 'src/utils/products'

export default {
  setup() {
    const route = useRoute()
    // Details are passed through history state by the cart page; after a reload only the reference remains.
    const order = window.history.state?.order ?? null

    const formattedTotal = computed(() => formatPrice(order?.total))

    return {
      order,
      reference: route.params.reference,
      formattedTotal,
    }
  },
}
</script>

<style scoped>
.confirmation {
  max-width: 640px;
  margin: 0 auto;
}
</style>
