import{_ as x}from"./AppTextField-C406wPKW.js";import{V as y}from"./VNodeRenderer-CE9AnpZH.js";import{r as u,o as i,g as m,f as a,b as l,aj as F,a0 as v,c as P,x as k,cr as R,l as o,bn as $,H as I,ba as M,s as C,p as q,b2 as b,e as j}from"./main-B_pb99zg.js";import{_ as h}from"./_plugin-vue_export-helper-DlAUqK2U.js";import{a as p,V as g}from"./VRow-DOOIph9Z.js";import{r as U,e as N}from"./validators-DpYrMFzk.js";import{V as S}from"./VForm-CGS1H2BB.js";import{V as T}from"./VTextField-ILW_V3Ne.js";const H={key:0,class:"ms-3"},D={__name:"DemoTextfieldIconSlots",setup(f){const t=u("Hey!"),e=u(!1),c=()=>{e.value=!0,t.value="Wait for it...",setTimeout(()=>{e.value=!1,t.value="You've clicked me!"},2e3)};return(d,r)=>{const s=x;return i(),m(s,{modelValue:o(t),"onUpdate:modelValue":r[0]||(r[0]=n=>b(t)?t.value=n:null),clearable:"",label:"Message",placeholder:"Hey!!",type:"text",class:"textfield-demo-icon-slot"},{prepend:a(()=>[l(M,{location:"bottom"},{activator:a(({props:n})=>[l(v,q(n,{icon:"tabler-help"}),null,16)]),default:a(()=>[r[1]||(r[1]=C(" I'm a tooltip ",-1))]),_:1})]),"append-inner":a(()=>[l(R,{"leave-absolute":""},{default:a(()=>[o(e)?(i(),m($,{key:0,color:"primary",width:"3",size:"24",indeterminate:""})):(i(),m(o(y),{key:1,class:"text-2xl",nodes:o(I).app.logo},null,8,["nodes"]))]),_:1})]),append:a(()=>[l(F,{icon:d.$vuetify.display.smAndDown,onClick:c},{default:a(()=>[l(v,{icon:"tabler-viewfinder",color:"#fff",size:"22"}),d.$vuetify.display.mdAndUp?(i(),P("span",H,"Click me")):k("",!0)]),_:1},8,["icon"])]),_:1},8,["modelValue"])}}},ue=h(D,[["__scopeId","data-v-39d6c1da"]]),fe={__name:"DemoTextfieldPasswordInput",setup(f){const t=u(!1),e=u(!0),c=u("Password"),d=u("wqfasds"),r={required:s=>!!s||"Required.",min:s=>s.length>=8||"Min 8 characters"};return(s,n)=>{const V=x;return i(),m(g,null,{default:a(()=>[l(p,{cols:"12",sm:"6"},{default:a(()=>[l(V,{modelValue:o(c),"onUpdate:modelValue":n[0]||(n[0]=_=>b(c)?c.value=_:null),"append-inner-icon":o(t)?"tabler-eye-off":"tabler-eye",rules:[r.required,r.min],type:o(t)?"text":"password",name:"input-10-1",label:"Normal with hint text",hint:"At least 8 characters",placeholder:"············",counter:"","onClick:appendInner":n[1]||(n[1]=_=>t.value=!o(t))},null,8,["modelValue","append-inner-icon","rules","type"])]),_:1}),l(p,{cols:"12",sm:"6"},{default:a(()=>[l(V,{modelValue:o(d),"onUpdate:modelValue":n[2]||(n[2]=_=>b(d)?d.value=_:null),rules:[r.required,r.min],"append-inner-icon":o(e)?"tabler-eye-off":"tabler-eye",type:o(e)?"text":"password",name:"input-10-2",placeholder:"············",label:"Visible",hint:"At least 8 characters","onClick:appendInner":n[3]||(n[3]=_=>e.value=!o(e))},null,8,["modelValue","rules","append-inner-icon","type"])]),_:1})]),_:1})}}},z={};function B(f,t){const e=x;return i(),m(e,null,{label:a(()=>[t[0]||(t[0]=C(" What about  ",-1)),t[1]||(t[1]=j("strong",null,"icon",-1)),t[2]||(t[2]=C(" here? ",-1)),l(v,{icon:"tabler-file-search"})]),_:1})}const xe=h(z,[["render",B]]),Ve={__name:"DemoTextfieldIconEvents",setup(f){const t=u("Hey!"),e=u(!0),c=u(0),d=()=>{e.value=!e.value},r=()=>{t.value=""},s=()=>{c.value=0},n=()=>{s(),r()};return(V,_)=>{const w=x;return i(),m(w,{modelValue:o(t),"onUpdate:modelValue":_[0]||(_[0]=A=>b(t)?t.value=A:null),clearable:"",type:"text",label:"Message",color:"primary",placeholder:"Hey!!","clear-icon":"tabler-circle-x","append-icon":o(t)?V.$vuetify.locale.isRtl?"tabler-arrow-big-left-lines":"tabler-arrow-big-right-lines":"tabler-microphone","append-inner-icon":o(e)?"tabler-map-pin":"tabler-map-pin-off","onClick:appendInner":d,"onClick:append":n,"onClick:clear":r},null,8,["modelValue","append-icon","append-inner-icon"])}}},be={__name:"DemoTextfieldValidation",setup(f){const t=u("");return(e,c)=>{const d=x;return i(),m(S,null,{default:a(()=>[l(d,{modelValue:o(t),"onUpdate:modelValue":c[0]||(c[0]=r=>b(t)?t.value=r:null),rules:["requiredValidator"in e?e.requiredValidator:o(U),"emailValidator"in e?e.emailValidator:o(N)],placeholder:"johnedoe@email.com",label:"E-mail"},null,8,["modelValue","rules"])]),_:1})}}},E={};function W(f,t){const e=x;return i(),m(e,{label:"Regular",placeholder:"Placeholder Text","single-line":""})}const he=h(E,[["render",W]]),_e={__name:"DemoTextfieldPrefixesAndSuffixes",setup(f){const t=u(10.05),e=u(28.02),c=u("example"),d=u("04:56");return(r,s)=>{const n=x;return i(),m(g,null,{default:a(()=>[l(p,{cols:"12"},{default:a(()=>[l(n,{modelValue:o(t),"onUpdate:modelValue":s[0]||(s[0]=V=>b(t)?t.value=V:null),label:"Amount",prefix:"$",type:"number",placeholder:"10.05"},null,8,["modelValue"])]),_:1}),l(p,{cols:"12"},{default:a(()=>[l(n,{modelValue:o(e),"onUpdate:modelValue":s[1]||(s[1]=V=>b(e)?e.value=V:null),label:"Weight",suffix:"lbs",type:"number",placeholder:"28.02"},null,8,["modelValue"])]),_:1}),l(p,{cols:"12"},{default:a(()=>[l(n,{modelValue:o(c),"onUpdate:modelValue":s[2]||(s[2]=V=>b(c)?c.value=V:null),label:"Email address",suffix:"@gmail.com",placeholder:"example"},null,8,["modelValue"])]),_:1}),l(p,{cols:"12"},{default:a(()=>[l(n,{modelValue:o(d),"onUpdate:modelValue":s[3]||(s[3]=V=>b(d)?d.value=V:null),label:"Label Text",type:"time",suffix:"PST",placeholder:"04:56"},null,8,["modelValue"])]),_:1})]),_:1})}}},L={};function O(f,t){const e=x;return i(),m(g,null,{default:a(()=>[l(p,{cols:"12"},{default:a(()=>[l(e,{label:"Prepend","prepend-icon":"tabler-map-pin",placeholder:"Placeholder Text"})]),_:1}),l(p,{cols:"12"},{default:a(()=>[l(e,{label:"Prepend Inner","prepend-inner-icon":"tabler-map-pin",placeholder:"Placeholder Text"})]),_:1}),l(p,{cols:"12"},{default:a(()=>[l(e,{label:"Append","append-icon":"tabler-map-pin",placeholder:"Placeholder Text"})]),_:1}),l(p,{cols:"12"},{default:a(()=>[l(e,{label:"Append Inner","append-inner-icon":"tabler-map-pin",placeholder:"Placeholder Text"})]),_:1})]),_:1})}const ge=h(L,[["render",O]]),Y={};function G(f,t){const e=x;return i(),m(e,{color:"success",label:"First name",placeholder:"Placeholder Text"})}const Te=h(Y,[["render",G]]),J={};function K(f,t){const e=x;return i(),m(e,{placeholder:"Placeholder Text",label:"Regular",clearable:""})}const ve=h(J,[["render",K]]),Ce={__name:"DemoTextfieldCounter",setup(f){const t=u("Preliminary report"),e=u("California is a state in the western United States"),c=[d=>d.length<=25||"Max 25 characters"];return(d,r)=>{const s=x;return i(),m(g,null,{default:a(()=>[l(p,{cols:"12"},{default:a(()=>[l(s,{modelValue:o(t),"onUpdate:modelValue":r[0]||(r[0]=n=>b(t)?t.value=n:null),rules:c,counter:"25",placeholder:"Placeholder Text",hint:"This field uses counter prop",label:"Regular"},null,8,["modelValue"])]),_:1}),l(p,{cols:"12"},{default:a(()=>[l(s,{modelValue:o(e),"onUpdate:modelValue":r[1]||(r[1]=n=>b(e)?e.value=n:null),rules:c,counter:"",maxlength:"25",placeholder:"Placeholder Text",hint:"This field uses maxlength attribute",label:"Limit exceeded"},null,8,["modelValue"])]),_:1})]),_:1})}}},Q={};function X(f,t){const e=x;return i(),m(g,null,{default:a(()=>[l(p,null,{default:a(()=>[l(e,{label:"Disabled",placeholder:"Placeholder Text",disabled:""})]),_:1}),l(p,{cols:"12"},{default:a(()=>[l(e,{placeholder:"Placeholder Text",label:"Readonly",readonly:""})]),_:1})]),_:1})}const we=h(Q,[["render",X]]),Z={};function ee(f,t){return i(),m(g,null,{default:a(()=>[l(p,{cols:"12",md:"6"},{default:a(()=>[l(T,{label:"Outlined",variant:"outlined"})]),_:1}),l(p,{cols:"12",md:"6"},{default:a(()=>[l(T,{label:"Filled",variant:"filled"})]),_:1}),l(p,{cols:"12",md:"6"},{default:a(()=>[l(T,{label:"Solo",variant:"solo"})]),_:1}),l(p,{cols:"12",md:"6"},{default:a(()=>[l(T,{label:"Plain",variant:"plain"})]),_:1}),l(p,{cols:"12",md:"6"},{default:a(()=>[l(T,{label:"Underlined",variant:"underlined"})]),_:1})]),_:1})}const Ae=h(Z,[["render",ee]]),le={};function te(f,t){const e=x;return i(),m(e,{label:"Compact",density:"compact",placeholder:"Placeholder Text"})}const ye=h(le,[["render",te]]),ae={};function oe(f,t){const e=x;return i(),m(e,{label:"Regular",placeholder:"Placeholder Text"})}const Fe=h(ae,[["render",oe]]),Pe={ts:`<template>
  <AppTextField
    label="Regular"
    placeholder="Placeholder Text"
  />
</template>
`,js:`<template>
  <AppTextField
    label="Regular"
    placeholder="Placeholder Text"
  />
</template>
`},ke={ts:`<template>
  <AppTextField
    placeholder="Placeholder Text"
    label="Regular"
    clearable
  />
</template>
`,js:`<template>
  <AppTextField
    placeholder="Placeholder Text"
    label="Regular"
    clearable
  />
</template>
`},Re={ts:`<script lang="ts" setup>
const title = ref('Preliminary report')
const description = ref('California is a state in the western United States')
const rules = [(v: string) => v.length <= 25 || 'Max 25 characters']
<\/script>

<template>
  <VRow>
    <VCol cols="12">
      <AppTextField
        v-model="title"
        :rules="rules"
        counter="25"
        placeholder="Placeholder Text"
        hint="This field uses counter prop"
        label="Regular"
      />
    </VCol>

    <VCol cols="12">
      <AppTextField
        v-model="description"
        :rules="rules"
        counter
        maxlength="25"
        placeholder="Placeholder Text"
        hint="This field uses maxlength attribute"
        label="Limit exceeded"
      />
    </VCol>
  </VRow>
</template>
`,js:`<script setup>
const title = ref('Preliminary report')
const description = ref('California is a state in the western United States')
const rules = [v => v.length <= 25 || 'Max 25 characters']
<\/script>

<template>
  <VRow>
    <VCol cols="12">
      <AppTextField
        v-model="title"
        :rules="rules"
        counter="25"
        placeholder="Placeholder Text"
        hint="This field uses counter prop"
        label="Regular"
      />
    </VCol>

    <VCol cols="12">
      <AppTextField
        v-model="description"
        :rules="rules"
        counter
        maxlength="25"
        placeholder="Placeholder Text"
        hint="This field uses maxlength attribute"
        label="Limit exceeded"
      />
    </VCol>
  </VRow>
</template>
`},$e={ts:`<template>
  <AppTextField
    color="success"
    label="First name"
    placeholder="Placeholder Text"
  />
</template>
`,js:`<template>
  <AppTextField
    color="success"
    label="First name"
    placeholder="Placeholder Text"
  />
</template>
`},Ie={ts:`<template>
  <AppTextField
    label="Compact"
    density="compact"
    placeholder="Placeholder Text"
  />
</template>
`,js:`<template>
  <AppTextField
    label="Compact"
    density="compact"
    placeholder="Placeholder Text"
  />
</template>
`},Me={ts:`<script lang="ts" setup>
const message = ref('Hey!')
const marker = ref(true)
const iconIndex = ref(0)

const toggleMarker = () => {
  marker.value = !marker.value
}

const clearMessage = () => {
  message.value = ''
}

const resetIcon = () => {
  iconIndex.value = 0
}

const sendMessage = () => {
  resetIcon()
  clearMessage()
}
<\/script>

<template>
  <AppTextField
    v-model="message"
    clearable
    type="text"
    label="Message"
    color="primary"
    placeholder="Hey!!"
    clear-icon="tabler-circle-x"
    :append-icon="message ? $vuetify.locale.isRtl ? 'tabler-arrow-big-left-lines' : 'tabler-arrow-big-right-lines' : 'tabler-microphone'"
    :append-inner-icon="marker ? 'tabler-map-pin' : 'tabler-map-pin-off'"
    @click:append-inner="toggleMarker"
    @click:append="sendMessage"
    @click:clear="clearMessage"
  />
</template>
`,js:`<script setup>
const message = ref('Hey!')
const marker = ref(true)
const iconIndex = ref(0)

const toggleMarker = () => {
  marker.value = !marker.value
}

const clearMessage = () => {
  message.value = ''
}

const resetIcon = () => {
  iconIndex.value = 0
}

const sendMessage = () => {
  resetIcon()
  clearMessage()
}
<\/script>

<template>
  <AppTextField
    v-model="message"
    clearable
    type="text"
    label="Message"
    color="primary"
    placeholder="Hey!!"
    clear-icon="tabler-circle-x"
    :append-icon="message ? $vuetify.locale.isRtl ? 'tabler-arrow-big-left-lines' : 'tabler-arrow-big-right-lines' : 'tabler-microphone'"
    :append-inner-icon="marker ? 'tabler-map-pin' : 'tabler-map-pin-off'"
    @click:append-inner="toggleMarker"
    @click:append="sendMessage"
    @click:clear="clearMessage"
  />
</template>
`},qe={ts:`<script setup lang="ts">
import { VNodeRenderer } from '@layouts/components/VNodeRenderer'
import { themeConfig } from '@themeConfig'

const message = ref('Hey!')
const loading = ref(false)

const clickMe = () => {
  loading.value = true
  message.value = 'Wait for it...'

  setTimeout(() => {
    loading.value = false
    message.value = 'You've clicked me!'
  }, 2000)
}
<\/script>

<template>
  <AppTextField
    v-model="message"
    clearable
    label="Message"
    placeholder="Hey!!"
    type="text"
    class="textfield-demo-icon-slot"
  >
    <!-- Prepend -->
    <template #prepend>
      <VTooltip location="bottom">
        <template #activator="{ props }">
          <VIcon
            v-bind="props"
            icon="tabler-help"
          />
        </template>
        I'm a tooltip
      </VTooltip>
    </template>

    <!-- AppendInner -->
    <template #append-inner>
      <VFadeTransition leave-absolute>
        <VProgressCircular
          v-if="loading"
          color="primary"
          width="3"
          size="24"
          indeterminate
        />

        <VNodeRenderer
          v-else
          class="text-2xl"
          :nodes="themeConfig.app.logo"
        />
      </VFadeTransition>
    </template>

    <!-- Append -->
    <template #append>
      <VBtn
        :icon="$vuetify.display.smAndDown"
        @click="clickMe"
      >
        <VIcon
          icon="tabler-viewfinder"
          color="#fff"
          size="22"
        />
        <span
          v-if="$vuetify.display.mdAndUp"
          class="ms-3"
        >Click me</span>
      </VBtn>
    </template>
  </AppTextField>
</template>

<style lang="scss" scoped>
// .textfield-demo-icon-slot {
//   :deep(.v-input) {
//     align-content: center;

//     .v-input__prepend,
//     .v-input__append {
//       padding-block-start: 0 !important;
//     }

//     .v-input__prepend {
//       align-items: center;
//     }

//     .v-field__append-inner .v-progress-circular svg {
//       block-size: 1.3em;
//       inline-size: 1.3em;
//     }

//     .v-field__append-inner svg {
//       margin-block-start: 0.1rem;
//     }
//   }
// }
</style>
`,js:`<script setup>
import { VNodeRenderer } from '@layouts/components/VNodeRenderer'
import { themeConfig } from '@themeConfig'

const message = ref('Hey!')
const loading = ref(false)

const clickMe = () => {
  loading.value = true
  message.value = 'Wait for it...'
  setTimeout(() => {
    loading.value = false
    message.value = 'You've clicked me!'
  }, 2000)
}
<\/script>

<template>
  <AppTextField
    v-model="message"
    clearable
    label="Message"
    placeholder="Hey!!"
    type="text"
    class="textfield-demo-icon-slot"
  >
    <!-- Prepend -->
    <template #prepend>
      <VTooltip location="bottom">
        <template #activator="{ props }">
          <VIcon
            v-bind="props"
            icon="tabler-help"
          />
        </template>
        I'm a tooltip
      </VTooltip>
    </template>

    <!-- AppendInner -->
    <template #append-inner>
      <VFadeTransition leave-absolute>
        <VProgressCircular
          v-if="loading"
          color="primary"
          width="3"
          size="24"
          indeterminate
        />

        <VNodeRenderer
          v-else
          class="text-2xl"
          :nodes="themeConfig.app.logo"
        />
      </VFadeTransition>
    </template>

    <!-- Append -->
    <template #append>
      <VBtn
        :icon="$vuetify.display.smAndDown"
        @click="clickMe"
      >
        <VIcon
          icon="tabler-viewfinder"
          color="#fff"
          size="22"
        />
        <span
          v-if="$vuetify.display.mdAndUp"
          class="ms-3"
        >Click me</span>
      </VBtn>
    </template>
  </AppTextField>
</template>

<style lang="scss" scoped>
// .textfield-demo-icon-slot {
//   :deep(.v-input) {
//     align-content: center;

//     .v-input__prepend,
//     .v-input__append {
//       padding-block-start: 0 !important;
//     }

//     .v-input__prepend {
//       align-items: center;
//     }

//     .v-field__append-inner .v-progress-circular svg {
//       block-size: 1.3em;
//       inline-size: 1.3em;
//     }

//     .v-field__append-inner svg {
//       margin-block-start: 0.1rem;
//     }
//   }
// }
</style>
`},je={ts:`<template>
  <VRow>
    <VCol cols="12">
      <AppTextField
        label="Prepend"
        prepend-icon="tabler-map-pin"
        placeholder="Placeholder Text"
      />
    </VCol>

    <VCol cols="12">
      <AppTextField
        label="Prepend Inner"
        prepend-inner-icon="tabler-map-pin"
        placeholder="Placeholder Text"
      />
    </VCol>

    <VCol cols="12">
      <AppTextField
        label="Append"
        append-icon="tabler-map-pin"
        placeholder="Placeholder Text"
      />
    </VCol>

    <VCol cols="12">
      <AppTextField
        label="Append Inner"
        append-inner-icon="tabler-map-pin"
        placeholder="Placeholder Text"
      />
    </VCol>
  </VRow>
</template>
`,js:`<template>
  <VRow>
    <VCol cols="12">
      <AppTextField
        label="Prepend"
        prepend-icon="tabler-map-pin"
        placeholder="Placeholder Text"
      />
    </VCol>

    <VCol cols="12">
      <AppTextField
        label="Prepend Inner"
        prepend-inner-icon="tabler-map-pin"
        placeholder="Placeholder Text"
      />
    </VCol>

    <VCol cols="12">
      <AppTextField
        label="Append"
        append-icon="tabler-map-pin"
        placeholder="Placeholder Text"
      />
    </VCol>

    <VCol cols="12">
      <AppTextField
        label="Append Inner"
        append-inner-icon="tabler-map-pin"
        placeholder="Placeholder Text"
      />
    </VCol>
  </VRow>
</template>
`},Ue={ts:`<template>
  <AppTextField>
    <template #label>
      What about &nbsp;<strong>icon</strong>&nbsp;here?
      <VIcon icon="tabler-file-search" />
    </template>
  </AppTextField>
</template>
`,js:`<template>
  <AppTextField>
    <template #label>
      What about &nbsp;<strong>icon</strong>&nbsp;here?
      <VIcon icon="tabler-file-search" />
    </template>
  </AppTextField>
</template>
`},Ne={ts:`<script lang="ts" setup>
const show1 = ref(false)
const show2 = ref(true)
const password = ref('Password')
const confirmPassword = ref('wqfasds')

const rules = {
  required: (value: string) => !!value || 'Required.',
  min: (v: string) => v.length >= 8 || 'Min 8 characters',
}
<\/script>

<template>
  <VRow>
    <VCol
      cols="12"
      sm="6"
    >
      <AppTextField
        v-model="password"
        :append-inner-icon="show1 ? 'tabler-eye-off' : 'tabler-eye' "
        :rules="[rules.required, rules.min]"
        :type="show1 ? 'text' : 'password'"
        name="input-10-1"
        label="Normal with hint text"
        hint="At least 8 characters"
        placeholder="············"
        counter
        @click:append-inner="show1 = !show1"
      />
    </VCol>

    <VCol
      cols="12"
      sm="6"
    >
      <AppTextField
        v-model="confirmPassword"
        :rules="[rules.required, rules.min]"
        :append-inner-icon="show2 ? 'tabler-eye-off' : 'tabler-eye' "
        :type="show2 ? 'text' : 'password'"
        name="input-10-2"
        placeholder="············"
        label="Visible"
        hint="At least 8 characters"
        @click:append-inner="show2 = !show2"
      />
    </VCol>
  </VRow>
</template>
`,js:`<script setup>
const show1 = ref(false)
const show2 = ref(true)
const password = ref('Password')
const confirmPassword = ref('wqfasds')

const rules = {
  required: value => !!value || 'Required.',
  min: v => v.length >= 8 || 'Min 8 characters',
}
<\/script>

<template>
  <VRow>
    <VCol
      cols="12"
      sm="6"
    >
      <AppTextField
        v-model="password"
        :append-inner-icon="show1 ? 'tabler-eye-off' : 'tabler-eye' "
        :rules="[rules.required, rules.min]"
        :type="show1 ? 'text' : 'password'"
        name="input-10-1"
        label="Normal with hint text"
        hint="At least 8 characters"
        placeholder="············"
        counter
        @click:append-inner="show1 = !show1"
      />
    </VCol>

    <VCol
      cols="12"
      sm="6"
    >
      <AppTextField
        v-model="confirmPassword"
        :rules="[rules.required, rules.min]"
        :append-inner-icon="show2 ? 'tabler-eye-off' : 'tabler-eye' "
        :type="show2 ? 'text' : 'password'"
        name="input-10-2"
        placeholder="············"
        label="Visible"
        hint="At least 8 characters"
        @click:append-inner="show2 = !show2"
      />
    </VCol>
  </VRow>
</template>
`},Se={ts:`<script setup lang="ts">
const amount = ref(10.05)
const weight = ref(28.02)
const email = ref('example')
const time = ref('04:56')
<\/script>

<template>
  <VRow>
    <VCol cols="12">
      <AppTextField
        v-model="amount"
        label="Amount"
        prefix="$"
        type="number"
        placeholder="10.05"
      />
    </VCol>

    <VCol cols="12">
      <AppTextField
        v-model="weight"
        label="Weight"
        suffix="lbs"
        type="number"
        placeholder="28.02"
      />
    </VCol>

    <VCol cols="12">
      <AppTextField
        v-model="email"
        label="Email address"
        suffix="@gmail.com"
        placeholder="example"
      />
    </VCol>

    <VCol cols="12">
      <AppTextField
        v-model="time"
        label="Label Text"
        type="time"
        suffix="PST"
        placeholder="04:56"
      />
    </VCol>
  </VRow>
</template>
`,js:`<script setup>
const amount = ref(10.05)
const weight = ref(28.02)
const email = ref('example')
const time = ref('04:56')
<\/script>

<template>
  <VRow>
    <VCol cols="12">
      <AppTextField
        v-model="amount"
        label="Amount"
        prefix="$"
        type="number"
        placeholder="10.05"
      />
    </VCol>

    <VCol cols="12">
      <AppTextField
        v-model="weight"
        label="Weight"
        suffix="lbs"
        type="number"
        placeholder="28.02"
      />
    </VCol>

    <VCol cols="12">
      <AppTextField
        v-model="email"
        label="Email address"
        suffix="@gmail.com"
        placeholder="example"
      />
    </VCol>

    <VCol cols="12">
      <AppTextField
        v-model="time"
        label="Label Text"
        type="time"
        suffix="PST"
        placeholder="04:56"
      />
    </VCol>
  </VRow>
</template>
`},He={ts:`<template>
  <AppTextField
    label="Regular"
    placeholder="Placeholder Text"
    single-line
  />
</template>
`,js:`<template>
  <AppTextField
    label="Regular"
    placeholder="Placeholder Text"
    single-line
  />
</template>
`},De={ts:`<template>
  <VRow>
    <VCol>
      <AppTextField
        label="Disabled"
        placeholder="Placeholder Text"
        disabled
      />
    </VCol>

    <VCol cols="12">
      <AppTextField
        placeholder="Placeholder Text"
        label="Readonly"
        readonly
      />
    </VCol>
  </VRow>
</template>
`,js:`<template>
  <VRow>
    <VCol>
      <AppTextField
        label="Disabled"
        placeholder="Placeholder Text"
        disabled
      />
    </VCol>

    <VCol cols="12">
      <AppTextField
        placeholder="Placeholder Text"
        label="Readonly"
        readonly
      />
    </VCol>
  </VRow>
</template>
`},ze={ts:`<script lang="ts" setup>
const email = ref('')
<\/script>

<template>
  <VForm>
    <AppTextField
      v-model="email"
      :rules="[requiredValidator, emailValidator]"
      placeholder="johnedoe@email.com"
      label="E-mail"
    />
  </VForm>
</template>
`,js:`<script setup>
const email = ref('')
<\/script>

<template>
  <VForm>
    <AppTextField
      v-model="email"
      :rules="[requiredValidator, emailValidator]"
      placeholder="johnedoe@email.com"
      label="E-mail"
    />
  </VForm>
</template>
`},Be={ts:`<template>
  <VRow>
    <VCol
      cols="12"
      md="6"
    >
      <VTextField
        label="Outlined"
        variant="outlined"
      />
    </VCol>

    <VCol
      cols="12"
      md="6"
    >
      <VTextField
        label="Filled"
        variant="filled"
      />
    </VCol>

    <VCol
      cols="12"
      md="6"
    >
      <VTextField
        label="Solo"
        variant="solo"
      />
    </VCol>

    <VCol
      cols="12"
      md="6"
    >
      <VTextField
        label="Plain"
        variant="plain"
      />
    </VCol>

    <VCol
      cols="12"
      md="6"
    >
      <VTextField
        label="Underlined"
        variant="underlined"
      />
    </VCol>
  </VRow>
</template>
`,js:`<template>
  <VRow>
    <VCol
      cols="12"
      md="6"
    >
      <VTextField
        label="Outlined"
        variant="outlined"
      />
    </VCol>

    <VCol
      cols="12"
      md="6"
    >
      <VTextField
        label="Filled"
        variant="filled"
      />
    </VCol>

    <VCol
      cols="12"
      md="6"
    >
      <VTextField
        label="Solo"
        variant="solo"
      />
    </VCol>

    <VCol
      cols="12"
      md="6"
    >
      <VTextField
        label="Plain"
        variant="plain"
      />
    </VCol>

    <VCol
      cols="12"
      md="6"
    >
      <VTextField
        label="Underlined"
        variant="underlined"
      />
    </VCol>
  </VRow>
</template>
`};export{fe as A,qe as B,ue as C,Fe as _,ye as a,Pe as b,Ae as c,Ie as d,we as e,Re as f,Ce as g,ke as h,ve as i,$e as j,Te as k,je as l,ge as m,_e as n,He as o,Se as p,he as q,ze as r,De as s,be as t,Me as u,Be as v,Ve as w,Ue as x,xe as y,Ne as z};
