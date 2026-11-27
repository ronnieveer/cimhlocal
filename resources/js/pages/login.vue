<!-- ❗Errors in the form are set on line 60 -->
<script setup>
import { VForm } from 'vuetify/components/VForm'
import { useGenerateImageVariant } from '@core/composable/useGenerateImageVariant'
import authV2LoginIllustrationBorderedDark from '@images/pages/auth-v2-login-illustration-bordered-dark.png'
import authV2LoginIllustrationBorderedLight from '@images/pages/auth-v2-login-illustration-bordered-light.png'
import authV2LoginIllustrationDark from '@images/pages/auth-v2-login-illustration-dark.png'
import authV2LoginIllustrationLight from '@images/pages/auth-v2-login-illustration-light.png'
import authV2MaskDark from '@images/pages/misc-mask-dark.png'
import authV2MaskLight from '@images/pages/misc-mask-light.png'
import { VNodeRenderer } from '@layouts/components/VNodeRenderer'
import { themeConfig } from '@themeConfig'
import { useAuthStore } from '@/stores/auth'
import { usePrecognitiveValidation } from '@/composables/usePrecognitiveValidation'

const authThemeImg = useGenerateImageVariant(authV2LoginIllustrationLight, authV2LoginIllustrationDark, authV2LoginIllustrationBorderedLight, authV2LoginIllustrationBorderedDark, true)
const authThemeMask = useGenerateImageVariant(authV2MaskLight, authV2MaskDark)

definePage({
  meta: {
    layout: 'blank',
    unauthenticatedOnly: true,
  },
})

const isPasswordVisible = ref(false)
const router = useRouter()
const authStore = useAuthStore()

const refVForm = ref()

const credentials = ref({
  login: '',
  password: '',
})

const {
  errors,
  validating,
  validate,
  clearErrors,
  setErrors,
  cancelPending,
} = usePrecognitiveValidation({
  method: 'POST',
  url: '/auth/login',
  data: credentials,
  validationTimeout: 500,
})

const rememberMe = ref(false)

const savedCredentials = () => {
  try {
    const raw = localStorage.getItem('cimh-remembered-credentials')

    return raw ? JSON.parse(raw) : null
  }
  catch {
    return null
  }
}

const rememberCredentials = () => {
  try {
    if (rememberMe.value)

      // Only store the login (username), never the password
      localStorage.setItem('cimh-remembered-credentials', JSON.stringify({ login: credentials.value.login }))
    else
      localStorage.removeItem('cimh-remembered-credentials')
  }
  catch {
    // Storage unavailable - remember me just won't persist
  }
}

onMounted(() => {
  const saved = savedCredentials()
  if (saved) {
    credentials.value.login = saved.login

    // Never restore password from storage - user must re-enter it
    rememberMe.value = true

    // Clean up any legacy stored password from previous versions
    if (saved.password) {
      try {
        localStorage.setItem('cimh-remembered-credentials', JSON.stringify({ login: saved.login }))
      }
      catch {
        // Storage unavailable
      }
    }
  }
})

const login = async () => {
  cancelPending()
  clearErrors()

  try {
    await authStore.login(credentials.value.login, credentials.value.password, rememberMe.value)
    rememberCredentials()

    // Everyone lands on the dashboard after a successful login. The '/'
    // index redirect resolves it for any authenticated user.
    // ❗ nextTick is required to wait for DOM updates and later redirect
    await nextTick(() => {
      router.replace('/')
    })
  }
  catch (err) {
    // Generic server message (401) or validation errors (422) from the backend
    const data = err?.response?._data

    setErrors(data?.errors || {
      login: [data?.message || 'The provided credentials do not match our records.'],
    })
  }
}

const onSubmit = () => {
  refVForm.value?.validate().then(({ valid: isValid }) => {
    if (isValid)
      login()
  })
}
</script>

<template>
  <RouterLink to="/">
    <div class="auth-logo d-flex align-center gap-x-3">
      <VNodeRenderer :nodes="themeConfig.app.logo" />
      <h1 class="auth-title">
        {{ themeConfig.app.title }}
      </h1>
    </div>
  </RouterLink>

  <VRow
    no-gutters
    class="auth-wrapper bg-surface"
  >
    <VCol
      md="8"
      class="d-none d-md-flex"
    >
      <div class="position-relative bg-background w-100 me-0">
        <div
          class="d-flex align-center justify-center w-100 h-100"
          style="padding-inline: 6.25rem;"
        >
          <VImg
            max-width="613"
            aspect-ratio="0.89"
            :src="authThemeImg"
            class="auth-illustration mt-16 mb-2"
          />
        </div>

        <img
          class="auth-footer-mask"
          :src="authThemeMask"
          alt="auth-footer-mask"
          height="280"
          width="100"
        >
      </div>
    </VCol>

    <VCol
      cols="12"
      md="4"
      class="auth-card-v2 d-flex align-center justify-center"
    >
      <VCard
        flat
        :max-width="500"
        class="mt-12 mt-sm-0 pa-4"
      >
        <VCardText>
          <h4 class="text-h4 mb-1">
            Welcome to <span class="text-capitalize"> {{ themeConfig.app.title }} </span>! 👋🏻
          </h4>
          <p class="mb-0">
            Please sign-in to your account and start the adventure
          </p>
        </VCardText>
        <VCardText>
          <VForm
            ref="refVForm"
            @submit.prevent="onSubmit"
          >
            <VRow>
              <!-- email / username -->
              <VCol cols="12">
                <AppTextField
                  v-model="credentials.login"
                  label="Email or Username"
                  placeholder="johndoe@email.com or johndoe"
                  type="text"
                  autofocus
                  :rules="[requiredValidator]"
                  :error-messages="errors.login"
                  :loading="validating"
                  @update:model-value="validate('login')"
                  @blur="validate('login', { immediate: true })"
                />
              </VCol>

              <!-- password -->
              <VCol cols="12">
                <AppTextField
                  v-model="credentials.password"
                  label="Password"
                  placeholder="············"
                  :rules="[requiredValidator]"
                  :type="isPasswordVisible ? 'text' : 'password'"
                  autocomplete="password"
                  :error-messages="errors.password"
                  :loading="validating"
                  :append-inner-icon="isPasswordVisible ? 'tabler-eye-off' : 'tabler-eye'"
                  @click:append-inner="isPasswordVisible = !isPasswordVisible"
                  @update:model-value="validate('password')"
                  @blur="validate('password', { immediate: true })"
                />

                <div class="d-flex align-center flex-wrap justify-space-between my-6">
                  <VCheckbox
                    v-model="rememberMe"
                    label="Remember me"
                  />
                  <RouterLink
                    class="text-primary ms-2 mb-1"
                    :to="{ name: 'forgot-password' }"
                  >
                    Forgot Password?
                  </RouterLink>
                </div>

                <VBtn
                  block
                  type="submit"
                >
                  Login
                </VBtn>
              </VCol>
            </VRow>
          </VForm>
        </VCardText>
      </VCard>
    </VCol>
  </VRow>
</template>

<style lang="scss">
@use "@core-scss/template/pages/page-auth";
</style>
