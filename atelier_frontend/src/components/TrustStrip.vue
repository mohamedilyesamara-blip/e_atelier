<template>
  <!-- Ce qui rassure avant un premier achat : livraison, paiement, confirmation, tailles. -->
  <section class="trust-strip" :aria-label="$t('home.trust.label')">
    <ul class="trust-strip__list">
      <li v-for="item in items" :key="item.key" class="trust-strip__item">
        <span class="trust-strip__icon">
          <q-icon :name="item.icon" size="26px" />
        </span>
        <span>
          <span class="trust-strip__title">{{ $t(`home.trust.${item.key}.title`) }}</span>
          <span class="trust-strip__text">{{ $t(`home.trust.${item.key}.text`) }}</span>
        </span>
      </li>
    </ul>
  </section>
</template>

<script>
const ITEMS = [
  { key: 'delivery', icon: 'local_shipping' },
  { key: 'cash', icon: 'payments' },
  { key: 'phone', icon: 'phone_in_talk' },
  { key: 'sizes', icon: 'straighten' },
]

export default {
  name: 'TrustStrip',
  setup() {
    return { items: ITEMS }
  },
}
</script>

<style scoped lang="scss">
.trust-strip {
  background: white;
  border-bottom: 1px solid rgba($primary, 0.12);
}

.trust-strip__list {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 16px;
  max-width: 1300px;
  margin: 0 auto;
  padding: 20px 16px;
  list-style: none;
}

.trust-strip__item {
  display: flex;
  align-items: center;
  gap: 12px;
}

.trust-strip__icon {
  flex: none;
  display: flex;
  align-items: center;
  justify-content: center;
  width: 48px;
  height: 48px;
  border-radius: 50%;
  background: rgba($primary, 0.1);
  color: $primary;
}

.trust-strip__title {
  display: block;
  font-weight: 600;
  color: $primary;
  line-height: 1.3;
}

.trust-strip__text {
  display: block;
  font-size: 0.85rem;
  color: $grey-7;
  line-height: 1.3;
}

/* Tablets: two per row. Phones: two compact columns, icon above the text. */
@media (max-width: 1023px) {
  .trust-strip__list {
    grid-template-columns: repeat(2, 1fr);
  }
}

@media (max-width: 599px) {
  .trust-strip__list {
    gap: 14px 10px;
    padding: 16px 12px;
  }

  .trust-strip__item {
    flex-direction: column;
    text-align: center;
    gap: 6px;
  }

  .trust-strip__icon {
    width: 40px;
    height: 40px;
  }

  .trust-strip__title {
    font-size: 0.9rem;
  }

  .trust-strip__text {
    font-size: 0.78rem;
  }
}
</style>
