import{_ as m}from"./_plugin-vue_export-helper-DlAUqK2U.js";import{o as n,c as d,b as a,bj as r,r as u,b2 as p,l as c,f,e as g,t as _,g as V,G as y,bq as L,w as P}from"./main-B_pb99zg.js";const b={},w={class:"demo-space-y"};function k(i,e){return n(),d("div",w,[a(r,{color:"rgb(var(--v-theme-primary))","model-value":"75",striped:""}),a(r,{color:"rgb(var(--v-theme-success))","model-value":"55",striped:""}),a(r,{color:"rgb(var(--v-theme-warning))","model-value":"35",striped:""})])}const R=m(b,[["render",k]]),B={class:"demo-space-y"},z={__name:"DemoProgressLinearSlots",setup(i){const e=u(20),o=u(33),s=u(78);return(v,t)=>(n(),d("div",B,[a(r,{modelValue:c(s),"onUpdate:modelValue":t[0]||(t[0]=l=>p(s)?s.value=l:null),color:"primary",height:"8"},null,8,["modelValue"]),a(r,{modelValue:c(e),"onUpdate:modelValue":t[1]||(t[1]=l=>p(e)?e.value=l:null),color:"primary",height:"20"},{default:f(({value:l})=>[g("span",null,_(Math.ceil(l))+"%",1)]),_:1},8,["modelValue"]),a(r,{modelValue:c(o),"onUpdate:modelValue":t[2]||(t[2]=l=>p(o)?o.value=l:null),height:"20",color:"primary"},{default:f(()=>[g("span",null,_(Math.ceil(c(o)))+"%",1)]),_:1},8,["modelValue"])]))}},M={},$={class:"demo-space-y"};function x(i,e){return n(),d("div",$,[a(r,{"model-value":"78",height:"8",color:"primary",rounded:!1}),a(r,{"model-value":"20",color:"primary",height:"20",rounded:!1}),a(r,{"model-value":"33",height:"20",color:"primary",rounded:!1})])}const A=m(M,[["render",x]]),j={};function I(i,e){return n(),V(r,{color:"primary",indeterminate:"",reverse:""})}const F=m(j,[["render",I]]),U={};function D(i,e){return n(),V(r,{indeterminate:"",color:"primary"})}const H=m(U,[["render",D]]),N={class:"demo-space-y"},J={__name:"DemoProgressLinearBuffering",setup(i){const e=u(10),o=u(20),s=u(),v=()=>{clearInterval(s.value),s.value=setInterval(()=>{e.value+=Math.random()*10+5,o.value+=Math.random()*10+6},2e3)};return y(v),L(()=>{clearInterval(s.value)}),P(e,()=>{if(e.value<100)return!1;e.value=0,o.value=10,v()}),(t,l)=>(n(),d("div",N,[a(r,{modelValue:c(e),"onUpdate:modelValue":l[0]||(l[0]=h=>p(e)?e.value=h:null),color:"primary","buffer-value":c(o)},null,8,["modelValue","buffer-value"])]))}},S={},q={class:"demo-space-y"};function C(i,e){return n(),d("div",q,[a(r,{"model-value":"15",color:"primary"}),a(r,{"model-value":"30",color:"secondary"}),a(r,{"model-value":"45",color:"success"})])}const K=m(S,[["render",C]]),O={ts:`<script setup lang="ts">
const modelValue = ref(10)
const bufferValue = ref(20)
const interval = ref()

const startBuffer = () => {
  clearInterval(interval.value)

  interval.value = setInterval(() => {
    modelValue.value += Math.random() * (15 - 5) + 5
    bufferValue.value += Math.random() * (15 - 5) + 6
  }, 2000)
}

onMounted(startBuffer)

onBeforeUnmount(() => {
  clearInterval(interval.value)
})

watch(modelValue, () => {
  if (modelValue.value < 100)
    return false

  modelValue.value = 0
  bufferValue.value = 10
  startBuffer()
})
<\/script>

<template>
  <div class="demo-space-y">
    <VProgressLinear
      v-model="modelValue"
      color="primary"
      :buffer-value="bufferValue"
    />
  </div>
</template>
`,js:`<script setup>
const modelValue = ref(10)
const bufferValue = ref(20)
const interval = ref()

const startBuffer = () => {
  clearInterval(interval.value)
  interval.value = setInterval(() => {
    modelValue.value += Math.random() * (15 - 5) + 5
    bufferValue.value += Math.random() * (15 - 5) + 6
  }, 2000)
}

onMounted(startBuffer)
onBeforeUnmount(() => {
  clearInterval(interval.value)
})
watch(modelValue, () => {
  if (modelValue.value < 100)
    return false
  modelValue.value = 0
  bufferValue.value = 10
  startBuffer()
})
<\/script>

<template>
  <div class="demo-space-y">
    <VProgressLinear
      v-model="modelValue"
      color="primary"
      :buffer-value="bufferValue"
    />
  </div>
</template>
`},Q={ts:`<template>
  <div class="demo-space-y">
    <VProgressLinear
      model-value="15"
      color="primary"
    />

    <VProgressLinear
      model-value="30"
      color="secondary"
    />

    <VProgressLinear
      model-value="45"
      color="success"
    />
  </div>
</template>
`,js:`<template>
  <div class="demo-space-y">
    <VProgressLinear
      model-value="15"
      color="primary"
    />

    <VProgressLinear
      model-value="30"
      color="secondary"
    />

    <VProgressLinear
      model-value="45"
      color="success"
    />
  </div>
</template>
`},T={ts:`<template>
  <VProgressLinear
    indeterminate
    color="primary"
  />
</template>
`,js:`<template>
  <VProgressLinear
    indeterminate
    color="primary"
  />
</template>
`},W={ts:`<template>
  <VProgressLinear
    color="primary"
    indeterminate
    reverse
  />
</template>
`,js:`<template>
  <VProgressLinear
    color="primary"
    indeterminate
    reverse
  />
</template>
`},X={ts:`<template>
  <div class="demo-space-y">
    <VProgressLinear
      model-value="78"
      height="8"
      color="primary"
      :rounded="false"
    />

    <VProgressLinear
      model-value="20"
      color="primary"
      height="20"
      :rounded="false"
    />

    <VProgressLinear
      model-value="33"
      height="20"
      color="primary"
      :rounded="false"
    />
  </div>
</template>
`,js:`<template>
  <div class="demo-space-y">
    <VProgressLinear
      model-value="78"
      height="8"
      color="primary"
      :rounded="false"
    />

    <VProgressLinear
      model-value="20"
      color="primary"
      height="20"
      :rounded="false"
    />

    <VProgressLinear
      model-value="33"
      height="20"
      color="primary"
      :rounded="false"
    />
  </div>
</template>
`},Y={ts:`<script setup lang="ts">
const skill = ref(20)
const knowledge = ref(33)
const power = ref(78)
<\/script>

<template>
  <div class="demo-space-y">
    <VProgressLinear
      v-model="power"
      color="primary"
      height="8"
    />

    <VProgressLinear
      v-model="skill"
      color="primary"
      height="20"
    >
      <template #default="{ value }">
        <span>{{ Math.ceil(value) }}%</span>
      </template>
    </VProgressLinear>

    <VProgressLinear
      v-model="knowledge"
      height="20"
      color="primary"
    >
      <span>{{ Math.ceil(knowledge) }}%</span>
    </VProgressLinear>
  </div>
</template>
`,js:`<script setup>
const skill = ref(20)
const knowledge = ref(33)
const power = ref(78)
<\/script>

<template>
  <div class="demo-space-y">
    <VProgressLinear
      v-model="power"
      color="primary"
      height="8"
    />

    <VProgressLinear
      v-model="skill"
      color="primary"
      height="20"
    >
      <template #default="{ value }">
        <span>{{ Math.ceil(value) }}%</span>
      </template>
    </VProgressLinear>

    <VProgressLinear
      v-model="knowledge"
      height="20"
      color="primary"
    >
      <span>{{ Math.ceil(knowledge) }}%</span>
    </VProgressLinear>
  </div>
</template>
`},Z={ts:`<template>
  <div class="demo-space-y">
    <VProgressLinear
      color="rgb(var(--v-theme-primary))"
      model-value="75"
      striped
    />

    <VProgressLinear
      color="rgb(var(--v-theme-success))"
      model-value="55"
      striped
    />

    <VProgressLinear
      color="rgb(var(--v-theme-warning))"
      model-value="35"
      striped
    />
  </div>
</template>
`,js:`<template>
  <div class="demo-space-y">
    <VProgressLinear
      color="rgb(var(--v-theme-primary))"
      model-value="75"
      striped
    />

    <VProgressLinear
      color="rgb(var(--v-theme-success))"
      model-value="55"
      striped
    />

    <VProgressLinear
      color="rgb(var(--v-theme-warning))"
      model-value="35"
      striped
    />
  </div>
</template>
`};export{K as _,J as a,O as b,Q as c,H as d,F as e,X as f,A as g,z as h,T as i,Z as j,R as k,W as r,Y as s};
