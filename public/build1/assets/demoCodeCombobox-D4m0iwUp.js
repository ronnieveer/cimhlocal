import{_ as C,V as b}from"./AppCombobox-BPv1deLl.js";import{r as d,o as u,g as c,b2 as n,l as i,w as x,f as a,b as o,s as g,e as v,t as y,b8 as I}from"./main-B_pb99zg.js";import{a as _,b as P}from"./VList-BRRKvBgJ.js";import{a as r,V as h}from"./VRow-DOOIph9Z.js";import{V as A}from"./VChip-BNr6isKR.js";import{V as D}from"./VAvatar-BLpEUe8w.js";const N={__name:"DemoComboboxClearable",setup(V){const e=d(["Vuetify","Programming"]),m=["Programming","Design","Vue","Vuetify"];return(p,t)=>{const l=C;return u(),c(l,{modelValue:i(e),"onUpdate:modelValue":t[0]||(t[0]=s=>n(e)?e.value=s:null),items:m,label:"Combobox",multiple:"",placeholder:"deployment",clearable:""},null,8,["modelValue"])}}},S={__name:"DemoComboboxNoDataWithChips",setup(V){const e=["Gaming","Programming","Vue","Vuetify"],m=d(["Vuetify"]),p=d(null);return x(m,t=>{t.length>5&&I(()=>m.value.pop())}),(t,l)=>{const s=C;return u(),c(s,{modelValue:i(m),"onUpdate:modelValue":l[0]||(l[0]=f=>n(m)?m.value=f:null),"search-input":i(p),"onUpdate:searchInput":l[1]||(l[1]=f=>n(p)?p.value=f:null),items:e,"hide-selected":"","hide-no-data":!1,placeholder:"deployment",hint:"Maximum of 5 tags",label:"Add some tags",multiple:"","persistent-hint":""},{"no-data":a(()=>[o(_,null,{default:a(()=>[o(P,null,{default:a(()=>[l[2]||(l[2]=g(' No results matching "',-1)),v("strong",null,y(i(p)),1),l[3]||(l[3]=g('". Press ',-1)),l[4]||(l[4]=v("kbd",null,"enter",-1)),l[5]||(l[5]=g(" to create a new one ",-1))]),_:1})]),_:1})]),_:1},8,["modelValue","search-input"])}}},j={__name:"DemoComboboxMultiple",setup(V){const e=d(["Vuetify","Programming"]),m=["Programming","Design","Vue","Vuetify"];return(p,t)=>{const l=C;return u(),c(h,null,{default:a(()=>[o(r,{cols:"12"},{default:a(()=>[o(l,{modelValue:i(e),"onUpdate:modelValue":t[0]||(t[0]=s=>n(e)?e.value=s:null),items:m,placeholder:"deployment",label:"Select a favorite activity or create a new one",multiple:""},null,8,["modelValue"])]),_:1}),o(r,{cols:"12"},{default:a(()=>[o(l,{modelValue:i(e),"onUpdate:modelValue":t[1]||(t[1]=s=>n(e)?e.value=s:null),items:m,placeholder:"deployment",label:"I use chips",multiple:"",chips:""},null,8,["modelValue"])]),_:1}),o(r,{cols:"12"},{default:a(()=>[o(l,{modelValue:i(e),"onUpdate:modelValue":t[2]||(t[2]=s=>n(e)?e.value=s:null),placeholder:"deployment",label:"I'm readonly",chips:"",multiple:"",readonly:""},null,8,["modelValue"])]),_:1}),o(r,{cols:"12"},{default:a(()=>[o(l,{modelValue:i(e),"onUpdate:modelValue":t[3]||(t[3]=s=>n(e)?e.value=s:null),items:m,placeholder:"deployment",label:"I use selection slot",multiple:""},{selection:a(({item:s})=>[o(A,{size:"small"},{prepend:a(()=>[o(D,{start:"",color:"primary",size:"16"},{default:a(()=>[g(y(String(s.title).charAt(0).toUpperCase()),1)]),_:2},1024)]),default:a(()=>[g(" "+y(s.title),1)]),_:2},1024)]),_:1},8,["modelValue"])]),_:1})]),_:1})}}},z={__name:"DemoComboboxVariant",setup(V){const e=d(["Programming"]),m=["Programming","Design","Vue","Vuetify"];return(p,t)=>(u(),c(h,null,{default:a(()=>[o(r,{cols:"12"},{default:a(()=>[o(b,{modelValue:i(e),"onUpdate:modelValue":t[0]||(t[0]=l=>n(e)?e.value=l:null),items:m,multiple:"",placeholder:"deployment",variant:"solo",label:"solo"},null,8,["modelValue"])]),_:1}),o(r,{cols:"12"},{default:a(()=>[o(b,{modelValue:i(e),"onUpdate:modelValue":t[1]||(t[1]=l=>n(e)?e.value=l:null),multiple:"",items:m,placeholder:"deployment",variant:"outlined",label:"Outlined"},null,8,["modelValue"])]),_:1}),o(r,{cols:"12"},{default:a(()=>[o(b,{modelValue:i(e),"onUpdate:modelValue":t[2]||(t[2]=l=>n(e)?e.value=l:null),multiple:"",items:m,placeholder:"deployment",variant:"underlined",label:"Underlined"},null,8,["modelValue"])]),_:1}),o(r,{cols:"12"},{default:a(()=>[o(b,{modelValue:i(e),"onUpdate:modelValue":t[3]||(t[3]=l=>n(e)?e.value=l:null),multiple:"",items:m,placeholder:"deployment",variant:"filled",label:"Filled"},null,8,["modelValue"])]),_:1}),o(r,{cols:"12"},{default:a(()=>[o(b,{modelValue:i(e),"onUpdate:modelValue":t[4]||(t[4]=l=>n(e)?e.value=l:null),multiple:"",items:m,variant:"plain",placeholder:"deployment",label:"Plain"},null,8,["modelValue"])]),_:1})]),_:1}))}},$={__name:"DemoComboboxDensity",setup(V){const e=d(["Vuetify","Programming"]),m=["Programming","Design","Vue","Vuetify"];return(p,t)=>{const l=C;return u(),c(l,{modelValue:i(e),"onUpdate:modelValue":t[0]||(t[0]=s=>n(e)?e.value=s:null),items:m,label:"Combobox",density:"compact",placeholder:"deployment",multiple:""},null,8,["modelValue"])}}},B={__name:"DemoComboboxBasic",setup(V){const e=d("Programming"),m=["Programming","Design","Vue","Vuetify"];return(p,t)=>{const l=C;return u(),c(l,{modelValue:i(e),"onUpdate:modelValue":t[0]||(t[0]=s=>n(e)?e.value=s:null),items:m,placeholder:"deployment"},null,8,["modelValue"])}}},M={ts:`<script lang="ts" setup>
const selectedItem = ref('Programming')
const items = ['Programming', 'Design', 'Vue', 'Vuetify']
<\/script>

<template>
  <AppCombobox
    v-model="selectedItem"
    :items="items"
    placeholder="deployment"
  />
</template>
`,js:`<script setup>
const selectedItem = ref('Programming')

const items = [
  'Programming',
  'Design',
  'Vue',
  'Vuetify',
]
<\/script>

<template>
  <AppCombobox
    v-model="selectedItem"
    :items="items"
    placeholder="deployment"
  />
</template>
`},F={ts:`<script lang="ts" setup>
const select = ref(['Vuetify', 'Programming'])
const items = ['Programming', 'Design', 'Vue', 'Vuetify']
<\/script>

<template>
  <AppCombobox
    v-model="select"
    :items="items"
    label="Combobox"
    multiple
    placeholder="deployment"
    clearable
  />
</template>
`,js:`<script setup>
const select = ref([
  'Vuetify',
  'Programming',
])

const items = [
  'Programming',
  'Design',
  'Vue',
  'Vuetify',
]
<\/script>

<template>
  <AppCombobox
    v-model="select"
    :items="items"
    label="Combobox"
    multiple
    placeholder="deployment"
    clearable
  />
</template>
`},G={ts:`<script lang="ts" setup>
const select = ref(['Vuetify', 'Programming'])
const items = ['Programming', 'Design', 'Vue', 'Vuetify']
<\/script>

<template>
  <AppCombobox
    v-model="select"
    :items="items"
    label="Combobox"
    density="compact"
    placeholder="deployment"
    multiple
  />
</template>
`,js:`<script setup>
const select = ref([
  'Vuetify',
  'Programming',
])

const items = [
  'Programming',
  'Design',
  'Vue',
  'Vuetify',
]
<\/script>

<template>
  <AppCombobox
    v-model="select"
    :items="items"
    label="Combobox"
    density="compact"
    placeholder="deployment"
    multiple
  />
</template>
`},O={ts:`<script lang="ts" setup>
const selectedItem = ref(['Vuetify', 'Programming'])
const items = ['Programming', 'Design', 'Vue', 'Vuetify']
<\/script>

<template>
  <VRow>
    <VCol cols="12">
      <AppCombobox
        v-model="selectedItem"
        :items="items"
        placeholder="deployment"
        label="Select a favorite activity or create a new one"
        multiple
      />
    </VCol>

    <VCol cols="12">
      <AppCombobox
        v-model="selectedItem"
        :items="items"
        placeholder="deployment"
        label="I use chips"
        multiple
        chips
      />
    </VCol>

    <VCol cols="12">
      <AppCombobox
        v-model="selectedItem"
        placeholder="deployment"
        label="I'm readonly"
        chips
        multiple
        readonly
      />
    </VCol>

    <VCol cols="12">
      <AppCombobox
        v-model="selectedItem"
        :items="items"
        placeholder="deployment"
        label="I use selection slot"
        multiple
      >
        <template #selection="{ item }">
          <VChip size="small">
            <template #prepend>
              <VAvatar
                start
                color="primary"
                size="16"
              >
                {{ String(item.title).charAt(0).toUpperCase() }}
              </VAvatar>
            </template>

            {{ item.title }}
          </VChip>
        </template>
      </AppCombobox>
    </VCol>
  </VRow>
</template>
`,js:`<script setup>
const selectedItem = ref([
  'Vuetify',
  'Programming',
])

const items = [
  'Programming',
  'Design',
  'Vue',
  'Vuetify',
]
<\/script>

<template>
  <VRow>
    <VCol cols="12">
      <AppCombobox
        v-model="selectedItem"
        :items="items"
        placeholder="deployment"
        label="Select a favorite activity or create a new one"
        multiple
      />
    </VCol>

    <VCol cols="12">
      <AppCombobox
        v-model="selectedItem"
        :items="items"
        placeholder="deployment"
        label="I use chips"
        multiple
        chips
      />
    </VCol>

    <VCol cols="12">
      <AppCombobox
        v-model="selectedItem"
        placeholder="deployment"
        label="I'm readonly"
        chips
        multiple
        readonly
      />
    </VCol>

    <VCol cols="12">
      <AppCombobox
        v-model="selectedItem"
        :items="items"
        placeholder="deployment"
        label="I use selection slot"
        multiple
      >
        <template #selection="{ item }">
          <VChip size="small">
            <template #prepend>
              <VAvatar
                start
                color="primary"
                size="16"
              >
                {{ String(item.title).charAt(0).toUpperCase() }}
              </VAvatar>
            </template>

            {{ item.title }}
          </VChip>
        </template>
      </AppCombobox>
    </VCol>
  </VRow>
</template>
`},W={ts:`<script lang="ts" setup>
const items = ['Gaming', 'Programming', 'Vue', 'Vuetify']
const selectedList = ref(['Vuetify'])
const search = ref(null)

watch(selectedList, value => {
  if (value.length > 5)
    nextTick(() => selectedList.value.pop())
})
<\/script>

<template>
  <AppCombobox
    v-model="selectedList"
    v-model:search-input="search"
    :items="items"
    hide-selected
    :hide-no-data="false"
    placeholder="deployment"
    hint="Maximum of 5 tags"
    label="Add some tags"
    multiple
    persistent-hint
  >
    <template #no-data>
      <VListItem>
        <VListItemTitle>
          No results matching "<strong>{{ search }}</strong>". Press <kbd>enter</kbd> to create a new one
        </VListItemTitle>
      </VListItem>
    </template>
  </AppCombobox>
</template>
`,js:`<script setup>
const items = [
  'Gaming',
  'Programming',
  'Vue',
  'Vuetify',
]

const selectedList = ref(['Vuetify'])
const search = ref(null)

watch(selectedList, value => {
  if (value.length > 5)
    nextTick(() => selectedList.value.pop())
})
<\/script>

<template>
  <AppCombobox
    v-model="selectedList"
    v-model:search-input="search"
    :items="items"
    hide-selected
    :hide-no-data="false"
    placeholder="deployment"
    hint="Maximum of 5 tags"
    label="Add some tags"
    multiple
    persistent-hint
  >
    <template #no-data>
      <VListItem>
        <VListItemTitle>
          No results matching "<strong>{{ search }}</strong>". Press <kbd>enter</kbd> to create a new one
        </VListItemTitle>
      </VListItem>
    </template>
  </AppCombobox>
</template>
`},q={ts:`<script lang="ts" setup>
const selectedItem = ref(['Programming'])
const items = ['Programming', 'Design', 'Vue', 'Vuetify']
<\/script>

<template>
  <VRow>
    <VCol cols="12">
      <VCombobox
        v-model="selectedItem"
        :items="items"
        multiple
        placeholder="deployment"
        variant="solo"
        label="solo"
      />
    </VCol>
    <VCol cols="12">
      <VCombobox
        v-model="selectedItem"
        multiple
        :items="items"
        placeholder="deployment"
        variant="outlined"
        label="Outlined"
      />
    </VCol>
    <VCol cols="12">
      <VCombobox
        v-model="selectedItem"
        multiple
        :items="items"
        placeholder="deployment"
        variant="underlined"
        label="Underlined"
      />
    </VCol>
    <VCol cols="12">
      <VCombobox
        v-model="selectedItem"
        multiple
        :items="items"
        placeholder="deployment"
        variant="filled"
        label="Filled"
      />
    </VCol>
    <VCol cols="12">
      <VCombobox
        v-model="selectedItem"
        multiple
        :items="items"
        variant="plain"
        placeholder="deployment"
        label="Plain"
      />
    </VCol>
  </VRow>
</template>
`,js:`<script setup>
const selectedItem = ref(['Programming'])

const items = [
  'Programming',
  'Design',
  'Vue',
  'Vuetify',
]
<\/script>

<template>
  <VRow>
    <VCol cols="12">
      <VCombobox
        v-model="selectedItem"
        :items="items"
        multiple
        placeholder="deployment"
        variant="solo"
        label="solo"
      />
    </VCol>
    <VCol cols="12">
      <VCombobox
        v-model="selectedItem"
        multiple
        :items="items"
        placeholder="deployment"
        variant="outlined"
        label="Outlined"
      />
    </VCol>
    <VCol cols="12">
      <VCombobox
        v-model="selectedItem"
        multiple
        :items="items"
        placeholder="deployment"
        variant="underlined"
        label="Underlined"
      />
    </VCol>
    <VCol cols="12">
      <VCombobox
        v-model="selectedItem"
        multiple
        :items="items"
        placeholder="deployment"
        variant="filled"
        label="Filled"
      />
    </VCol>
    <VCol cols="12">
      <VCombobox
        v-model="selectedItem"
        multiple
        :items="items"
        variant="plain"
        placeholder="deployment"
        label="Plain"
      />
    </VCol>
  </VRow>
</template>
`};export{B as _,$ as a,M as b,z as c,G as d,j as e,S as f,F as g,N as h,O as m,W as n,q as v};
