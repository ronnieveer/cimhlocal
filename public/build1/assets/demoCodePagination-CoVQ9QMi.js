import{V as a}from"./VPagination-B60T-w2o.js";import{r as s,o as u,c as d,b as m,b2 as r,l as i,g}from"./main-B_pb99zg.js";import{_ as P}from"./_plugin-vue_export-helper-DlAUqK2U.js";const v={class:"d-flex flex-column gap-6 px-4"},U={__name:"DemoPaginationSize",setup(p){const e=s(1),n=s(2),t=s(3);return(l,o)=>(u(),d("div",v,[m(a,{modelValue:i(e),"onUpdate:modelValue":o[0]||(o[0]=c=>r(e)?e.value=c:null),length:7,size:"small"},null,8,["modelValue"]),m(a,{modelValue:i(n),"onUpdate:modelValue":o[1]||(o[1]=c=>r(n)?n.value=c:null),length:7},null,8,["modelValue"]),m(a,{modelValue:i(t),"onUpdate:modelValue":o[2]||(o[2]=c=>r(t)?t.value=c:null),length:7,"total-visible":l.$vuetify.display.xs?1:7,size:"large"},null,8,["modelValue","total-visible"])]))}},f={class:"d-flex flex-column gap-6"},$={__name:"DemoPaginationColor",setup(p){const e=s(1),n=s(2),t=s(3);return(l,o)=>(u(),d("div",f,[m(a,{modelValue:i(e),"onUpdate:modelValue":o[0]||(o[0]=c=>r(e)?e.value=c:null),length:7,"active-color":"success"},null,8,["modelValue"]),m(a,{modelValue:i(n),"onUpdate:modelValue":o[1]||(o[1]=c=>r(n)?n.value=c:null),length:7,"active-color":"error"},null,8,["modelValue"]),m(a,{modelValue:i(t),"onUpdate:modelValue":o[2]||(o[2]=c=>r(t)?t.value=c:null),length:7,"active-color":"info"},null,8,["modelValue"])]))}},y={__name:"DemoPaginationTotalVisible",setup(p){const e=s(1);return(n,t)=>(u(),g(a,{modelValue:i(e),"onUpdate:modelValue":t[0]||(t[0]=l=>r(e)?e.value=l:null),length:15,"total-visible":n.$vuetify.display.mdAndUp?7:3},null,8,["modelValue","total-visible"]))}},j={__name:"DemoPaginationLength",setup(p){const e=s(1);return(n,t)=>(u(),g(a,{modelValue:i(e),"onUpdate:modelValue":t[0]||(t[0]=l=>r(e)?e.value=l:null),length:15},null,8,["modelValue"]))}},S={__name:"DemoPaginationIcons",setup(p){const e=s(1);return(n,t)=>(u(),g(a,{modelValue:i(e),"onUpdate:modelValue":t[0]||(t[0]=l=>r(e)?e.value=l:null),length:5,"prev-icon":"tabler-caret-left","next-icon":"tabler-caret-right"},null,8,["modelValue"]))}},V={};function _(p,e){return u(),g(a,{length:5,disabled:""})}const D=P(V,[["render",_]]),z={__name:"DemoPaginationOutlineCircle",setup(p){const e=s(1);return(n,t)=>(u(),g(a,{modelValue:i(e),"onUpdate:modelValue":t[0]||(t[0]=l=>r(e)?e.value=l:null),variant:"outlined",length:5,rounded:"circle"},null,8,["modelValue"]))}},E={__name:"DemoPaginationCircle",setup(p){const e=s(1);return(n,t)=>(u(),g(a,{modelValue:i(e),"onUpdate:modelValue":t[0]||(t[0]=l=>r(e)?e.value=l:null),length:5,rounded:"circle"},null,8,["modelValue"]))}},I={__name:"DemoPaginationOutline",setup(p){const e=s(1);return(n,t)=>(u(),g(a,{modelValue:i(e),"onUpdate:modelValue":t[0]||(t[0]=l=>r(e)?e.value=l:null),variant:"outlined",length:5},null,8,["modelValue"]))}},k={__name:"DemoPaginationBasic",setup(p){const e=s(1);return(n,t)=>(u(),g(a,{modelValue:i(e),"onUpdate:modelValue":t[0]||(t[0]=l=>r(e)?e.value=l:null),length:5},null,8,["modelValue"]))}},B={ts:`<script lang="ts" setup>
const currentPage = ref(1)
<\/script>

<template>
  <VPagination
    v-model="currentPage"
    :length="5"
  />
</template>
`,js:`<script setup>
const currentPage = ref(1)
<\/script>

<template>
  <VPagination
    v-model="currentPage"
    :length="5"
  />
</template>
`},C={ts:`<script lang="ts" setup>
const currentPage = ref(1)
<\/script>

<template>
  <VPagination
    v-model="currentPage"
    :length="5"
    rounded="circle"
  />
</template>
`,js:`<script setup>
const currentPage = ref(1)
<\/script>

<template>
  <VPagination
    v-model="currentPage"
    :length="5"
    rounded="circle"
  />
</template>
`},A={ts:`<script setup lang="ts">
const pageSuccess = ref(1)
const pageError = ref(2)
const pageInfo = ref(3)
<\/script>

<template>
  <div class="d-flex flex-column gap-6">
    <VPagination
      v-model="pageSuccess"
      :length="7"
      active-color="success"
    />
    <VPagination
      v-model="pageError"
      :length="7"
      active-color="error"
    />
    <VPagination
      v-model="pageInfo"
      :length="7"
      active-color="info"
    />
  </div>
</template>
`,js:`<script setup>
const pageSuccess = ref(1)
const pageError = ref(2)
const pageInfo = ref(3)
<\/script>

<template>
  <div class="d-flex flex-column gap-6">
    <VPagination
      v-model="pageSuccess"
      :length="7"
      active-color="success"
    />
    <VPagination
      v-model="pageError"
      :length="7"
      active-color="error"
    />
    <VPagination
      v-model="pageInfo"
      :length="7"
      active-color="info"
    />
  </div>
</template>
`},O={ts:`<template>
  <VPagination
    :length="5"
    disabled
  />
</template>
`,js:`<template>
  <VPagination
    :length="5"
    disabled
  />
</template>
`},q={ts:`<script lang="ts" setup>
const currentPage = ref(1)
<\/script>

<template>
  <VPagination
    v-model="currentPage"
    :length="5"
    prev-icon="tabler-caret-left"
    next-icon="tabler-caret-right"
  />
</template>
`,js:`<script setup>
const currentPage = ref(1)
<\/script>

<template>
  <VPagination
    v-model="currentPage"
    :length="5"
    prev-icon="tabler-caret-left"
    next-icon="tabler-caret-right"
  />
</template>
`},L={ts:`<script lang="ts" setup>
const currentPage = ref(1)
<\/script>

<template>
  <VPagination
    v-model="currentPage"
    :length="15"
  />
</template>
`,js:`<script setup>
const currentPage = ref(1)
<\/script>

<template>
  <VPagination
    v-model="currentPage"
    :length="15"
  />
</template>
`},N={ts:`<script setup lang="ts">
const currentPage = ref(1)
<\/script>

<template>
  <VPagination
    v-model="currentPage"
    variant="outlined"
    :length="5"
  />
</template>
`,js:`<script setup>
const currentPage = ref(1)
<\/script>

<template>
  <VPagination
    v-model="currentPage"
    variant="outlined"
    :length="5"
  />
</template>
`},R={ts:`<script setup lang="ts">
const currentPage = ref(1)
<\/script>

<template>
  <VPagination
    v-model="currentPage"
    variant="outlined"
    :length="5"
    rounded="circle"
  />
</template>
`,js:`<script setup>
const currentPage = ref(1)
<\/script>

<template>
  <VPagination
    v-model="currentPage"
    variant="outlined"
    :length="5"
    rounded="circle"
  />
</template>
`},T={ts:`<script setup lang="ts">
const xSmallPagination = ref(1)
const smallPagination = ref(2)
const largePagination = ref(3)
<\/script>

<template>
  <div class="d-flex flex-column gap-6 px-4">
    <VPagination
      v-model="xSmallPagination"
      :length="7"
      size="small"
    />
    <VPagination
      v-model="smallPagination"
      :length="7"
    />
    <VPagination
      v-model="largePagination"
      :length="7"
      :total-visible="$vuetify.display.xs ? 1 : 7"
      size="large"
    />
  </div>
</template>
`,js:`<script setup>
const xSmallPagination = ref(1)
const smallPagination = ref(2)
const largePagination = ref(3)
<\/script>

<template>
  <div class="d-flex flex-column gap-6 px-4">
    <VPagination
      v-model="xSmallPagination"
      :length="7"
      size="small"
    />
    <VPagination
      v-model="smallPagination"
      :length="7"
    />
    <VPagination
      v-model="largePagination"
      :length="7"
      :total-visible="$vuetify.display.xs ? 1 : 7"
      size="large"
    />
  </div>
</template>
`},w={ts:`<script lang="ts" setup>
const currentPage = ref(1)
<\/script>

<template>
  <VPagination
    v-model="currentPage"
    :length="15"
    :total-visible="$vuetify.display.mdAndUp ? 7 : 3"
  />
</template>
`,js:`<script setup>
const currentPage = ref(1)
<\/script>

<template>
  <VPagination
    v-model="currentPage"
    :length="15"
    :total-visible="$vuetify.display.mdAndUp ? 7 : 3"
  />
</template>
`};export{k as _,I as a,B as b,C as c,E as d,R as e,z as f,O as g,D as h,q as i,S as j,j as k,L as l,y as m,A as n,N as o,$ as p,U as q,T as s,w as t};
