import { defineStore } from 'pinia'
import { computed, ref, watch } from 'vue'
import { api } from 'src/boot/axios'
import { currentPrice, formatPrice } from 'src/utils/products'
import { i18n } from 'src/boot/i18n'

const t = i18n.global.t
// "Robe (M, Rouge)"
const lineName = (item) => t('cart.lineName', { title: item.title, size: item.size, color: item.color })

const STORAGE_KEY = 'amounia-cart'
// Must match the per-line limit enforced by the API (OrderController).
export const MAX_QUANTITY_PER_LINE = 20

const loadItems = () => {
  try {
    const saved = JSON.parse(localStorage.getItem(STORAGE_KEY) ?? '[]')
    return Array.isArray(saved) ? saved : []
  } catch {
    return []
  }
}

export const useCartStore = defineStore('cart', () => {
  // Each line: { variantId, productId, title, image, price, originalPrice, size, color, colorCode, stock, quantity }
  // `price` is the unit price charged (the promotional one during a promotion), `originalPrice` the regular one.
  const items = ref(loadItems())

  watch(items, (value) => {
    try {
      localStorage.setItem(STORAGE_KEY, JSON.stringify(value))
    } catch {
      // Storage may be unavailable (private browsing): the cart still works for this visit.
    }
  }, { deep: true })

  const count = computed(() => items.value.reduce((total, item) => total + item.quantity, 0))
  const total = computed(() => items.value.reduce((sum, item) => sum + item.price * item.quantity, 0))
  const savings = computed(() => items.value.reduce(
    (sum, item) => sum + Math.max(0, (item.originalPrice ?? item.price) - item.price) * item.quantity,
    0,
  ))
  const isEmpty = computed(() => items.value.length === 0)

  const maxFor = (item) => Math.min(item.stock, MAX_QUANTITY_PER_LINE)
  const find = (variantId) => items.value.find(item => item.variantId === variantId)

  /**
   * Adds a variant to the cart and returns the quantity actually added,
   * which can be lower than requested when stock runs out.
   */
  const add = (product, variant, quantity = 1, image = '') => {
    const existing = find(variant.id)

    if (existing) {
      existing.stock = variant.stock
      existing.price = currentPrice(product)
      existing.originalPrice = Number(product.price)
      const before = existing.quantity
      existing.quantity = Math.min(before + quantity, maxFor(existing))
      return existing.quantity - before
    }

    const line = {
      variantId: variant.id,
      productId: product.id,
      title: product.title,
      image,
      price: currentPrice(product),
      originalPrice: Number(product.price),
      size: variant.size,
      color: variant.color,
      colorCode: variant.color_code ?? null,
      stock: variant.stock,
      quantity: 0,
    }
    line.quantity = Math.min(quantity, maxFor(line))

    if (line.quantity > 0) items.value.push(line)

    return line.quantity
  }

  const setQuantity = (variantId, quantity) => {
    const item = find(variantId)
    if (!item) return
    item.quantity = Math.max(1, Math.min(Math.floor(quantity) || 1, maxFor(item)))
  }

  const remove = (variantId) => {
    items.value = items.value.filter(item => item.variantId !== variantId)
  }

  const clear = () => {
    items.value = []
  }

  /**
   * Reloads price and stock from the API. Lines whose variant no longer exists or is
   * sold out are removed, quantities above the stock are lowered, and price changes
   * (a promotion that started or ended) are reported.
   * Returns the list of changes so the page can tell the customer.
   */
  const refresh = async () => {
    const productIds = [...new Set(items.value.map(item => item.productId))]
    const responses = await Promise.allSettled(productIds.map(id => api.get(`/products/${id}`)))
    const variants = new Map()
    // Products we got a definite answer for (loaded, or deleted). Network errors are not checked.
    const checkedProducts = new Set()

    responses.forEach((response, index) => {
      if (response.status === 'fulfilled') {
        const product = response.value.data
        checkedProducts.add(productIds[index])
        ;(product.variants ?? []).forEach(variant => variants.set(variant.id, { product, variant }))
      } else if (response.reason?.response?.status === 404) {
        checkedProducts.add(productIds[index])
      }
    })

    const changes = []

    items.value = items.value.filter(item => {
      const match = variants.get(item.variantId)

      if (!match) {
        if (!checkedProducts.has(item.productId)) return true
        changes.push(t('cart.changes.unavailable', { item: lineName(item) }))
        return false
      }

      const previousPrice = item.price

      item.price = currentPrice(match.product)
      item.originalPrice = Number(match.product.price)
      item.title = match.product.title ?? item.title
      item.stock = match.variant.stock

      if (item.stock < 1) {
        changes.push(t('cart.changes.soldOut', { item: lineName(item) }))
        return false
      }

      if (item.price !== previousPrice) {
        changes.push(t('cart.changes.price', { item: lineName(item), from: formatPrice(previousPrice), to: formatPrice(item.price) }))
      }

      if (item.quantity > maxFor(item)) {
        item.quantity = maxFor(item)
        changes.push(t('cart.changes.quantity', { item: lineName(item), quantity: item.quantity }))
      }

      return true
    })

    return changes
  }

  return { items, count, total, savings, isEmpty, maxFor, add, setQuantity, remove, clear, refresh }
})
