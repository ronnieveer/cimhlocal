import{V as i}from"./VSwitch-leP8z2YO.js";import{r as c,o as u,c as m,b as n,b2 as r,l,g as h,f as v,s as b,bn as g,e as w,t as f,F as S,i as V}from"./main-B_pb99zg.js";const _={class:"demo-space-x"},T={__name:"DemoSwitchStates",setup(p){const e=c("on"),s=c("on"),o=c(!0);return(a,t)=>(u(),m("div",_,[n(i,{modelValue:l(e),"onUpdate:modelValue":t[0]||(t[0]=d=>r(e)?e.value=d:null),value:"on",label:"On"},null,8,["modelValue"]),n(i,{label:"Off"}),n(i,{modelValue:l(s),"onUpdate:modelValue":t[1]||(t[1]=d=>r(s)?s.value=d:null),value:"on",disabled:"",label:"On disabled"},null,8,["modelValue"]),n(i,{disabled:"",label:"Off disabled"}),n(i,{modelValue:l(o),"onUpdate:modelValue":t[2]||(t[2]=d=>r(o)?o.value=d:null),loading:"warning",label:`${l(o)?"On":"Off"} loading`},null,8,["modelValue","label"])]))}},x={class:"demo-space-x"},C={__name:"DemoSwitchTrueAndFalseValue",setup(p){const e=c(1),s=c("Show");return(o,a)=>(u(),m("div",x,[n(i,{modelValue:l(e),"onUpdate:modelValue":a[0]||(a[0]=t=>r(e)?e.value=t:null),label:l(e).toString(),"true-value":1,"false-value":0},null,8,["modelValue","label"]),n(i,{modelValue:l(s),"onUpdate:modelValue":a[1]||(a[1]=t=>r(s)?s.value=t:null),label:l(s).toString(),"true-value":"Show","false-value":"Hide"},null,8,["modelValue","label"])]))}},F={__name:"DemoSwitchLabelSlot",setup(p){const e=c(!1);return(s,o)=>(u(),h(i,{modelValue:l(e),"onUpdate:modelValue":o[0]||(o[0]=a=>r(e)?e.value=a:null)},{label:v(()=>[o[1]||(o[1]=b(" Turn on the progress: ",-1)),n(g,{indeterminate:l(e),class:"ms-2"},null,8,["indeterminate"])]),_:1},8,["modelValue"]))}},O={class:"demo-space-x"},L={class:"mt-2 mb-0"},A={__name:"DemoSwitchModelAsArray",setup(p){const e=c(["John"]);return(s,o)=>(u(),m(S,null,[w("div",O,[n(i,{modelValue:l(e),"onUpdate:modelValue":o[0]||(o[0]=a=>r(e)?e.value=a:null),label:"John",value:"John"},null,8,["modelValue"]),n(i,{modelValue:l(e),"onUpdate:modelValue":o[1]||(o[1]=a=>r(e)?e.value=a:null),label:"Jacob",value:"Jacob"},null,8,["modelValue"])]),w("p",L,f(l(e)),1)],64))}},$={class:"demo-space-x"},P={__name:"DemoSwitchColors",setup(p){const e=c(["Primary","Secondary","Success","Info","Warning","Error"]),s=c(["Primary","Secondary","Success","Info","Warning","Error"]);return(o,a)=>(u(),m("div",$,[(u(!0),m(S,null,V(l(s),t=>(u(),h(i,{key:t,modelValue:l(e),"onUpdate:modelValue":a[0]||(a[0]=d=>r(e)?e.value=d:null),label:t,value:t,color:t.toLowerCase()},null,8,["modelValue","label","value","color"]))),128))]))}},y={class:"demo-space-x"},M={__name:"DemoSwitchInset",setup(p){const e=c(!0),s=c(!1);return(o,a)=>(u(),m("div",y,[n(i,{modelValue:l(e),"onUpdate:modelValue":a[0]||(a[0]=t=>r(e)?e.value=t:null),label:`Switch 1: ${l(e).toString()}`},null,8,["modelValue","label"]),n(i,{modelValue:l(s),"onUpdate:modelValue":a[1]||(a[1]=t=>r(s)?s.value=t:null),label:`Switch 2: ${l(s).toString()}`},null,8,["modelValue","label"])]))}},U={class:"demo-space-x"},j={__name:"DemoSwitchBasic",setup(p){const e=c(!0),s=c(!1),o=a=>{const t=a.toString();return t.charAt(0).toUpperCase()+t.slice(1)};return(a,t)=>(u(),m("div",U,[n(i,{modelValue:l(e),"onUpdate:modelValue":t[0]||(t[0]=d=>r(e)?e.value=d:null),label:o(l(e))},null,8,["modelValue","label"]),n(i,{modelValue:l(s),"onUpdate:modelValue":t[1]||(t[1]=d=>r(s)?s.value=d:null),label:o(l(s))},null,8,["modelValue","label"])]))}},z={ts:`<script lang="ts" setup>
const toggleSwitch = ref(true)
const toggleFalseSwitch = ref(false)

const capitalizedLabel = (label: boolean) => {
  const convertLabelText = label.toString()

  return convertLabelText.charAt(0).toUpperCase() + convertLabelText.slice(1)
}
<\/script>

<template>
  <div class="demo-space-x">
    <VSwitch
      v-model="toggleSwitch"
      :label="capitalizedLabel(toggleSwitch)"
    />

    <VSwitch
      v-model="toggleFalseSwitch"
      :label="capitalizedLabel(toggleFalseSwitch)"
    />
  </div>
</template>
`,js:`<script setup>
const toggleSwitch = ref(true)
const toggleFalseSwitch = ref(false)

const capitalizedLabel = label => {
  const convertLabelText = label.toString()
  
  return convertLabelText.charAt(0).toUpperCase() + convertLabelText.slice(1)
}
<\/script>

<template>
  <div class="demo-space-x">
    <VSwitch
      v-model="toggleSwitch"
      :label="capitalizedLabel(toggleSwitch)"
    />

    <VSwitch
      v-model="toggleFalseSwitch"
      :label="capitalizedLabel(toggleFalseSwitch)"
    />
  </div>
</template>
`},E={ts:`<script lang="ts" setup>
const selectedSwitch = ref(['Primary', 'Secondary', 'Success', 'Info', 'Warning', 'Error'])
const switches = ref(['Primary', 'Secondary', 'Success', 'Info', 'Warning', 'Error'])
<\/script>

<template>
  <div class="demo-space-x">
    <VSwitch
      v-for="item in switches"
      :key="item"
      v-model="selectedSwitch"
      :label="item"
      :value="item"
      :color="item.toLowerCase()"
    />
  </div>
</template>
`,js:`<script setup>
const selectedSwitch = ref([
  'Primary',
  'Secondary',
  'Success',
  'Info',
  'Warning',
  'Error',
])

const switches = ref([
  'Primary',
  'Secondary',
  'Success',
  'Info',
  'Warning',
  'Error',
])
<\/script>

<template>
  <div class="demo-space-x">
    <VSwitch
      v-for="item in switches"
      :key="item"
      v-model="selectedSwitch"
      :label="item"
      :value="item"
      :color="item.toLowerCase()"
    />
  </div>
</template>
`},I={ts:`<script lang="ts" setup>
const insetSwitch1 = ref(true)
const insetSwitch2 = ref(false)
<\/script>

<template>
  <div class="demo-space-x">
    <VSwitch
      v-model="insetSwitch1"
      :label="\`Switch 1: \${insetSwitch1.toString()}\`"
    />
    <VSwitch
      v-model="insetSwitch2"
      :label="\`Switch 2: \${insetSwitch2.toString()}\`"
    />
  </div>
</template>
`,js:`<script setup>
const insetSwitch1 = ref(true)
const insetSwitch2 = ref(false)
<\/script>

<template>
  <div class="demo-space-x">
    <VSwitch
      v-model="insetSwitch1"
      :label="\`Switch 1: \${insetSwitch1.toString()}\`"
    />
    <VSwitch
      v-model="insetSwitch2"
      :label="\`Switch 2: \${insetSwitch2.toString()}\`"
    />
  </div>
</template>
`},k={ts:`<script lang="ts" setup>
const switchMe = ref(false)
<\/script>

<template>
  <VSwitch v-model="switchMe">
    <template #label>
      Turn on the progress: <VProgressCircular
        :indeterminate="switchMe"
        class="ms-2"
      />
    </template>
  </VSwitch>
</template>
`,js:`<script setup>
const switchMe = ref(false)
<\/script>

<template>
  <VSwitch v-model="switchMe">
    <template #label>
      Turn on the progress: <VProgressCircular
        :indeterminate="switchMe"
        class="ms-2"
      />
    </template>
  </VSwitch>
</template>
`},W={ts:`<script lang="ts" setup>
const people = ref(['John'])
<\/script>

<template>
  <div class="demo-space-x">
    <VSwitch
      v-model="people"
      label="John"
      value="John"
    />

    <VSwitch
      v-model="people"
      label="Jacob"
      value="Jacob"
    />
  </div>

  <p class="mt-2 mb-0">
    {{ people }}
  </p>
</template>
`,js:`<script setup>
const people = ref(['John'])
<\/script>

<template>
  <div class="demo-space-x">
    <VSwitch
      v-model="people"
      label="John"
      value="John"
    />

    <VSwitch
      v-model="people"
      label="Jacob"
      value="Jacob"
    />
  </div>

  <p class="mt-2 mb-0">
    {{ people }}
  </p>
</template>
`},B={ts:`<script setup lang="ts">
const switchOn = ref('on')
const switchOnDisabled = ref('on')
const switchOnLoading = ref(true)
<\/script>

<template>
  <div class="demo-space-x">
    <VSwitch
      v-model="switchOn"
      value="on"
      label="On"
    />

    <VSwitch label="Off" />

    <VSwitch
      v-model="switchOnDisabled"
      value="on"
      disabled
      label="On disabled"
    />

    <VSwitch
      disabled
      label="Off disabled"
    />

    <VSwitch
      v-model="switchOnLoading"
      loading="warning"
      :label="\`\${switchOnLoading ? 'On' : 'Off'} loading\`"
    />
  </div>
</template>
`,js:`<script setup>
const switchOn = ref('on')
const switchOnDisabled = ref('on')
const switchOnLoading = ref(true)
<\/script>

<template>
  <div class="demo-space-x">
    <VSwitch
      v-model="switchOn"
      value="on"
      label="On"
    />

    <VSwitch label="Off" />

    <VSwitch
      v-model="switchOnDisabled"
      value="on"
      disabled
      label="On disabled"
    />

    <VSwitch
      disabled
      label="Off disabled"
    />

    <VSwitch
      v-model="switchOnLoading"
      loading="warning"
      :label="\`\${switchOnLoading ? 'On' : 'Off'} loading\`"
    />
  </div>
</template>
`},H={ts:`<script lang="ts" setup>
const switch1 = ref(1)
const switch2 = ref('Show')
<\/script>

<template>
  <div class="demo-space-x">
    <VSwitch
      v-model="switch1"
      :label="switch1.toString()"
      :true-value="1"
      :false-value="0"
    />

    <VSwitch
      v-model="switch2"
      :label="switch2.toString()"
      true-value="Show"
      false-value="Hide"
    />
  </div>
</template>
`,js:`<script setup>
const switch1 = ref(1)
const switch2 = ref('Show')
<\/script>

<template>
  <div class="demo-space-x">
    <VSwitch
      v-model="switch1"
      :label="switch1.toString()"
      :true-value="1"
      :false-value="0"
    />

    <VSwitch
      v-model="switch2"
      :label="switch2.toString()"
      true-value="Show"
      false-value="Hide"
    />
  </div>
</template>
`};export{j as _,M as a,z as b,E as c,P as d,A as e,F as f,C as g,T as h,I as i,k as l,W as m,B as s,H as t};
