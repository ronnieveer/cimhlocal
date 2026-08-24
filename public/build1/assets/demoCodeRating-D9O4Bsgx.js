import{r as d,o as s,g as c,f as v,b as m,a0 as x,p as R,b2 as i,l as a,c as g,e as _,aq as h,t as b,F as f,i as y}from"./main-B_pb99zg.js";import{V as n}from"./VRating-CLWn4AOT.js";import{_ as u}from"./_plugin-vue_export-helper-DlAUqK2U.js";const E={__name:"DemoRatingItemSlot",setup(o){const e=d(4.5);return(r,l)=>(s(),c(n,{modelValue:a(e),"onUpdate:modelValue":l[0]||(l[0]=t=>i(e)?e.value=t:null)},{item:v(t=>[m(x,R(t,{size:25,color:t.isFilled?"success":"secondary",class:"me-3",icon:t.isFilled?"tabler-mood-smile-beam":"tabler-mood-sad"}),null,16,["color","icon"])]),_:1},8,["modelValue"]))}},P={__name:"DemoRatingIncremented",setup(o){const e=d(4.5);return(r,l)=>(s(),c(n,{modelValue:a(e),"onUpdate:modelValue":l[0]||(l[0]=t=>i(e)?e.value=t:null),"half-increments":"",hover:""},null,8,["modelValue"]))}},$={};function z(o,e){return s(),c(n,{hover:""})}const A=u($,[["render",z]]),j={};function C(o,e){return s(),c(n,{readonly:"","model-value":4})}const G=u(j,[["render",C]]),F={};function U(o,e){return s(),c(n,{clearable:""})}const H=u(F,[["render",U]]),k={class:"font-weight-medium mb-0"},J={__name:"DemoRatingLength",setup(o){const e=d(5),r=d(2);return(l,t)=>(s(),g(f,null,[t[2]||(t[2]=_("div",{class:"text-caption"}," Custom length ",-1)),m(h,{modelValue:a(e),"onUpdate:modelValue":t[0]||(t[0]=p=>i(e)?e.value=p:null),min:1,max:7},null,8,["modelValue"]),m(n,{modelValue:a(r),"onUpdate:modelValue":t[1]||(t[1]=p=>i(r)?r.value=p:null),length:a(e)},null,8,["modelValue","length"]),_("p",k," Model: "+b(a(r)),1)],64))}},w={class:"d-flex flex-column"},K={__name:"DemoRatingSize",setup(o){const e=d(4);return(r,l)=>(s(),g("div",w,[m(n,{modelValue:a(e),"onUpdate:modelValue":l[0]||(l[0]=t=>i(e)?e.value=t:null),size:"x-small"},null,8,["modelValue"]),m(n,{modelValue:a(e),"onUpdate:modelValue":l[1]||(l[1]=t=>i(e)?e.value=t:null),size:"small"},null,8,["modelValue"]),m(n,{modelValue:a(e),"onUpdate:modelValue":l[2]||(l[2]=t=>i(e)?e.value=t:null),size:"large"},null,8,["modelValue"])]))}},S={class:"d-flex flex-column"},O={__name:"DemoRatingColors",setup(o){const e=d(4),r=["primary","secondary","success","info","warning","error"];return(l,t)=>(s(),g("div",S,[(s(),g(f,null,y(r,p=>m(n,{key:p,modelValue:a(e),"onUpdate:modelValue":t[0]||(t[0]=V=>i(e)?e.value=V:null),color:p},null,8,["modelValue","color"])),64))]))}},D={};function I(o,e){return s(),c(n,{density:"compact"})}const Q=u(D,[["render",I]]),B={};function M(o,e){return s(),c(n)}const T=u(B,[["render",M]]),W={ts:`<template>
  <VRating />
</template>
`,js:`<template>
  <VRating />
</template>
`},X={ts:`<template>
  <VRating clearable />
</template>
`,js:`<template>
  <VRating clearable />
</template>
`},Y={ts:`<script lang="ts" setup>
const rating = ref(4)
const ratingColors = ['primary', 'secondary', 'success', 'info', 'warning', 'error']
<\/script>

<template>
  <div class="d-flex flex-column">
    <VRating
      v-for="color in ratingColors"
      :key="color"
      v-model="rating"
      :color="color"
    />
  </div>
</template>
`,js:`<script setup>
const rating = ref(4)

const ratingColors = [
  'primary',
  'secondary',
  'success',
  'info',
  'warning',
  'error',
]
<\/script>

<template>
  <div class="d-flex flex-column">
    <VRating
      v-for="color in ratingColors"
      :key="color"
      v-model="rating"
      :color="color"
    />
  </div>
</template>
`},Z={ts:`<template>
  <VRating density="compact" />
</template>
`,js:`<template>
  <VRating density="compact" />
</template>
`},ee={ts:`<template>
  <VRating hover />
</template>
`,js:`<template>
  <VRating hover />
</template>
`},te={ts:`<script lang="ts" setup>
const rating = ref(4.5)
<\/script>

<template>
  <VRating
    v-model="rating"
    half-increments
    hover
  />
</template>
`,js:`<script setup>
const rating = ref(4.5)
<\/script>

<template>
  <VRating
    v-model="rating"
    half-increments
    hover
  />
</template>
`},le={ts:`<script lang="ts" setup>
const rating = ref(4.5)
<\/script>

<template>
  <VRating v-model="rating">
    <template #item="props">
      <VIcon
        v-bind="props"
        :size="25"
        :color="props.isFilled ? 'success' : 'secondary'"
        class="me-3"
        :icon="props.isFilled ? 'tabler-mood-smile-beam' : 'tabler-mood-sad'"
      />
    </template>
  </VRating>
</template>
`,js:`<script setup>
const rating = ref(4.5)
<\/script>

<template>
  <VRating v-model="rating">
    <template #item="props">
      <VIcon
        v-bind="props"
        :size="25"
        :color="props.isFilled ? 'success' : 'secondary'"
        class="me-3"
        :icon="props.isFilled ? 'tabler-mood-smile-beam' : 'tabler-mood-sad'"
      />
    </template>
  </VRating>
</template>
`},ne={ts:`<script lang="ts" setup>
const length = ref(5)
const rating = ref(2)
<\/script>

<template>
  <div class="text-caption">
    Custom length
  </div>

  <VSlider
    v-model="length"
    :min="1"
    :max="7"
  />

  <VRating
    v-model="rating"
    :length="length"
  />
  <p class="font-weight-medium mb-0">
    Model: {{ rating }}
  </p>
</template>
`,js:`<script setup>
const length = ref(5)
const rating = ref(2)
<\/script>

<template>
  <div class="text-caption">
    Custom length
  </div>

  <VSlider
    v-model="length"
    :min="1"
    :max="7"
  />

  <VRating
    v-model="rating"
    :length="length"
  />
  <p class="font-weight-medium mb-0">
    Model: {{ rating }}
  </p>
</template>
`},se={ts:`<template>
  <VRating
    readonly
    :model-value="4"
  />
</template>
`,js:`<template>
  <VRating
    readonly
    :model-value="4"
  />
</template>
`},ae={ts:`<script lang="ts" setup>
const rating = ref(4)
<\/script>

<template>
  <div class="d-flex flex-column">
    <VRating
      v-model="rating"
      size="x-small"
    />

    <VRating
      v-model="rating"
      size="small"
    />

    <VRating
      v-model="rating"
      size="large"
    />
  </div>
</template>
`,js:`<script setup>
const rating = ref(4)
<\/script>

<template>
  <div class="d-flex flex-column">
    <VRating
      v-model="rating"
      size="x-small"
    />

    <VRating
      v-model="rating"
      size="small"
    />

    <VRating
      v-model="rating"
      size="large"
    />
  </div>
</template>
`};export{T as _,Q as a,W as b,Y as c,Z as d,O as e,K as f,J as g,X as h,H as i,G as j,ee as k,ne as l,A as m,te as n,P as o,le as p,E as q,se as r,ae as s};
