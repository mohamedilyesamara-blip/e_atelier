<template>
  <section class="size-guide" aria-labelledby="size-guide-title">
    <div class="text-center q-mb-md">
      <!-- <div class="font-fleur text-h3 text-primary size-guide__script">Guide des tailles</div> -->
      <h2 id="size-guide-title" class="text-overline text-primary-1 q-my-none size-guide__subtitle">
        {{ $t('sizeGuide.subtitle') }}
      </h2>
    </div>

    <q-markup-table flat bordered separator="cell" class="size-guide__table">
      <thead>
        <tr class="size-guide__sizes">
          <th class="text-left">{{ $t('sizeGuide.orderSize') }}</th>
          <th
            v-for="size in sizes"
            :key="size.label"
            colspan="2"
            class="text-center"
            :class="{ 'is-selected': size.label === selectedLabel }"
          >
            {{ size.label }}
          </th>
        </tr>
        <tr class="size-guide__eu">
          <th class="text-left">{{ $t('sizeGuide.euSize') }}</th>
          <th
            v-for="(column, index) in columns"
            :key="column.eu"
            class="text-center"
            :class="{ 'is-selected': isSelectedColumn(index) }"
          >
            {{ column.eu }}
          </th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="row in measures" :key="row.key">
          <th scope="row" class="text-left text-primary-1">{{ $t(`sizeGuide.${row.key}`) }}</th>
          <td
            v-for="(value, index) in row.values"
            :key="index"
            class="text-center"
            :class="{ 'is-selected': isSelectedColumn(index) }"
          >
            {{ value }}
          </td>
        </tr>
      </tbody>
    </q-markup-table>

  </section>
</template>

<script>
import { computed } from 'vue'

// Source : imagesTests/tailles.csv. Each ordered size covers two EU sizes.
const SIZES = [
  { label: 'S', eu: ['34', '36'] },
  { label: 'M', eu: ['38', '40'] },
  { label: 'L', eu: ['42', '44'] },
  { label: 'XL', eu: ['46', '48'] },
  { label: 'XXL', eu: ['50', '52'] },
]

// One entry per measure column, in table order.
const COLUMNS = SIZES.flatMap(size => size.eu.map(eu => ({ label: size.label, eu })))

const MEASURES = [
  { key: 'chest', values: ['80', '84', '88', '92', '96', '100', '104', '110', '116', '122'] },
  { key: 'waist', values: ['56/61', '61/64', '64/67', '67/72', '72/76', '76/79', '79/84', '84/88', '88/94', '93/101'] },
  { key: 'hips', values: ['78/90', '90/94', '94/98', '98/102', '102/106', '106/110', '110/114', '114/118', '118/124', '124/130'] },
]

export default {
  name: 'SizeGuide',

  props: {
    /**
     * Size chosen on the product page. A letter (M) highlights its two columns,
     * an EU size (38) only its own. Sizes outside the chart (XS) highlight nothing.
     */
    selectedSize: { type: String, default: null },
  },

  setup(props) {
    const selectedLabel = computed(() =>
      SIZES.find(size => size.label === props.selectedSize || size.eu.includes(props.selectedSize))?.label ?? null,
    )

    const isSelectedColumn = index => {
      const column = COLUMNS[index]
      return column.label === props.selectedSize || column.eu === props.selectedSize
    }

    return { sizes: SIZES, columns: COLUMNS, measures: MEASURES, selectedLabel, isSelectedColumn }
  },
}
</script>

<style scoped lang="scss">
.size-guide {
  // max-width: 960px;
  margin: 0 auto;
}

.size-guide__script {
  line-height: 1.2;
}

.size-guide__subtitle {
  letter-spacing: 0.2em;
}

.size-guide__table {
  background: transparent;
  border-color: rgba($primary, 0.25);
  white-space: nowrap;

  th,
  td {
    border-color: rgba($primary, 0.2);
    transition: background-color 0.2s;
  }

  thead th {
    font-weight: 500;
  }

  .size-guide__sizes th {
    background: $primary;
    color: white;
    font-size: 15px;
    letter-spacing: 0.08em;
  }

  .size-guide__eu th {
    background: $secondary;
    color: $primary_1;
  }

  tbody th {
    font-weight: 500;
    background: rgba($secondary, 0.45);
  }

  tbody tr:hover td {
    background: rgba($secondary, 0.35);
  }

  .size-guide__sizes th.is-selected {
    background: $primary_1;
  }

  .size-guide__eu th.is-selected,
  td.is-selected,
  tbody tr:hover td.is-selected {
    background: rgba($primary, 0.14);
    color: $primary_1;
    font-weight: 600;
  }
}
</style>
