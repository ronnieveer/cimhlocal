import{_ as g}from"./AppTextField-C406wPKW.js";import{a as h,V}from"./VRow-DOOIph9Z.js";import{V as r}from"./VCheckbox-BmSYV9sV.js";import{r as b,o as u,c as m,b as n,f as p,b2 as d,l as a,F as f,g as C,e as k,s as v,ba as T,p as _,bc as w,t as L,i as S}from"./main-B_pb99zg.js";const D={__name:"DemoCheckboxInlineTextField",setup(x){const e=b(!0),l=b(!1);return(t,o)=>{const s=g;return u(),m(f,null,[n(V,null,{default:p(()=>[n(h,{sm:"1",cols:"2",class:"d-flex align-end"},{default:p(()=>[n(r,{modelValue:a(e),"onUpdate:modelValue":o[0]||(o[0]=c=>d(e)?e.value=c:null)},null,8,["modelValue"])]),_:1}),n(h,{sm:"11",cols:"10"},{default:p(()=>[n(s,{label:"Include files",placeholder:"Placeholder Text"})]),_:1})]),_:1}),n(V,null,{default:p(()=>[n(h,{cols:"2",sm:"1",class:"d-flex align-end"},{default:p(()=>[n(r,{modelValue:a(l),"onUpdate:modelValue":o[1]||(o[1]=c=>d(l)?l.value=c:null)},null,8,["modelValue"])]),_:1}),n(h,{cols:"10",sm:"11"},{default:p(()=>[n(s,{disabled:!a(l),label:"I only work if you check the box",placeholder:"Placeholder Text"},null,8,["disabled"])]),_:1})]),_:1})],64)}}},R={__name:"DemoCheckboxLabelSlot",setup(x){const e=b(!1);return(l,t)=>(u(),C(r,{modelValue:a(e),"onUpdate:modelValue":t[1]||(t[1]=o=>d(e)?e.value=o:null)},{label:p(()=>[k("div",null,[t[3]||(t[3]=v(" I agree that ",-1)),n(T,{location:"bottom"},{activator:p(({props:o})=>[k("a",_({href:"https://vuetifyjs.com/",target:"_blank",rel:"noopener noreferrer"},o,{onClick:t[0]||(t[0]=w(()=>{},["stop"]))})," Vuetify ",16)]),default:p(()=>[t[2]||(t[2]=v(" Opens in new window ",-1))]),_:1}),t[4]||(t[4]=v(" is awesome ",-1))])]),_:1},8,["modelValue"]))}},O={class:"demo-space-x"},W={__name:"DemoCheckboxStates",setup(x){const e=b(!0),l=b(!0),t=b(!0),o=b(!1);return(s,c)=>(u(),m("div",O,[n(r,{modelValue:a(e),"onUpdate:modelValue":c[0]||(c[0]=i=>d(e)?e.value=i:null),label:"On"},null,8,["modelValue"]),n(r,{modelValue:a(o),"onUpdate:modelValue":c[1]||(c[1]=i=>d(o)?o.value=i:null),label:"Off"},null,8,["modelValue"]),n(r,{indeterminate:a(l),"onUpdate:indeterminate":c[2]||(c[2]=i=>d(l)?l.value=i:null),modelValue:a(l),"onUpdate:modelValue":c[3]||(c[3]=i=>d(l)?l.value=i:null),label:"Indeterminate"},null,8,["indeterminate","modelValue"]),n(r,{"model-value":a(t),disabled:"",label:"On disabled"},null,8,["model-value"]),n(r,{disabled:"",label:"Off disabled"})]))}},y={class:"demo-space-x"},B={__name:"DemoCheckboxCheckboxValue",setup(x){const e=b(1),l=b("Show");return(t,o)=>(u(),m("div",y,[n(r,{modelValue:a(e),"onUpdate:modelValue":o[0]||(o[0]=s=>d(e)?e.value=s:null),"true-value":1,"false-value":0,label:`${a(e).toString()}`},null,8,["modelValue","label"]),n(r,{modelValue:a(l),"onUpdate:modelValue":o[1]||(o[1]=s=>d(l)?l.value=s:null),"true-value":"Show","false-value":"Hide",color:"success",label:`${a(l).toString()}`},null,8,["modelValue","label"])]))}},I={class:"demo-space-x"},H={__name:"DemoCheckboxIcon",setup(x){const e=b(!0),l=b(!0),t=b(!0),o=s=>{const c=s.toString();return c.charAt(0).toUpperCase()+c.slice(1)};return(s,c)=>(u(),m("div",I,[n(r,{modelValue:a(e),"onUpdate:modelValue":c[0]||(c[0]=i=>d(e)?e.value=i:null),label:o(a(e)),"true-icon":"tabler-check","false-icon":"tabler-x"},null,8,["modelValue","label"]),n(r,{modelValue:a(l),"onUpdate:modelValue":c[1]||(c[1]=i=>d(l)?l.value=i:null),label:o(a(l)),"true-icon":"tabler-alarm","false-icon":"tabler-alarm",color:"success"},null,8,["modelValue","label"]),n(r,{modelValue:a(t),"onUpdate:modelValue":c[2]||(c[2]=i=>d(t)?t.value=i:null),label:o(a(t)),"true-icon":"tabler-check","false-icon":"tabler-circle-x",color:"error"},null,8,["modelValue","label"])]))}},U={class:"demo-space-x"},z={class:"mt-1"},N={__name:"DemoCheckboxModelAsArray",setup(x){const e=b(["John"]);return(l,t)=>(u(),m(f,null,[k("div",U,[n(r,{modelValue:a(e),"onUpdate:modelValue":t[0]||(t[0]=o=>d(e)?e.value=o:null),label:"John",value:"John"},null,8,["modelValue"]),n(r,{modelValue:a(e),"onUpdate:modelValue":t[1]||(t[1]=o=>d(e)?e.value=o:null),label:"Jacob",color:"success",value:"Jacob"},null,8,["modelValue"]),n(r,{modelValue:a(e),"onUpdate:modelValue":t[2]||(t[2]=o=>d(e)?e.value=o:null),label:"Johnson",color:"info",value:"Johnson"},null,8,["modelValue"])]),k("p",z,L(a(e)),1)],64))}},J={class:"demo-space-x"},M={__name:"DemoCheckboxColors",setup(x){const e=b(["Primary","Secondary","Success","Info","Warning","Error"]),l=b(["Primary","Secondary","Success","Info","Warning","Error"]);return(t,o)=>(u(),m("div",J,[(u(!0),m(f,null,S(a(e),s=>(u(),C(r,{key:s,modelValue:a(l),"onUpdate:modelValue":o[0]||(o[0]=c=>d(l)?l.value=c:null),label:s,color:s.toLowerCase(),value:s},null,8,["modelValue","label","color","value"]))),128))]))}},$={class:"demo-space-x"},q={__name:"DemoCheckboxDensity",setup(x){const e=b(!0),l=b(!1),t=o=>{const s=o.toString();return s.charAt(0).toUpperCase()+s.slice(1)};return(o,s)=>(u(),m("div",$,[n(r,{modelValue:a(e),"onUpdate:modelValue":s[0]||(s[0]=c=>d(e)?e.value=c:null),density:"compact",label:t(a(e))},null,8,["modelValue","label"]),n(r,{modelValue:a(l),"onUpdate:modelValue":s[1]||(s[1]=c=>d(l)?l.value=c:null),density:"compact",label:t(a(l))},null,8,["modelValue","label"])]))}},A={class:"demo-space-x"},G={__name:"DemoCheckboxBasic",setup(x){const e=b(!0),l=b(!1),t=o=>{const s=o.toString();return s.charAt(0).toUpperCase()+s.slice(1)};return(o,s)=>(u(),m("div",A,[n(r,{modelValue:a(e),"onUpdate:modelValue":s[0]||(s[0]=c=>d(e)?e.value=c:null),label:t(a(e))},null,8,["modelValue","label"]),n(r,{modelValue:a(l),"onUpdate:modelValue":s[1]||(s[1]=c=>d(l)?l.value=c:null),label:t(a(l))},null,8,["modelValue","label"])]))}},K={ts:`<script lang="ts" setup>
const checkboxOne = ref(true)
const checkboxTwo = ref(false)

const capitalizedLabel = (label: boolean) => {
  const convertLabelText = label.toString()

  return convertLabelText.charAt(0).toUpperCase() + convertLabelText.slice(1)
}
<\/script>

<template>
  <div class="demo-space-x">
    <VCheckbox
      v-model="checkboxOne"
      :label="capitalizedLabel(checkboxOne)"
    />

    <VCheckbox
      v-model="checkboxTwo"
      :label="capitalizedLabel(checkboxTwo)"
    />
  </div>
</template>
`,js:`<script setup>
const checkboxOne = ref(true)
const checkboxTwo = ref(false)

const capitalizedLabel = label => {
  const convertLabelText = label.toString()
  
  return convertLabelText.charAt(0).toUpperCase() + convertLabelText.slice(1)
}
<\/script>

<template>
  <div class="demo-space-x">
    <VCheckbox
      v-model="checkboxOne"
      :label="capitalizedLabel(checkboxOne)"
    />

    <VCheckbox
      v-model="checkboxTwo"
      :label="capitalizedLabel(checkboxTwo)"
    />
  </div>
</template>
`},Q={ts:`<script lang="ts" setup>
const checkbox = ref(1)
const checkboxString = ref('Show')
<\/script>

<template>
  <div class="demo-space-x">
    <VCheckbox
      v-model="checkbox"
      :true-value="1"
      :false-value="0"
      :label="\`\${checkbox.toString()}\`"
    />

    <VCheckbox
      v-model="checkboxString"
      true-value="Show"
      false-value="Hide"
      color="success"
      :label="\`\${checkboxString.toString()}\`"
    />
  </div>
</template>
`,js:`<script setup>
const checkbox = ref(1)
const checkboxString = ref('Show')
<\/script>

<template>
  <div class="demo-space-x">
    <VCheckbox
      v-model="checkbox"
      :true-value="1"
      :false-value="0"
      :label="\`\${checkbox.toString()}\`"
    />

    <VCheckbox
      v-model="checkboxString"
      true-value="Show"
      false-value="Hide"
      color="success"
      :label="\`\${checkboxString.toString()}\`"
    />
  </div>
</template>
`},X={ts:`<script lang="ts" setup>
const colorCheckbox = ref(['Primary', 'Secondary', 'Success', 'Info', 'Warning', 'Error'])
const selectedCheckbox = ref(['Primary', 'Secondary', 'Success', 'Info', 'Warning', 'Error'])
<\/script>

<template>
  <div class="demo-space-x">
    <VCheckbox
      v-for="color in colorCheckbox"
      :key="color"
      v-model="selectedCheckbox"
      :label="color"
      :color="color.toLowerCase()"
      :value="color"
    />
  </div>
</template>
`,js:`<script setup>
const colorCheckbox = ref([
  'Primary',
  'Secondary',
  'Success',
  'Info',
  'Warning',
  'Error',
])

const selectedCheckbox = ref([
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
    <VCheckbox
      v-for="color in colorCheckbox"
      :key="color"
      v-model="selectedCheckbox"
      :label="color"
      :color="color.toLowerCase()"
      :value="color"
    />
  </div>
</template>
`},Y={ts:`<script lang="ts" setup>
const checkboxOne = ref(true)
const checkboxTwo = ref(false)

const capitalizedLabel = (label: boolean) => {
  const convertLabelText = label.toString()

  return convertLabelText.charAt(0).toUpperCase() + convertLabelText.slice(1)
}
<\/script>

<template>
  <div class="demo-space-x">
    <VCheckbox
      v-model="checkboxOne"
      density="compact"
      :label="capitalizedLabel(checkboxOne)"
    />

    <VCheckbox
      v-model="checkboxTwo"
      density="compact"
      :label="capitalizedLabel(checkboxTwo)"
    />
  </div>
</template>
`,js:`<script setup>
const checkboxOne = ref(true)
const checkboxTwo = ref(false)

const capitalizedLabel = label => {
  const convertLabelText = label.toString()
  
  return convertLabelText.charAt(0).toUpperCase() + convertLabelText.slice(1)
}
<\/script>

<template>
  <div class="demo-space-x">
    <VCheckbox
      v-model="checkboxOne"
      density="compact"
      :label="capitalizedLabel(checkboxOne)"
    />

    <VCheckbox
      v-model="checkboxTwo"
      density="compact"
      :label="capitalizedLabel(checkboxTwo)"
    />
  </div>
</template>
`},Z={ts:`<script lang="ts" setup>
const toggleCheckboxOne = ref(true)
const toggleCheckboxTwo = ref(true)
const toggleCheckboxThree = ref(true)

const capitalizedLabel = (label: boolean) => {
  const convertLabelText = label.toString()

  return convertLabelText.charAt(0).toUpperCase() + convertLabelText.slice(1)
}
<\/script>

<template>
  <div class="demo-space-x">
    <VCheckbox
      v-model="toggleCheckboxOne"
      :label="capitalizedLabel(toggleCheckboxOne)"
      true-icon="tabler-check"
      false-icon="tabler-x"
    />

    <VCheckbox
      v-model="toggleCheckboxTwo"
      :label="capitalizedLabel(toggleCheckboxTwo)"
      true-icon="tabler-alarm"
      false-icon="tabler-alarm"
      color="success"
    />

    <VCheckbox
      v-model="toggleCheckboxThree"
      :label="capitalizedLabel(toggleCheckboxThree)"
      true-icon="tabler-check"
      false-icon="tabler-circle-x"
      color="error"
    />
  </div>
</template>
`,js:`<script setup>
const toggleCheckboxOne = ref(true)
const toggleCheckboxTwo = ref(true)
const toggleCheckboxThree = ref(true)

const capitalizedLabel = label => {
  const convertLabelText = label.toString()
  
  return convertLabelText.charAt(0).toUpperCase() + convertLabelText.slice(1)
}
<\/script>

<template>
  <div class="demo-space-x">
    <VCheckbox
      v-model="toggleCheckboxOne"
      :label="capitalizedLabel(toggleCheckboxOne)"
      true-icon="tabler-check"
      false-icon="tabler-x"
    />

    <VCheckbox
      v-model="toggleCheckboxTwo"
      :label="capitalizedLabel(toggleCheckboxTwo)"
      true-icon="tabler-alarm"
      false-icon="tabler-alarm"
      color="success"
    />

    <VCheckbox
      v-model="toggleCheckboxThree"
      :label="capitalizedLabel(toggleCheckboxThree)"
      true-icon="tabler-check"
      false-icon="tabler-circle-x"
      color="error"
    />
  </div>
</template>
`},ee={ts:`<script lang="ts" setup>
const includeFiles = ref(true)
const isInputEnabled = ref(false)
<\/script>

<template>
  <VRow>
    <VCol
      sm="1"
      cols="2"
      class="d-flex align-end"
    >
      <VCheckbox v-model="includeFiles" />
    </VCol>

    <VCol
      sm="11"
      cols="10"
    >
      <AppTextField
        label="Include files"
        placeholder="Placeholder Text"
      />
    </VCol>
  </VRow>

  <VRow>
    <VCol
      cols="2"
      sm="1"
      class="d-flex align-end"
    >
      <VCheckbox v-model="isInputEnabled" />
    </VCol>

    <VCol
      cols="10"
      sm="11"
    >
      <AppTextField
        :disabled="!isInputEnabled"
        label="I only work if you check the box"
        placeholder="Placeholder Text"
      />
    </VCol>
  </VRow>
</template>
`,js:`<script setup>
const includeFiles = ref(true)
const isInputEnabled = ref(false)
<\/script>

<template>
  <VRow>
    <VCol
      sm="1"
      cols="2"
      class="d-flex align-end"
    >
      <VCheckbox v-model="includeFiles" />
    </VCol>

    <VCol
      sm="11"
      cols="10"
    >
      <AppTextField
        label="Include files"
        placeholder="Placeholder Text"
      />
    </VCol>
  </VRow>

  <VRow>
    <VCol
      cols="2"
      sm="1"
      class="d-flex align-end"
    >
      <VCheckbox v-model="isInputEnabled" />
    </VCol>

    <VCol
      cols="10"
      sm="11"
    >
      <AppTextField
        :disabled="!isInputEnabled"
        label="I only work if you check the box"
        placeholder="Placeholder Text"
      />
    </VCol>
  </VRow>
</template>
`},le={ts:`<script lang="ts" setup>
const checkbox = ref(false)
<\/script>

<template>
  <VCheckbox v-model="checkbox">
    <template #label>
      <div>
        I agree that
        <VTooltip location="bottom">
          <template #activator="{ props }">
            <a
              href="https://vuetifyjs.com/"
              target="_blank"
              rel="noopener noreferrer"
              v-bind="props"
              @click.stop
            >
              Vuetify
            </a>
          </template>
          Opens in new window
        </VTooltip>
        is awesome
      </div>
    </template>
  </VCheckbox>
</template>
`,js:`<script setup>
const checkbox = ref(false)
<\/script>

<template>
  <VCheckbox v-model="checkbox">
    <template #label>
      <div>
        I agree that
        <VTooltip location="bottom">
          <template #activator="{ props }">
            <a
              href="https://vuetifyjs.com/"
              target="_blank"
              rel="noopener noreferrer"
              v-bind="props"
              @click.stop
            >
              Vuetify
            </a>
          </template>
          Opens in new window
        </VTooltip>
        is awesome
      </div>
    </template>
  </VCheckbox>
</template>
`},oe={ts:`<script lang="ts" setup>
const selected = ref(['John'])
<\/script>

<template>
  <div class="demo-space-x">
    <VCheckbox
      v-model="selected"
      label="John"
      value="John"
    />

    <VCheckbox
      v-model="selected"
      label="Jacob"
      color="success"
      value="Jacob"
    />

    <VCheckbox
      v-model="selected"
      label="Johnson"
      color="info"
      value="Johnson"
    />
  </div>

  <p class="mt-1">
    {{ selected }}
  </p>
</template>
`,js:`<script setup>
const selected = ref(['John'])
<\/script>

<template>
  <div class="demo-space-x">
    <VCheckbox
      v-model="selected"
      label="John"
      value="John"
    />

    <VCheckbox
      v-model="selected"
      label="Jacob"
      color="success"
      value="Jacob"
    />

    <VCheckbox
      v-model="selected"
      label="Johnson"
      color="info"
      value="Johnson"
    />
  </div>

  <p class="mt-1">
    {{ selected }}
  </p>
</template>
`},te={ts:`<script setup lang="ts">
const toggleCheckbox = ref(true)
const toggleIndeterminateCheckbox = ref(true)
const disabledCheckbox = ref(true)
const toggleOffCheckbox = ref(false)
<\/script>

<template>
  <div class="demo-space-x">
    <VCheckbox
      v-model="toggleCheckbox"
      label="On"
    />

    <VCheckbox
      v-model="toggleOffCheckbox"
      label="Off"
    />

    <VCheckbox
      v-model:indeterminate="toggleIndeterminateCheckbox"
      v-model="toggleIndeterminateCheckbox"
      label="Indeterminate"
    />

    <VCheckbox
      :model-value="disabledCheckbox"
      disabled
      label="On disabled"
    />

    <VCheckbox
      disabled
      label="Off disabled"
    />
  </div>
</template>
`,js:`<script setup>
const toggleCheckbox = ref(true)
const toggleIndeterminateCheckbox = ref(true)
const disabledCheckbox = ref(true)
const toggleOffCheckbox = ref(false)
<\/script>

<template>
  <div class="demo-space-x">
    <VCheckbox
      v-model="toggleCheckbox"
      label="On"
    />

    <VCheckbox
      v-model="toggleOffCheckbox"
      label="Off"
    />

    <VCheckbox
      v-model:indeterminate="toggleIndeterminateCheckbox"
      v-model="toggleIndeterminateCheckbox"
      label="Indeterminate"
    />

    <VCheckbox
      :model-value="disabledCheckbox"
      disabled
      label="On disabled"
    />

    <VCheckbox
      disabled
      label="Off disabled"
    />
  </div>
</template>
`};export{G as _,q as a,K as b,X as c,Y as d,M as e,N as f,H as g,Q as h,Z as i,B as j,W as k,le as l,oe as m,R as n,ee as o,D as p,te as s};
