<script setup>
import { computed, ref, watch } from 'vue'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  users: { type: Array, default: () => [] },
  mode: { type: String, default: 'dm' }, // dm | group | participants
  loading: { type: Boolean, default: false },
})

const emit = defineEmits(['update:modelValue', 'search', 'submit'])

const search = ref('')
const selectedUserIds = ref([])
const groupTitle = ref('')
const role = ref('member')

const isOpen = computed({
  get: () => props.modelValue,
  set: value => emit('update:modelValue', value),
})

const title = computed(() => {
  if (props.mode === 'group')
    return 'New Group'
  if (props.mode === 'participants')
    return 'Add Participants'

  return 'New Direct Message'
})

watch(() => props.modelValue, value => {
  if (!value)
    return

  search.value = ''
  selectedUserIds.value = []
  groupTitle.value = ''
  role.value = 'member'
  emit('search', '')
})

watch(search, value => emit('search', value))

const toggleUser = id => {
  const normalized = String(id)
  if (props.mode === 'dm') {
    selectedUserIds.value = [normalized]

    return
  }

  if (selectedUserIds.value.includes(normalized))
    selectedUserIds.value = selectedUserIds.value.filter(item => item !== normalized)
  else
    selectedUserIds.value = [...selectedUserIds.value, normalized]
}

const canSubmit = computed(() => selectedUserIds.value.length > 0)

const submit = () => {
  if (!canSubmit.value)
    return

  emit('submit', {
    userIds: selectedUserIds.value.map(id => Number.isNaN(Number(id)) ? id : Number(id)),
    title: groupTitle.value.trim(),
    role: role.value,
  })
}
</script>

<template>
  <VDialog
    v-model="isOpen"
    max-width="560"
    :scrim="false"
  >
    <VCard>
      <VCardTitle class="d-flex align-center justify-space-between">
        <span>{{ title }}</span>
        <VBtn
          icon
          variant="text"
          aria-label="Close dialog"
          @click="isOpen = false"
        >
          <VIcon icon="tabler-x" />
        </VBtn>
      </VCardTitle>

      <VCardText class="pt-0">
        <VTextField
          v-if="props.mode === 'group'"
          v-model="groupTitle"
          label="Group name (optional)"
          placeholder="Company Name - Group 1"
          density="comfortable"
          class="mb-3"
          hint="Leave blank to use a company name like “Chaitanya - Group 1”."
          persistent-hint
        />

        <VTextField
          v-model="search"
          label="Search users"
          prepend-inner-icon="tabler-search"
          density="comfortable"
          clearable
          class="mb-3"
        />

        <VSelect
          v-if="props.mode === 'participants'"
          v-model="role"
          label="Role"
          :items="[
            { title: 'Member', value: 'member' },
            { title: 'Admin', value: 'admin' },
            { title: 'Moderator', value: 'moderator' },
          ]"
          density="comfortable"
          class="mb-3"
        />

        <div
          v-if="props.loading"
          class="d-flex justify-center py-6"
        >
          <VProgressCircular
            indeterminate
            color="primary"
          />
        </div>

        <VList
          v-else
          lines="two"
          density="comfortable"
          class="messenger-user-picker-list"
        >
          <VListItem
            v-for="user in props.users"
            :key="user.id"
            @click="toggleUser(user.id)"
          >
            <template #prepend>
              <VCheckboxBtn
                :model-value="selectedUserIds.includes(String(user.id))"
                @click.stop="toggleUser(user.id)"
              />
            </template>

            <VListItemTitle>{{ user.name || user.full_name || user.email || `User ${user.id}` }}</VListItemTitle>
            <VListItemSubtitle>{{ user.email || user.role || '' }}</VListItemSubtitle>
          </VListItem>

          <div
            v-if="!props.users.length"
            class="text-center text-medium-emphasis py-6"
          >
            No users found
          </div>
        </VList>
      </VCardText>

      <VCardActions class="justify-end">
        <VBtn
          variant="text"
          @click="isOpen = false"
        >
          Cancel
        </VBtn>
        <VBtn
          color="primary"
          :disabled="!canSubmit"
          @click="submit"
        >
          {{ props.mode === 'dm' ? 'Start chat' : 'Continue' }}
        </VBtn>
      </VCardActions>
    </VCard>
  </VDialog>
</template>

<style scoped>
.messenger-user-picker-list {
  max-block-size: 360px;
  overflow-y: auto;
}
</style>
