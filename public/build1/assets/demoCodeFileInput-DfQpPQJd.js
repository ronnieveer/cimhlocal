import{V as l}from"./VFileInput-B-edaIT5.js";import{r as _,w as V,o as t,g as a,l as d,b2 as f,f as o,c as F,F as b,i as g,s as h,t as v,b as i}from"./main-B_pb99zg.js";import{V as I}from"./VChip-BNr6isKR.js";import{_ as s}from"./_plugin-vue_export-helper-DlAUqK2U.js";import{a as r,V as C}from"./VRow-DOOIph9Z.js";const J={__name:"DemoFileInputLoading",setup(n){const e=_(),p=_(!0);return V(e,()=>{p.value=!e.value[0]}),(u,c)=>(t(),a(l,{modelValue:d(e),"onUpdate:modelValue":c[0]||(c[0]=m=>f(e)?e.value=m:null),loading:d(p),color:"primary",label:"File input",variant:"outlined"},null,8,["modelValue","loading"]))}},K={__name:"DemoFileInputSelectionSlot",setup(n){const e=_([]);return(p,u)=>(t(),a(l,{modelValue:d(e),"onUpdate:modelValue":u[0]||(u[0]=c=>f(e)?e.value=c:null),multiple:"",placeholder:"Upload your documents",label:"File input","prepend-icon":"tabler-paperclip"},{selection:o(({fileNames:c})=>[(t(!0),F(b,null,g(c,m=>(t(),a(I,{key:m,label:"",size:"small",color:"primary",class:"me-2"},{default:o(()=>[h(v(m),1)]),_:2},1024))),128))]),_:1},8,["modelValue"]))}},Q={__name:"DemoFileInputValidation",setup(n){const e=[p=>!p||!p.length||p[0].size<1e6||"Avatar size should be less than 1 MB!"];return(p,u)=>(t(),a(l,{rules:e,label:"Avatar",accept:"image/png, image/jpeg, image/bmp",placeholder:"Pick an avatar","prepend-icon":"tabler-camera"}))}},w={};function y(n,e){return t(),a(l,{"show-size":"",label:"File input"})}const W=s(w,[["render",y]]),$={};function j(n,e){return t(),a(l,{label:"File input","prepend-icon":"tabler-camera"})}const X=s($,[["render",j]]),x={};function z(n,e){return t(),a(l,{multiple:"",label:"File input"})}const Y=s(x,[["render",z]]),N={};function k(n,e){return t(),a(l,{"show-size":"",counter:"",multiple:"",label:"File input"})}const Z=s(N,[["render",k]]),L={};function S(n,e){return t(),a(l,{chips:"",label:"File input w/ chips"})}const ee=s(L,[["render",S]]),U={};function A(n,e){return t(),a(l,{accept:"image/*",label:"File input"})}const le=s(U,[["render",A]]),B={};function P(n,e){return t(),a(C,null,{default:o(()=>[i(r,{cols:"12",sm:"6"},{default:o(()=>[i(l,{label:"Outlined"})]),_:1}),i(r,{cols:"12",sm:"6"},{default:o(()=>[i(l,{label:"Filled",variant:"filled"})]),_:1}),i(r,{cols:"12",sm:"6"},{default:o(()=>[i(l,{label:"Solo",variant:"solo"})]),_:1}),i(r,{cols:"12",sm:"6"},{default:o(()=>[i(l,{label:"Plain",variant:"plain"})]),_:1}),i(r,{cols:"12",sm:"6"},{default:o(()=>[i(l,{label:"Underlined",variant:"underlined",density:"default"})]),_:1})]),_:1})}const te=s(B,[["render",P]]),R={};function D(n,e){return t(),a(l,{label:"File input",density:"compact"})}const ae=s(R,[["render",D]]),M={};function O(n,e){return t(),a(l,{label:"File input"})}const ne=s(M,[["render",O]]),ie={ts:`<template>
  <VFileInput
    accept="image/*"
    label="File input"
  />
</template>
`,js:`<template>
  <VFileInput
    accept="image/*"
    label="File input"
  />
</template>
`},se={ts:`<template>
  <VFileInput label="File input" />
</template>
`,js:`<template>
  <VFileInput label="File input" />
</template>
`},pe={ts:`<template>
  <VFileInput
    chips
    label="File input w/ chips"
  />
</template>
`,js:`<template>
  <VFileInput
    chips
    label="File input w/ chips"
  />
</template>
`},oe={ts:`<template>
  <VFileInput
    show-size
    counter
    multiple
    label="File input"
  />
</template>
`,js:`<template>
  <VFileInput
    show-size
    counter
    multiple
    label="File input"
  />
</template>
`},ce={ts:`<template>
  <VFileInput
    label="File input"
    density="compact"
  />
</template>
`,js:`<template>
  <VFileInput
    label="File input"
    density="compact"
  />
</template>
`},re={ts:`<script setup lang="ts">
const file = ref()
const loading = ref(true)

watch(file, () => {
  loading.value = !file.value[0]
})
<\/script>

<template>
  <VFileInput
    v-model="file"
    :loading="loading"
    color="primary"
    label="File input"
    variant="outlined"
  />
</template>
`,js:`<script setup>
const file = ref()
const loading = ref(true)

watch(file, () => {
  loading.value = !file.value[0]
})
<\/script>

<template>
  <VFileInput
    v-model="file"
    :loading="loading"
    color="primary"
    label="File input"
    variant="outlined"
  />
</template>
`},ue={ts:`<template>
  <VFileInput
    multiple
    label="File input"
  />
</template>
`,js:`<template>
  <VFileInput
    multiple
    label="File input"
  />
</template>
`},me={ts:`<template>
  <VFileInput
    label="File input"
    prepend-icon="tabler-camera"
  />
</template>
`,js:`<template>
  <VFileInput
    label="File input"
    prepend-icon="tabler-camera"
  />
</template>
`},_e={ts:`<script lang="ts" setup>
const files = ref<File[]>([])
<\/script>

<template>
  <VFileInput
    v-model="files"
    multiple
    placeholder="Upload your documents"
    label="File input"
    prepend-icon="tabler-paperclip"
  >
    <template #selection="{ fileNames }">
      <template
        v-for="fileName in fileNames"
        :key="fileName"
      >
        <VChip
          label
          size="small"
          color="primary"
          class="me-2"
        >
          {{ fileName }}
        </VChip>
      </template>
    </template>
  </VFileInput>
</template>
`,js:`<script setup>
const files = ref([])
<\/script>

<template>
  <VFileInput
    v-model="files"
    multiple
    placeholder="Upload your documents"
    label="File input"
    prepend-icon="tabler-paperclip"
  >
    <template #selection="{ fileNames }">
      <template
        v-for="fileName in fileNames"
        :key="fileName"
      >
        <VChip
          label
          size="small"
          color="primary"
          class="me-2"
        >
          {{ fileName }}
        </VChip>
      </template>
    </template>
  </VFileInput>
</template>
`},de={ts:`<template>
  <VFileInput
    show-size
    label="File input"
  />
</template>
`,js:`<template>
  <VFileInput
    show-size
    label="File input"
  />
</template>
`},fe={ts:`<script lang="ts" setup>
const rules = [
  (fileList: FileList) => !fileList || !fileList.length || fileList[0].size < 1000000 || 'Avatar size should be less than 1 MB!',
]
<\/script>

<template>
  <VFileInput
    :rules="rules"
    label="Avatar"
    accept="image/png, image/jpeg, image/bmp"
    placeholder="Pick an avatar"
    prepend-icon="tabler-camera"
  />
</template>
`,js:`<script setup>
const rules = [fileList => !fileList || !fileList.length || fileList[0].size < 1000000 || 'Avatar size should be less than 1 MB!']
<\/script>

<template>
  <VFileInput
    :rules="rules"
    label="Avatar"
    accept="image/png, image/jpeg, image/bmp"
    placeholder="Pick an avatar"
    prepend-icon="tabler-camera"
  />
</template>
`},Ve={ts:`<template>
  <VRow>
    <VCol
      cols="12"
      sm="6"
    >
      <VFileInput label="Outlined" />
    </VCol>

    <VCol
      cols="12"
      sm="6"
    >
      <VFileInput
        label="Filled"
        variant="filled"
      />
    </VCol>

    <VCol
      cols="12"
      sm="6"
    >
      <VFileInput
        label="Solo"
        variant="solo"
      />
    </VCol>

    <VCol
      cols="12"
      sm="6"
    >
      <VFileInput
        label="Plain"
        variant="plain"
      />
    </VCol>
    <VCol
      cols="12"
      sm="6"
    >
      <VFileInput
        label="Underlined"
        variant="underlined"
        density="default"
      />
    </VCol>
  </VRow>
</template>
`,js:`<template>
  <VRow>
    <VCol
      cols="12"
      sm="6"
    >
      <VFileInput label="Outlined" />
    </VCol>

    <VCol
      cols="12"
      sm="6"
    >
      <VFileInput
        label="Filled"
        variant="filled"
      />
    </VCol>

    <VCol
      cols="12"
      sm="6"
    >
      <VFileInput
        label="Solo"
        variant="solo"
      />
    </VCol>

    <VCol
      cols="12"
      sm="6"
    >
      <VFileInput
        label="Plain"
        variant="plain"
      />
    </VCol>
    <VCol
      cols="12"
      sm="6"
    >
      <VFileInput
        label="Underlined"
        variant="underlined"
        density="default"
      />
    </VCol>
  </VRow>
</template>
`};export{ne as _,ae as a,se as b,te as c,ce as d,ie as e,le as f,pe as g,ee as h,oe as i,Z as j,Y as k,X as l,ue as m,W as n,fe as o,me as p,Q as q,_e as r,de as s,K as t,re as u,Ve as v,J as w};
