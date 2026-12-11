// Helpers shared by every page that displays products.
import { i18n, intlLocale } from 'src/boot/i18n'

const priceFormatters = {}

/** "1 500 DA", "1,500 DA" or "1 500 دج" depending on the language shown (re-rendered when it changes). */
export const formatPrice = (value) => {
  const locale = intlLocale()
  priceFormatters[locale] ??= new Intl.NumberFormat(locale, { maximumFractionDigits: 2 })

  return i18n.global.t('price.amount', { amount: priceFormatters[locale].format(Number(value ?? 0)) })
}

/**
 * Products store their photos as a JSON list of URLs ("/storage/products/abc.jpg").
 * An array or a single image path is also accepted.
 */
export const parseImages = (images) => {
  if (!images) return []
  if (Array.isArray(images)) return images

  try {
    const parsed = JSON.parse(images)
    if (Array.isArray(parsed)) return parsed
  } catch {
    // A single image path is also supported.
  }

  return [images]
}

/**
 * Each photo of a product as `{ sm, md, lg }` URLs (cart thumbnail, card, product page).
 * Products without `photos` (e.g. an old cart) only have one size.
 */
export const productPhotos = (product) => {
  if (Array.isArray(product?.photos)) return product.photos

  return parseImages(product?.image ?? product?.images).map((url) => ({ sm: url, md: url, lg: url }))
}

/**
 * Lets the browser pick the large photo where the medium one would look blurry
 * (a card spanning a high-density phone screen).
 */
export const photoSrcset = (photo) => (photo?.md && photo?.lg ? `${photo.md} 600w, ${photo.lg} 1600w` : '')

// Width of a card: one per row on phones, two on tablets, three or four on desktops.
export const CARD_SIZES = '(max-width: 599px) 100vw, (max-width: 1023px) 50vw, 33vw'

/**
 * Price actually charged: the promotional price while the promotion runs, the regular price otherwise.
 * The API also recomputes it when the order is placed.
 */
export const currentPrice = (product) => Number(product.current_price ?? product.price ?? 0)

/**
 * The props product cards need, whatever endpoint the product comes from.
 */
export const productCard = (product) => {
  // The homepage is cached for a few minutes by the API: don't show a promotion that has just ended.
  const endsAt = product.sale_ends_at ? new Date(product.sale_ends_at) : null
  const isOnSale = Boolean(product.is_on_sale) && !(endsAt && endsAt < new Date())
  const [photo] = productPhotos(product)

  return {
    id: product.id,
    title: product.title ?? product.name ?? i18n.global.t('product.untitled'),
    description: product.description ?? '',
    image: photo?.md ?? '',
    imageSrcset: photoSrcset(photo),
    price: String(product.price ?? 0),
    currentPrice: String(isOnSale ? currentPrice(product) : product.price ?? 0),
    discountPercent: isOnSale ? product.discount_percent ?? null : null,
    isOnSale,
  }
}
