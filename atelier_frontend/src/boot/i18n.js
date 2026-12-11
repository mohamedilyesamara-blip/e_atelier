import { boot } from 'quasar/wrappers'
import { Lang } from 'quasar'
import { createI18n } from 'vue-i18n'
import quasarFr from 'quasar/lang/fr'
import quasarEn from 'quasar/lang/en-US'
import quasarAr from 'quasar/lang/ar'
import '@fontsource/cairo/400.css'
import '@fontsource/cairo/700.css'
import fr from 'src/i18n/fr'
import en from 'src/i18n/en'
import ar from 'src/i18n/ar'
import flagFr from 'src/assets/flags/fr.svg'
import flagGb from 'src/assets/flags/gb.svg'
import flagDz from 'src/assets/flags/dz.svg'

export const LANGUAGES = [
  { code: 'fr', label: 'Français', short: 'FR', flag: flagFr, intl: 'fr-DZ', quasar: quasarFr },
  { code: 'en', label: 'English', short: 'EN', flag: flagGb, intl: 'en-GB', quasar: quasarEn },
  // Western digits (0-9), as used in Algeria.
  { code: 'ar', label: 'العربية', short: 'AR', flag: flagDz, intl: 'ar-DZ-u-nu-latn', quasar: quasarAr },
]

const STORAGE_KEY = 'lang'

const isSupported = (code) => LANGUAGES.some((language) => language.code === code)

/**
 * The visitor's own choice, otherwise the browser's language (Arabic, English), otherwise French.
 */
const initialLanguage = () => {
  const saved = localStorage.getItem(STORAGE_KEY)
  if (isSupported(saved)) return saved

  const browser = (navigator.languages?.[0] ?? navigator.language ?? '').toLowerCase()
  if (browser.startsWith('ar')) return 'ar'
  if (browser.startsWith('en')) return 'en'

  return 'fr'
}

export const i18n = createI18n({
  legacy: false,
  locale: 'fr',
  fallbackLocale: 'fr',
  messages: { fr, en, ar },
  pluralRules: {
    // Five forms in ar.js: 0 | 1 | 2 | 3 to 10 | 11 and more.
    ar: (count) => {
      if (count <= 2) return count
      return count <= 10 ? 3 : 4
    },
  },
})

/** Locale for Intl (prices, dates, sorting) matching the language shown. */
export const intlLocale = () => LANGUAGES.find((language) => language.code === i18n.global.locale.value).intl

/**
 * Shows the site in `code`: texts, Quasar components (RTL for Arabic) and the <html> lang/dir.
 */
export const setLanguage = (code) => {
  const language = LANGUAGES.find((item) => item.code === code) ?? LANGUAGES[0]

  i18n.global.locale.value = language.code
  Lang.set(language.quasar)
  document.documentElement.lang = language.code
  document.documentElement.dir = language.quasar.rtl ? 'rtl' : 'ltr'
  localStorage.setItem(STORAGE_KEY, language.code)
}

export default boot(({ app }) => {
  app.use(i18n)
  setLanguage(initialLanguage())
})
