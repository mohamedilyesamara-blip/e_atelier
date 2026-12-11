const routes = [
  {
    path: '/',
    component: () => import('layouts/MainLayout.vue'),
    children: [
      { path: '', component: () => import('pages/IndexPage.vue') },
      { path: 'product/:id', name: 'product.show', component: () => import('src/pages/ProductPage.vue') },
      { path: 'shop', component: () => import('src/pages/ShopPage.vue') },
      { path: 'collections', name: 'collections', component: () => import('src/pages/CollectionsPage.vue') },
      { path: 'collections/:slug', name: 'collection.show', component: () => import('src/pages/CollectionPage.vue') },
      { path: 'panier', name: 'cart', component: () => import('src/pages/CartPage.vue') },
      { path: 'commande/:reference', name: 'order.confirmation', component: () => import('src/pages/OrderConfirmationPage.vue') },
      { path: 'about', component: () => import('src/pages/AboutPage.vue') },
      { path: 'contact', component: () => import('src/pages/ContactPage.vue') },
      { path: 'politique-de-confidentialite', name: 'policy', component: () => import('src/pages/PolicyPage.vue') },
      {
        path: ':catchAll(.*)*',
        component: () => import('pages/ErrorNotFound.vue')
      }
    ]
  },

  // Always leave this as last one,
  // but you can also remove it
]

export default routes
