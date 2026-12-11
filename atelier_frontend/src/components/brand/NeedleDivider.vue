<template>
  <!-- Séparateur décoratif : l'aiguille et son fil du logo Amounia. Prend la couleur du texte (text-primary, text-secondary…). -->
  <div class="needle-divider" :class="`needle-divider--${align}`" aria-hidden="true">
    <span v-if="lines" class="needle-divider__line needle-divider__line--left" />
    <svg class="needle-divider__needle" viewBox="232 548 476 76" :style="{ width: `${width}px` }" focusable="false">
      <path :d="needle" fill="currentColor" fill-rule="evenodd" />
      <path :d="thread" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linecap="round"
        vector-effect="non-scaling-stroke" opacity="0.75" />
    </svg>
    <span v-if="lines" class="needle-divider__line needle-divider__line--right" />
  </div>
</template>

<script>
// Tracés identiques à ceux du kit de marque (logos_amounia/amounia-brand/aiguille).
const NEEDLE = 'M330 566 Q336 560 350 560 L688 563.5 L700 565 L688 566.5 L350 570 Q336 570 330 566 Z M337 565 a9 2 0 1 0 18 0 a9 2 0 1 0 -18 0 Z'
const THREAD = 'M346 565 C305 562 280 595 305 606 C330 616 360 594 335 582 C312 572 280 585 240 600'

export default {
  name: 'NeedleDivider',
  props: {
    width: { type: Number, default: 150 },
    lines: { type: Boolean, default: true },
    align: { type: String, default: 'center', validator: (v) => ['center', 'left'].includes(v) },
  },
  setup () {
    return { needle: NEEDLE, thread: THREAD }
  },
}
</script>

<style scoped>
.needle-divider {
  display: flex;
  align-items: center;
  gap: 16px;
  width: 100%;
}

.needle-divider--center {
  justify-content: center;
}

.needle-divider--left {
  justify-content: flex-start;
}

.needle-divider__needle {
  flex: none;
  height: auto;
  display: block;
}

.needle-divider__line {
  flex: 1;
  max-width: 220px;
  height: 1px;
  opacity: 0.35;
  background: linear-gradient(to left, currentColor, transparent);
}

.needle-divider__line--right {
  background: linear-gradient(to right, currentColor, transparent);
}

@media (max-width: 599px) {
  .needle-divider__line {
    max-width: 60px;
  }
}
</style>
