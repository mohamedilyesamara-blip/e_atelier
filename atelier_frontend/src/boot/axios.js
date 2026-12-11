import { boot } from 'quasar/wrappers'
import axios from 'axios'
import { i18n } from 'src/boot/i18n'

const api = axios.create({
  baseURL: '/api',
})

// The API answers (validation messages…) in the language shown.
api.interceptors.request.use((config) => {
  config.headers['Accept-Language'] = i18n.global.locale.value
  return config
})

export default boot(({ app }) => {
  app.config.globalProperties.$api = api
})

export { api }
