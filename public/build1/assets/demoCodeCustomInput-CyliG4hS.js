import{_ as f}from"./_plugin-vue_export-helper-DlAUqK2U.js";import{a as v,V as y}from"./VRow-DOOIph9Z.js";import{o as n,g as r,f as m,c as k,F as I,i as R,p as x,b as d,b4 as _,v as w,e as u,z as $,s as z,t as p,x as C,r as b,b2 as g,l as h,a0 as S,V as j}from"./main-B_pb99zg.js";import{V as W}from"./VCheckbox-BmSYV9sV.js";import{_ as V}from"./CustomRadiosWithImage-qJW7VEfC.js";import{_ as B}from"./CustomRadiosWithIcon-B4G2KxyU.js";import{_ as U}from"./CustomRadios-C5o-_DSj.js";const G=["src"],F={__name:"CustomCheckboxesWithImage",props:{selectedCheckbox:{type:Array,required:!0},checkboxContent:{type:Array,required:!0},gridColumn:{type:null,required:!1}},emits:["update:selectedCheckbox"],setup(a,{emit:c}){const e=a,i=c,s=t=>{typeof t!="boolean"&&t!==null&&i("update:selectedCheckbox",t)};return(t,l)=>e.checkboxContent&&e.selectedCheckbox?(n(),r(y,{key:0,class:"custom-input-wrapper"},{default:m(()=>[(n(!0),k(I,null,R(e.checkboxContent,o=>(n(),r(v,x({key:o.value},{ref_for:!0},a.gridColumn),{default:m(()=>[d(_,{class:w(["custom-input custom-checkbox rounded cursor-pointer w-100",e.selectedCheckbox.includes(o.value)?"active":""])},{default:m(()=>[u("div",null,[d(W,{id:`custom-checkbox-with-img-${o.value}`,"model-value":e.selectedCheckbox,value:o.value,"onUpdate:modelValue":s},null,8,["id","model-value","value"])]),u("img",{src:o.bgImage,alt:"bg-img",class:"custom-checkbox-image"},null,8,G)]),_:2},1032,["class"]),o.label||t.$slots.label?(n(),r(_,{key:0,for:`custom-checkbox-with-img-${o.value}`,class:"cursor-pointer"},{default:m(()=>[$(t.$slots,"label",{label:o.label},()=>[z(p(o.label),1)],!0)]),_:2},1032,["for"])):C("",!0)]),_:2},1040))),128))]),_:3})):C("",!0)}},D=f(F,[["__scopeId","data-v-f1116286"]]),q="/build/assets/custom-checkbox-img-1-CN62rwL8.png",E="/build/assets/custom-checkbox-img-2-CESZ7JlS.png",P="/build/assets/custom-checkbox-img-3-CFGEoD3K.png",ie={__name:"DemoCustomInputCustomCheckboxesWithImage",setup(a){const c=[{bgImage:q,value:"basic"},{bgImage:E,value:"premium"},{bgImage:P,value:"enterprise"}],e=b(["basic"]);return(i,s)=>{const t=D;return n(),r(t,{"selected-checkbox":h(e),"onUpdate:selectedCheckbox":s[0]||(s[0]=l=>g(e)?e.value=l:null),"checkbox-content":c,"grid-column":{sm:"4",cols:"12"}},null,8,["selected-checkbox"])}}},A="/build/assets/custom-radio-img-1-YrBKH0Sm.png",N="/build/assets/custom-radio-img-2-Ph1YXgv1.png",T="/build/assets/custom-radio-img-3-Bg8gANbN.png",ue={__name:"DemoCustomInputCustomRadiosWithImage",setup(a){const c=[{bgImage:A,value:"basic"},{bgImage:N,value:"premium"},{bgImage:T,value:"enterprise"}],e=b("basic");return(i,s)=>{const t=V;return n(),r(t,{"selected-radio":h(e),"onUpdate:selectedRadio":s[0]||(s[0]=l=>g(e)?e.value=l:null),"radio-content":c,"grid-column":{sm:"4",cols:"12"}},null,8,["selected-radio"])}}},L={class:"d-flex flex-column align-center text-center gap-2"},J={class:"cr-title text-base"},O={class:"text-sm clamp-text mb-0"},K={__name:"CustomCheckboxesWithIcon",props:{selectedCheckbox:{type:Array,required:!0},checkboxContent:{type:Array,required:!0},gridColumn:{type:null,required:!1}},emits:["update:selectedCheckbox"],setup(a,{emit:c}){const e=a,i=c,s=t=>{typeof t!="boolean"&&t!==null&&i("update:selectedCheckbox",t)};return(t,l)=>e.checkboxContent&&e.selectedCheckbox?(n(),r(y,{key:0,class:"custom-input-wrapper"},{default:m(()=>[(n(!0),k(I,null,R(e.checkboxContent,o=>(n(),r(v,x({key:o.title},{ref_for:!0},a.gridColumn),{default:m(()=>[d(_,{class:w(["custom-input custom-checkbox-icon rounded cursor-pointer",e.selectedCheckbox.includes(o.value)?"active":""])},{default:m(()=>[$(t.$slots,"default",{item:o},()=>[u("div",L,[d(S,x({ref_for:!0},o.icon,{class:"text-high-emphasis"}),null,16),u("h6",J,p(o.title),1),u("p",O,p(o.desc),1)])],!0),u("div",null,[d(W,{"model-value":e.selectedCheckbox,value:o.value,"onUpdate:modelValue":s},null,8,["model-value","value"])])]),_:2},1032,["class"])]),_:2},1040))),128))]),_:3})):C("",!0)}},Y=f(K,[["__scopeId","data-v-23466eb5"]]),me={__name:"DemoCustomInputCustomCheckboxesWithIcon",setup(a){const c=[{title:"Backup",desc:"Backup every file from your project.",value:"backup",icon:{icon:"tabler-server-2",size:"28"}},{title:"Encrypt",desc:"Translate your data to encrypted text.",value:"encrypt",icon:{icon:"tabler-ban",size:"28"}},{title:"Site Lock",desc:"Security tool to protect your website.",value:"site-lock",icon:{icon:"tabler-lock",size:"28"}}],e=b(["backup"]);return(i,s)=>{const t=Y;return n(),r(t,{"selected-checkbox":h(e),"onUpdate:selectedCheckbox":s[0]||(s[0]=l=>g(e)?e.value=l:null),"checkbox-content":c,"grid-column":{sm:"4",cols:"12"}},null,8,["selected-checkbox"])}}},de={__name:"DemoCustomInputCustomRadiosWithIcon",setup(a){const c=[{title:"Starter",desc:"For freelancers who work with multiple clients",value:"starter",icon:{icon:"tabler-rocket",size:"28"}},{title:"Personal",desc:"Join our talented community of talented digital agencies",value:"personal",icon:{icon:"tabler-star",size:"28"}},{title:"Enterprise",desc:"Team plan for free upto 15 seats",value:"enterprise",icon:{icon:"tabler-crown",size:"28"}}],e=b("starter");return(i,s)=>{const t=B;return n(),r(t,{"selected-radio":h(e),"onUpdate:selectedRadio":s[0]||(s[0]=l=>g(e)?e.value=l:null),"radio-content":c,"grid-column":{sm:"4",cols:"12"}},null,8,["selected-radio"])}}},H={class:"flex-grow-1"},X={class:"d-flex align-center mb-2"},Z={class:"cr-title text-base"},M={key:0,class:"text-disabled text-body-2"},Q={class:"text-sm mb-0"},ee={__name:"CustomCheckboxes",props:{selectedCheckbox:{type:Array,required:!0},checkboxContent:{type:Array,required:!0},gridColumn:{type:null,required:!1}},emits:["update:selectedCheckbox"],setup(a,{emit:c}){const e=a,i=c,s=t=>{typeof t!="boolean"&&t!==null&&i("update:selectedCheckbox",t)};return(t,l)=>e.checkboxContent&&e.selectedCheckbox?(n(),r(y,{key:0,class:"custom-input-wrapper"},{default:m(()=>[(n(!0),k(I,null,R(e.checkboxContent,o=>(n(),r(v,x({key:o.title},{ref_for:!0},a.gridColumn),{default:m(()=>[d(_,{class:w(["custom-input custom-checkbox rounded cursor-pointer",e.selectedCheckbox.includes(o.value)?"active":""])},{default:m(()=>[u("div",null,[d(W,{"model-value":e.selectedCheckbox,value:o.value,"onUpdate:modelValue":s},null,8,["model-value","value"])]),$(t.$slots,"default",{item:o},()=>[u("div",H,[u("div",X,[u("h6",Z,p(o.title),1),d(j),o.subtitle?(n(),k("span",M,p(o.subtitle),1)):C("",!0)]),u("p",Q,p(o.desc),1)])],!0)]),_:2},1032,["class"])]),_:2},1040))),128))]),_:3})):C("",!0)}},te=f(ee,[["__scopeId","data-v-b448fd70"]]),pe={__name:"DemoCustomInputCustomCheckboxes",setup(a){const c=[{title:"Discount",subtitle:"20%",desc:"Wow! Get 20% off on your next purchase!",value:"discount"},{title:"Updates",subtitle:"Free",desc:"Get Updates regarding related products.",value:"updates"}],e=b(["discount"]);return(i,s)=>{const t=te;return n(),r(t,{"selected-checkbox":h(e),"onUpdate:selectedCheckbox":s[0]||(s[0]=l=>g(e)?e.value=l:null),"checkbox-content":c,"grid-column":{sm:"6",cols:"12"}},null,8,["selected-checkbox"])}}},be={__name:"DemoCustomInputCustomRadios",setup(a){const c=[{title:"Basic",subtitle:"Free",desc:"Get 1 project with 1 team member.",value:"basic"},{title:"Premium",subtitle:"$45.80",value:"premium",desc:"Get 5 projects with 5 team members."}],e=b("basic");return(i,s)=>{const t=U;return n(),r(t,{"selected-radio":h(e),"onUpdate:selectedRadio":s[0]||(s[0]=l=>g(e)?e.value=l:null),"radio-content":c,"grid-column":{sm:"6",cols:"12"}},null,8,["selected-radio"])}}},ge={ts:`<script setup lang="ts">
import type { CustomInputContent } from '@core/types'

const checkboxContent: CustomInputContent[] = [
  {
    title: 'Discount',
    subtitle: '20%',
    desc: 'Wow! Get 20% off on your next purchase!',
    value: 'discount',
  },
  {
    title: 'Updates',
    subtitle: 'Free',
    desc: 'Get Updates regarding related products.',
    value: 'updates',
  },
]

const selectedCheckbox = ref(['discount'])
<\/script>

<template>
  <CustomCheckboxes
    v-model:selected-checkbox="selectedCheckbox"
    :checkbox-content="checkboxContent"
    :grid-column="{ sm: '6', cols: '12' }"
  />
</template>
`,js:`<script setup>
const checkboxContent = [
  {
    title: 'Discount',
    subtitle: '20%',
    desc: 'Wow! Get 20% off on your next purchase!',
    value: 'discount',
  },
  {
    title: 'Updates',
    subtitle: 'Free',
    desc: 'Get Updates regarding related products.',
    value: 'updates',
  },
]

const selectedCheckbox = ref(['discount'])
<\/script>

<template>
  <CustomCheckboxes
    v-model:selected-checkbox="selectedCheckbox"
    :checkbox-content="checkboxContent"
    :grid-column="{ sm: '6', cols: '12' }"
  />
</template>
`},he={ts:`<script setup lang="ts">
import type { CustomInputContent } from '@core/types'

const checkboxContent: CustomInputContent[] = [
  {
    title: 'Backup',
    desc: 'Backup every file from your project.',
    value: 'backup',
    icon: { icon: 'tabler-server-2', size: '28' },
  },
  {
    title: 'Encrypt',
    desc: 'Translate your data to encrypted text.',
    value: 'encrypt',
    icon: { icon: 'tabler-ban', size: '28' },
  },
  {
    title: 'Site Lock',
    desc: 'Security tool to protect your website.',
    value: 'site-lock',
    icon: { icon: 'tabler-lock', size: '28' },
  },
]

const selectedCheckbox = ref(['backup'])
<\/script>

<template>
  <CustomCheckboxesWithIcon
    v-model:selected-checkbox="selectedCheckbox"
    :checkbox-content="checkboxContent"
    :grid-column="{ sm: '4', cols: '12' }"
  />
</template>
`,js:`<script setup>
const checkboxContent = [
  {
    title: 'Backup',
    desc: 'Backup every file from your project.',
    value: 'backup',
    icon: {
      icon: 'tabler-server-2',
      size: '28',
    },
  },
  {
    title: 'Encrypt',
    desc: 'Translate your data to encrypted text.',
    value: 'encrypt',
    icon: {
      icon: 'tabler-ban',
      size: '28',
    },
  },
  {
    title: 'Site Lock',
    desc: 'Security tool to protect your website.',
    value: 'site-lock',
    icon: {
      icon: 'tabler-lock',
      size: '28',
    },
  },
]

const selectedCheckbox = ref(['backup'])
<\/script>

<template>
  <CustomCheckboxesWithIcon
    v-model:selected-checkbox="selectedCheckbox"
    :checkbox-content="checkboxContent"
    :grid-column="{ sm: '4', cols: '12' }"
  />
</template>
`},Ce={ts:`<script setup lang="ts">
import bg1 from '@images/pages/custom-checkbox-img-1.png'
import bg2 from '@images/pages/custom-checkbox-img-2.png'
import bg3 from '@images/pages/custom-checkbox-img-3.png'

const checkboxContent: { bgImage: string; value: string }[] = [
  {
    bgImage: bg1,
    value: 'basic',
  },
  {
    bgImage: bg2,
    value: 'premium',
  },
  {
    bgImage: bg3,
    value: 'enterprise',
  },
]

const selectedCheckbox = ref(['basic'])
<\/script>

<template>
  <CustomCheckboxesWithImage
    v-model:selected-checkbox="selectedCheckbox"
    :checkbox-content="checkboxContent"
    :grid-column="{ sm: '4', cols: '12' }"
  />
</template>
`,js:`<script setup>
import bg1 from '@images/pages/custom-checkbox-img-1.png'
import bg2 from '@images/pages/custom-checkbox-img-2.png'
import bg3 from '@images/pages/custom-checkbox-img-3.png'

const checkboxContent = [
  {
    bgImage: bg1,
    value: 'basic',
  },
  {
    bgImage: bg2,
    value: 'premium',
  },
  {
    bgImage: bg3,
    value: 'enterprise',
  },
]

const selectedCheckbox = ref(['basic'])
<\/script>

<template>
  <CustomCheckboxesWithImage
    v-model:selected-checkbox="selectedCheckbox"
    :checkbox-content="checkboxContent"
    :grid-column="{ sm: '4', cols: '12' }"
  />
</template>
`},ke={ts:`<script setup lang="ts">
import type { CustomInputContent } from '@core/types'

const radioContent: CustomInputContent[] = [
  {
    title: 'Basic',
    subtitle: 'Free',
    desc: 'Get 1 project with 1 team member.',
    value: 'basic',
  },
  {
    title: 'Premium',
    subtitle: '$45.80',
    value: 'premium',
    desc: 'Get 5 projects with 5 team members.',
  },
]

const selectedRadio = ref('basic')
<\/script>

<template>
  <CustomRadios
    v-model:selected-radio="selectedRadio"
    :radio-content="radioContent"
    :grid-column="{ sm: '6', cols: '12' }"
  />
</template>
`,js:`<script setup>
const radioContent = [
  {
    title: 'Basic',
    subtitle: 'Free',
    desc: 'Get 1 project with 1 team member.',
    value: 'basic',
  },
  {
    title: 'Premium',
    subtitle: '$45.80',
    value: 'premium',
    desc: 'Get 5 projects with 5 team members.',
  },
]

const selectedRadio = ref('basic')
<\/script>

<template>
  <CustomRadios
    v-model:selected-radio="selectedRadio"
    :radio-content="radioContent"
    :grid-column="{ sm: '6', cols: '12' }"
  />
</template>
`},xe={ts:`<script setup lang="ts">
import type { CustomInputContent } from '@core/types'

const radioContent: CustomInputContent[] = [
  {
    title: 'Starter',
    desc: 'For freelancers who work with multiple clients',
    value: 'starter',
    icon: { icon: 'tabler-rocket', size: '28' },
  },
  {
    title: 'Personal',
    desc: 'Join our talented community of talented digital agencies',
    value: 'personal',
    icon: { icon: 'tabler-star', size: '28' },
  },
  {
    title: 'Enterprise',
    desc: 'Team plan for free upto 15 seats',
    value: 'enterprise',
    icon: { icon: 'tabler-crown', size: '28' },
  },
]

const selectedRadio = ref('starter')
<\/script>

<template>
  <CustomRadiosWithIcon
    v-model:selected-radio="selectedRadio"
    :radio-content="radioContent"
    :grid-column="{ sm: '4', cols: '12' }"
  />
</template>
`,js:`<script setup>
const radioContent = [
  {
    title: 'Starter',
    desc: 'For freelancers who work with multiple clients',
    value: 'starter',
    icon: {
      icon: 'tabler-rocket',
      size: '28',
    },
  },
  {
    title: 'Personal',
    desc: 'Join our talented community of talented digital agencies',
    value: 'personal',
    icon: {
      icon: 'tabler-star',
      size: '28',
    },
  },
  {
    title: 'Enterprise',
    desc: 'Team plan for free upto 15 seats',
    value: 'enterprise',
    icon: {
      icon: 'tabler-crown',
      size: '28',
    },
  },
]

const selectedRadio = ref('starter')
<\/script>

<template>
  <CustomRadiosWithIcon
    v-model:selected-radio="selectedRadio"
    :radio-content="radioContent"
    :grid-column="{ sm: '4', cols: '12' }"
  />
</template>
`},_e={ts:`<script setup lang="ts">
import bg1 from '@images/pages/custom-radio-img-1.png'
import bg2 from '@images/pages/custom-radio-img-2.png'
import bg3 from '@images/pages/custom-radio-img-3.png'

const radioContent: { bgImage: string; value: string }[] = [
  {
    bgImage: bg1,
    value: 'basic',
  },
  {
    bgImage: bg2,
    value: 'premium',
  },
  {
    bgImage: bg3,
    value: 'enterprise',
  },
]

const selectedRadio = ref('basic')
<\/script>

<template>
  <CustomRadiosWithImage
    v-model:selected-radio="selectedRadio"
    :radio-content="radioContent"
    :grid-column="{ sm: '4', cols: '12' }"
  />
</template>
`,js:`<script setup>
import bg1 from '@images/pages/custom-radio-img-1.png'
import bg2 from '@images/pages/custom-radio-img-2.png'
import bg3 from '@images/pages/custom-radio-img-3.png'

const radioContent = [
  {
    bgImage: bg1,
    value: 'basic',
  },
  {
    bgImage: bg2,
    value: 'premium',
  },
  {
    bgImage: bg3,
    value: 'enterprise',
  },
]

const selectedRadio = ref('basic')
<\/script>

<template>
  <CustomRadiosWithImage
    v-model:selected-radio="selectedRadio"
    :radio-content="radioContent"
    :grid-column="{ sm: '4', cols: '12' }"
  />
</template>
`};export{be as _,ge as a,pe as b,ke as c,xe as d,de as e,he as f,me as g,_e as h,ue as i,Ce as j,ie as k};
