<script setup>
const props = defineProps({
  // Sort items alphabetically by their title/text/label. Disable for lists
  // that rely on a meaningful (non-alphabetical) order (e.g. days, priorities).
  sort: { type: Boolean, default: true },
})

defineOptions({
  name: 'AppSelect',
  inheritAttrs: false,
})

const attrs = useAttrs()

const elementId = computed(() => {
  const _elementIdToken = attrs.id
  const _id = useId()

  return _elementIdToken ? `app-select-${_elementIdToken}` : _id
})

const label = computed(() => attrs.label)

const sortedItems = computed(() => {
  const items = attrs.items
  const arr = Array.isArray(items) ? items : (items && items.value !== undefined ? items.value : [])

  if (!props.sort || !Array.isArray(arr) || arr.length < 2)
    return items

  return [...arr].sort((a, b) => {
    const ta = (a?.title ?? a?.text ?? a?.label ?? String(a?.value ?? a ?? '')).toString().toLowerCase()
    const tb = (b?.title ?? b?.text ?? b?.label ?? String(b?.value ?? b ?? '')).toString().toLowerCase()

    return ta.localeCompare(tb)
  })
})
</script>

<template>
  <div
    class="app-select flex-grow-1"
    :class="$attrs.class"
  >
    <VLabel
      v-if="label"
      :for="elementId"
      class="mb-1 text-body-2"
      style="line-height: 15px;"
      :text="label"
    />
    <VSelect
      v-bind="{
        ...$attrs,
        items: sortedItems,
        class: null,
        label: undefined,
        variant: 'outlined',
        id: elementId,
        menuProps: { contentClass: ['app-inner-list', 'app-select__content', 'v-select__content', $attrs.multiple !== undefined ? 'v-list-select-multiple' : ''] },
      }"
    >
      <template
        v-for="(_, name) in $slots"
        #[name]="slotProps"
      >
        <slot
          :name="name"
          v-bind="slotProps || {}"
        />
      </template>
    </VSelect>
  </div>
</template>