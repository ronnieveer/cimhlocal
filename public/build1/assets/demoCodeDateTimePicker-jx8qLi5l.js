import{_ as r}from"./AppDateTimePicker-Bf0ReBIj.js";import{r as c,o as m,g as i,b2 as p,l as n}from"./main-B_pb99zg.js";const g={__name:"DemoDateTimePickerInline",setup(s){const e=c("");return(o,t)=>{const a=r;return m(),i(a,{modelValue:n(e),"onUpdate:modelValue":t[0]||(t[0]=l=>p(e)?e.value=l:null),label:"Inline",placeholder:"Select Date",config:{inline:!0}},null,8,["modelValue"])}}},T={__name:"DemoDateTimePickerDisabledRange",setup(s){const e=new Date,o=e.toLocaleString("default",{month:"2-digit"}),t=e.getFullYear(),a=c("");return(l,d)=>{const u=r;return m(),i(u,{modelValue:n(a),"onUpdate:modelValue":d[0]||(d[0]=_=>p(a)?a.value=_:null),label:"Disabled Range",placeholder:"Select date",config:{dateFormat:"Y-m-d",disable:[{from:`${n(t)}-${n(o)}-20`,to:`${n(t)}-${n(o)}-25`}]}},null,8,["modelValue","config"])}}},b={__name:"DemoDateTimePickerHumanFriendly",setup(s){const e=c("");return(o,t)=>{const a=r;return m(),i(a,{modelValue:n(e),"onUpdate:modelValue":t[0]||(t[0]=l=>p(e)?e.value=l:null),label:"Human Friendly",placeholder:"Select date",config:{dateFormat:"F j, Y"}},null,8,["modelValue"])}}},k={__name:"DemoDateTimePickerRange",setup(s){const e=c("");return(o,t)=>{const a=r;return m(),i(a,{modelValue:n(e),"onUpdate:modelValue":t[0]||(t[0]=l=>p(e)?e.value=l:null),label:"Range",placeholder:"Select date",config:{mode:"range"}},null,8,["modelValue"])}}},P={__name:"DemoDateTimePickerMultipleDates",setup(s){const e=c("");return(o,t)=>{const a=r;return m(),i(a,{modelValue:n(e),"onUpdate:modelValue":t[0]||(t[0]=l=>p(e)?e.value=l:null),label:"Multiple Dates",placeholder:"Select date",config:{mode:"multiple",dateFormat:"Y-m-d"}},null,8,["modelValue"])}}},h={__name:"DemoDateTimePickerDateAndTime",setup(s){const e=c("");return(o,t)=>{const a=r;return m(),i(a,{modelValue:n(e),"onUpdate:modelValue":t[0]||(t[0]=l=>p(e)?e.value=l:null),label:"Date & TIme",placeholder:"Select date and time",config:{enableTime:!0,dateFormat:"Y-m-d H:i"}},null,8,["modelValue"])}}},S={__name:"DemoDateTimePickerTimePicker",setup(s){const e=c("");return(o,t)=>{const a=r;return m(),i(a,{modelValue:n(e),"onUpdate:modelValue":t[0]||(t[0]=l=>p(e)?e.value=l:null),label:"Time picker",placeholder:"Select time",config:{enableTime:!0,noCalendar:!0,dateFormat:"H:i"}},null,8,["modelValue"])}}},A={__name:"DemoDateTimePickerBasic",setup(s){const e=c("");return(o,t)=>{const a=r;return m(),i(a,{modelValue:n(e),"onUpdate:modelValue":t[0]||(t[0]=l=>p(e)?e.value=l:null),label:"Default",placeholder:"Select date"},null,8,["modelValue"])}}},F={ts:`<script setup lang="ts">
const date = ref('')
<\/script>

<template>
  <AppDateTimePicker
    v-model="date"
    label="Default"
    placeholder="Select date"
  />
</template>
`,js:`<script setup>
const date = ref('')
<\/script>

<template>
  <AppDateTimePicker
    v-model="date"
    label="Default"
    placeholder="Select date"
  />
</template>
`},v={ts:`<script setup lang="ts">
const date = ref('')
<\/script>

<template>
  <AppDateTimePicker
    v-model="date"
    label="Date & TIme"
    placeholder="Select date and time"
    :config="{ enableTime: true, dateFormat: 'Y-m-d H:i' }"
  />
</template>
`,js:`<script setup>
const date = ref('')
<\/script>

<template>
  <AppDateTimePicker
    v-model="date"
    label="Date & TIme"
    placeholder="Select date and time"
    :config="{ enableTime: true, dateFormat: 'Y-m-d H:i' }"
  />
</template>
`},V={ts:`<script setup lang="ts">
const now = new Date()
const currentMonth = now.toLocaleString('default', { month: '2-digit' })
const currentYear = now.getFullYear()
const date = ref('')
<\/script>

<template>
  <AppDateTimePicker
    v-model="date"
    label="Disabled Range"
    placeholder="Select date"
    :config="{ dateFormat: 'Y-m-d', disable: [{ from: \`\${currentYear}-\${currentMonth}-20\`, to: \`\${currentYear}-\${currentMonth}-25\` }] }"
  />
</template>
`,js:`<script setup>
const now = new Date()
const currentMonth = now.toLocaleString('default', { month: '2-digit' })
const currentYear = now.getFullYear()
const date = ref('')
<\/script>

<template>
  <AppDateTimePicker
    v-model="date"
    label="Disabled Range"
    placeholder="Select date"
    :config="{ dateFormat: 'Y-m-d', disable: [{ from: \`\${currentYear}-\${currentMonth}-20\`, to: \`\${currentYear}-\${currentMonth}-25\` }] }"
  />
</template>
`},Y={ts:`<script setup lang="ts">
const date = ref('')
<\/script>

<template>
  <AppDateTimePicker
    v-model="date"
    label="Human Friendly"
    placeholder="Select date"
    :config="{ dateFormat: 'F j, Y' }"
  />
</template>
`,js:`<script setup>
const date = ref('')
<\/script>

<template>
  <AppDateTimePicker
    v-model="date"
    label="Human Friendly"
    placeholder="Select date"
    :config="{ dateFormat: 'F j, Y' }"
  />
</template>
`},$={ts:`<script setup lang="ts">
const date = ref('')
<\/script>

<template>
  <AppDateTimePicker
    v-model="date"
    label="Inline"
    placeholder="Select Date"
    :config="{ inline: true }"
  />
</template>
`,js:`<script setup>
const date = ref('')
<\/script>

<template>
  <AppDateTimePicker
    v-model="date"
    label="Inline"
    placeholder="Select Date"
    :config="{ inline: true }"
  />
</template>
`},R={ts:`<script setup lang="ts">
const multipleDate = ref('')
<\/script>

<template>
  <AppDateTimePicker
    v-model="multipleDate"
    label="Multiple Dates"
    placeholder="Select date"
    :config="{ mode: 'multiple', dateFormat: 'Y-m-d' }"
  />
</template>
`,js:`<script setup>
const multipleDate = ref('')
<\/script>

<template>
  <AppDateTimePicker
    v-model="multipleDate"
    label="Multiple Dates"
    placeholder="Select date"
    :config="{ mode: 'multiple', dateFormat: 'Y-m-d' }"
  />
</template>
`},j={ts:`<script setup lang="ts">
const dateRange = ref('')
<\/script>

<template>
  <AppDateTimePicker
    v-model="dateRange"
    label="Range"
    placeholder="Select date"
    :config="{ mode: 'range' }"
  />
</template>
`,js:`<script setup>
const dateRange = ref('')
<\/script>

<template>
  <AppDateTimePicker
    v-model="dateRange"
    label="Range"
    placeholder="Select date"
    :config="{ mode: 'range' }"
  />
</template>
`},M={ts:`<script setup lang="ts">
const time = ref('')
<\/script>

<template>
  <AppDateTimePicker
    v-model="time"
    label="Time picker"
    placeholder="Select time"
    :config="{ enableTime: true, noCalendar: true, dateFormat: 'H:i' }"
  />
</template>
`,js:`<script setup>
const time = ref('')
<\/script>

<template>
  <AppDateTimePicker
    v-model="time"
    label="Time picker"
    placeholder="Select time"
    :config="{ enableTime: true, noCalendar: true, dateFormat: 'H:i' }"
  />
</template>
`};export{A as _,S as a,F as b,h as c,v as d,P as e,k as f,b as g,Y as h,V as i,T as j,$ as k,g as l,R as m,j as r,M as t};
