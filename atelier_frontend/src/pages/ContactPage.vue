<template>
  <q-page class="row justify-center q-pa-md">

    <div style="max-width: 1000px; width: 100%" class="row q-col-gutter-lg">

      <!-- FORMULAIRE -->
      <div class="col-12 col-md-6">

        <div class="text-h4 text-primary q-mb-md">Contactez-nous</div>

        <q-form @submit="onSubmit" class="q-gutter-md">

          <q-input v-model="form.name" label="Nom" outlined dense :rules="[val => !!val || 'Nom requis']" />

          <q-input v-model="form.email" label="Email" type="email" outlined dense :rules="[
            val => !!val || 'Email requis',
            val => /.+@.+\..+/.test(val) || 'Email invalide'
          ]" />

          <q-input v-model="form.message" label="Message" type="textarea" outlined autogrow
            :rules="[val => !!val || 'Message requis']" />

          <q-btn type="submit" label="Envoyer" color="primary" unelevated class="full-width" />

        </q-form>

      </div>

      <!-- INFOS -->
      <div class="col-12 col-md-6">

        <div class="text-h5 text-primary q-mb-md">Informations</div>

        <q-card flat bordered class="q-pa-md">

          <div class="q-mb-md">
            📍 Adresse :
            <div class="text-grey-7">Alger, Algérie</div>
          </div>

          <div class="q-mb-md">
            📞 Téléphone :
            <div class="text-grey-7">+33 6 88 67 05 48</div>
          </div>

          <div class="q-mb-md">
            📧 Email :
            <div class="text-grey-7">contact@divamode.com</div>
          </div>

          <div class="q-mt-md">
            <q-btn icon="mdi-instagram" flat round />
            <q-btn icon="mdi-facebook" flat round />
            <q-btn icon="mdi-youtube" flat round />
          </div>

        </q-card>

      </div>

    </div>

  </q-page>
</template>

<script>
import { ref } from 'vue'
import { useQuasar } from 'quasar'

export default {
  setup() {
    const $q = useQuasar()

    const form = ref({
      name: '',
      email: '',
      message: ''
    })

    const onSubmit = () => {
      console.log('Message envoyé :', form.value)

      $q.notify({
        type: 'positive',
        message: 'Message envoyé avec succès !'
      })

      form.value = {
        name: '',
        email: '',
        message: ''
      }
    }

    return {
      form,
      onSubmit
    }
  }
}
</script>

<style scoped></style>