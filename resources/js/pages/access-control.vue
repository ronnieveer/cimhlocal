<script setup>
definePage({
  meta: {
    action: 'read',
    subject: 'access-control',
  },
})
</script>

<template>
  <VRow>
    <VCol
      cols="12"
      md="6"
    >
      <VCard title="Common">
        <VCardText>No ability is required to view this card</VCardText>
        <VCardText>
          This card is visible to both 'Admin' and 'Doctor'
        </VCardText>
      </VCard>
    </VCol>
    <VCol
      v-if="$can('read', 'access-control')"
      cols="12"
      md="6"
    >
      <VCard title="Gated (read)">
        <VCardText>
          Visible only when the logged-in role holds a 'read' grant for the
          <code>access-control</code> form.
        </VCardText>
      </VCard>
    </VCol>

    <!-- 👉 Button-level permission demo (mirrors chaitanya's form buttons) -->
    <VCol cols="12">
      <VCard title="Button permissions">
        <VCardText>
          Each button below is rendered by its CASL rule, driven by the
          backend form button allocations (List=read, Add=create, View=read,
          Edit=update, Delete=delete).
        </VCardText>
        <VCardText class="d-flex flex-wrap gap-2">
          <VBtn
            v-if="$can('read', 'access-control')"
            color="primary"
            prepend-icon="tabler-list"
          >
            List
          </VBtn>
          <VBtn
            v-if="$can('create', 'access-control')"
            color="success"
            prepend-icon="tabler-plus"
          >
            Add
          </VBtn>
          <VBtn
            v-if="$can('read', 'access-control')"
            color="info"
            prepend-icon="tabler-eye"
          >
            View
          </VBtn>
          <VBtn
            v-if="$can('update', 'access-control')"
            color="warning"
            prepend-icon="tabler-pencil"
          >
            Edit
          </VBtn>
          <VBtn
            v-if="$can('delete', 'access-control')"
            color="error"
            prepend-icon="tabler-trash"
          >
            Delete
          </VBtn>
        </VCardText>
      </VCard>
    </VCol>
  </VRow>
</template>