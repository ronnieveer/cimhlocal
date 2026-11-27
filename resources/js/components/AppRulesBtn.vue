<script setup>
const props = defineProps({
  pageKey: { type: String, required: true },
  tabKey: { type: String, default: '' },
  label: { type: String, default: 'Rules' },
  size: { type: String, default: 'small' },
  variant: { type: String, default: 'tonal' },
  color: { type: String, default: 'primary' },
})

const isDialogVisible = ref(false)
const isLoading = ref(false)
const loadError = ref('')
const rules = ref([])

/**
 * Loads the display-only rules an administrator wrote for this page (and
 * optionally one tab of it) under Access Control > Application Rules:
 *
 *   <AppRulesBtn page-key="salary-emp-details" tab-key="work" />
 *
 * pageKey is the page's CASL subject / route name - the same string the page
 * passes to definePage meta and to menuInfo(). The server re-checks that the
 * caller may read that subject before returning anything, so hiding the button
 * is a convenience, not the protection.
 *
 * Rules are rendered as plain text with preserved line breaks and are never
 * interpolated as HTML, so rule content can never inject markup into the app.
 */
const loadRules = async () => {
  isLoading.value = true
  loadError.value = ''

  try {
    const response = await $api('/application-rules/page', {
      query: {
        pageKey: props.pageKey,
        tabKey: props.tabKey || undefined,
      },
    })

    rules.value = response.rules ?? []
  }
  catch (err) {
    rules.value = []
    loadError.value = err?.response?._data?.message || 'Unable to load the rules.'
  }
  finally {
    isLoading.value = false
  }
}

// Fetched on open rather than on mount: the button sits on pages that may never
// be clicked, and rules can change without the page being reloaded.
const openRules = () => {
  isDialogVisible.value = true
  loadRules()
}
</script>

<template>
  <VBtn
    :prepend-icon="props.label ? 'tabler-info-circle' : undefined"
    :icon="props.label ? false : 'tabler-info-circle'"
    :color="props.color"
    :variant="props.variant"
    :size="props.size"
    @click="openRules"
  >
    {{ props.label || '' }}
  </VBtn>

  <VDialog
    v-model="isDialogVisible"
    :width="$vuetify.display.smAndDown ? 'auto' : 760"
  >
    <VCard>
      <VCardItem class="pa-6 pb-3">
        <template #prepend>
          <VAvatar
            color="primary"
            variant="tonal"
            size="42"
            rounded
          >
            <VIcon
              icon="tabler-info-circle"
              size="24"
            />
          </VAvatar>
        </template>

        <VCardTitle class="ps-3">
          {{ props.label }}
        </VCardTitle>
        <VCardSubtitle class="ps-3">
          Reference notes for this screen. Maintained under Access Control &rarr; Application Rules.
        </VCardSubtitle>

        <template #append>
          <IconBtn @click="isDialogVisible = false">
            <VIcon
              icon="tabler-x"
              size="22"
            />
          </IconBtn>
        </template>
      </VCardItem>

      <VDivider />

      <VCardText class="pa-6">
        <VProgressLinear
          v-if="isLoading"
          indeterminate
        />

        <template v-else>
          <VAlert
            v-if="loadError"
            type="error"
            variant="tonal"
            :text="loadError"
          />

          <VAlert
            v-else-if="!rules.length"
            type="info"
            variant="tonal"
            text="No rules have been published for this screen yet."
          />

          <div
            v-else
            class="d-flex flex-column gap-4"
          >
            <div
              v-for="rule in rules"
              :key="rule.ruleID"
            >
              <div class="text-subtitle-2 font-weight-bold mb-1">
                {{ rule.ruleTitle }}
              </div>
              <div class="text-body-2 app-rules-text">
                {{ rule.ruleContent }}
              </div>
            </div>
          </div>
        </template>
      </VCardText>
    </VCard>
  </VDialog>
</template>

<style scoped>
/* Rules are authored as plain text with line breaks, so they are shown as
   authored instead of being collapsed into one paragraph by HTML. */
.app-rules-text {
  white-space: pre-wrap;
}
</style>