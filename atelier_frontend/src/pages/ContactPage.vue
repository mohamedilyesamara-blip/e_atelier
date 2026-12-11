<template>
  <q-page class=" bg-primary row justify-center q-pa-md">

    <div style="max-width: 1000px; width: 100%" class="row q-col-gutter-lg bg-secondary q-pa-md q-mt-xl q-mb-xl q-px-lg rounded-borders">

      <!-- FORMULAIRE -->
      <div class="col-12 col-md-6">

        <div class="text-h4 text-primary q-mb-sm">{{ $t('contact.title') }}</div>
        <NeedleDivider class="text-primary q-mb-xl" align="left" :lines="false" :width="120" />

        <q-form @submit="onSubmit" class="q-gutter-md">

          <q-input v-model="form.name" :label="$t('contact.name')" outlined dense :rules="[val => !!val || $t('contact.nameRequired')]" />

          <q-input v-model="form.email" :label="$t('contact.email')" type="email" outlined dense :rules="[
            val => !!val || $t('contact.emailRequired'),
            val => /.+@.+\..+/.test(val) || $t('contact.emailInvalid')
          ]" />

          <q-input v-model="form.message" :label="$t('contact.message')" type="textarea" outlined
            :rules="[val => !!val || $t('contact.messageRequired')]" />

          <q-btn type="submit" :label="$t('contact.send')" color="primary" unelevated class="full-width" :loading="sending" />

        </q-form>

      </div>

      <!-- INFOS -->
      <div class="col-12 col-md-6">

        <div class="text-h4 text-primary q-mb-lg">{{ $t('contact.info') }}</div>

        <q-card flat bordered class="q-pa-md bg-secondary">

          <div class="q-mb-md">
            📍 {{ $t('contact.address') }}
            <div class="text-grey-7">{{ $t('contact.addressValue') }}</div>
          </div>

          <div class="q-mb-md">
            📞 {{ $t('contact.phone') }}
            <div class="text-grey-7" dir="ltr">+33 6 88 67 05 48</div>
          </div>

          <div class="q-mb-md">
            📧 {{ $t('contact.emailLabel') }}
            <div class="text-grey-7">contact@amounia.com</div>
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
import { useI18n } from 'vue-i18n'
import { api } from 'src/boot/axios'
import NeedleDivider from 'src/components/brand/NeedleDivider.vue'

export default {
  components: { NeedleDivider },
  setup() {
    const $q = useQuasar()
    const { t } = useI18n()

    const form = ref({
      name: '',
      email: '',
      message: ''
    })

    const sending = ref(false)

    const onSubmit = async () => {
      sending.value = true

      try {
        await api.post('/contact', form.value)

        $q.notify({
          type: 'positive',
          message: t('contact.sent')
        })

        form.value = {
          name: '',
          email: '',
          message: ''
        }
      } catch (error) {
        const errors = error.response?.status === 422 ? error.response.data.errors ?? {} : null

        $q.notify({
          type: 'negative',
          message: errors
            ? Object.values(errors).flat()[0]
            : error.response?.status === 429
              ? t('contact.tooMany')
              : t('contact.failed')
        })
      } finally {
        sending.value = false
      }
    }

    return {
      form,
      sending,
      onSubmit
    }
  }
}
</script>

<style scoped></style>