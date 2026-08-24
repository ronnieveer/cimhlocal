import{aw as X,r as m,aP as Z,dx as q,aO as G,dy as H,bR as J,Z as U,a7 as K,bV as j,b as f,p as Q,bW as Y,a9 as ee,dz as le,bX as ae,cB as se,e as y,dA as te,dB as C,b4 as ue,F as re,dC as I,o as g,g as S,b2 as _,l as R,f as ne,a0 as ie}from"./main-B_pb99zg.js";const oe=ee({...se(),...ae(),...le(),strict:Boolean,modelValue:{type:Array,default:()=>[0,0]}},"VRangeSlider"),h=X()({name:"VRangeSlider",props:oe(),emits:{"update:focused":e=>!0,"update:modelValue":e=>!0,end:e=>!0,start:e=>!0},setup(e,s){let{slots:u,emit:t}=s;const a=m(),n=m(),b=m(),{rtlClasses:z}=Z();function L(d){if(!a.value||!n.value)return;const o=I(d,a.value.$el,e.direction),r=I(d,n.value.$el,e.direction),c=Math.abs(o),k=Math.abs(r);return c<k||c===k&&o<0?a.value.$el:n.value.$el}const F=q(e),l=G(e,"modelValue",void 0,d=>d?.length?d.map(o=>F.roundValue(o)):[0,0]),{activeThumbRef:i,hasLabels:O,max:x,min:$,mousePressed:W,onSliderMousedown:A,onSliderTouchstart:N,position:P,trackContainerRef:E,disabled:V,readonly:v}=H({props:e,steps:F,onSliderStart:()=>{if(V.value||v.value){i.value?.blur();return}t("start",l.value)},onSliderEnd:d=>{let{value:o}=d;if(V.value||v.value)i.value?.blur();else{const r=i.value===a.value?.$el?[o,l.value[1]]:[l.value[0],o];!e.strict&&r[0]<r[1]&&(l.value=r)}t("end",l.value)},onSliderMove:d=>{let{value:o}=d;const[r,c]=l.value;if(V.value||v.value){i.value?.blur();return}!e.strict&&r===c&&r!==$.value&&(i.value=o>r?n.value?.$el:a.value?.$el,i.value?.focus()),i.value===a.value?.$el?l.value=[Math.min(o,c),c]:l.value=[r,Math.max(r,o)]},getActiveThumb:L}),{isFocused:w,focus:T,blur:D}=J(e),B=U(()=>P(l.value[0])),M=U(()=>P(l.value[1]));return K(()=>{const d=j.filterProps(e),o=!!(e.label||u.label||u.prepend);return f(j,Q({class:["v-slider","v-range-slider",{"v-slider--has-labels":!!u["tick-label"]||O.value,"v-slider--focused":w.value,"v-slider--pressed":W.value,"v-slider--disabled":V.value},z.value,e.class],style:e.style,ref:b},d,{focused:w.value}),{...u,prepend:o?r=>y(re,null,[u.label?.(r)??(e.label?f(ue,{class:"v-slider__label",text:e.label},null):void 0),u.prepend?.(r)]):void 0,default:r=>{let{id:c,messagesId:k}=r;return y("div",{class:"v-slider__container",onMousedown:v.value?void 0:A,onTouchstartPassive:v.value?void 0:N},[y("input",{id:`${c.value}_start`,name:e.name||c.value,disabled:V.value,readonly:v.value,tabindex:"-1",value:l.value[0]},null),y("input",{id:`${c.value}_stop`,name:e.name||c.value,disabled:V.value,readonly:v.value,tabindex:"-1",value:l.value[1]},null),f(te,{ref:E,start:B.value,stop:M.value},{"tick-label":u["tick-label"]}),f(C,{ref:a,"aria-describedby":k.value,focused:w&&i.value===a.value?.$el,modelValue:l.value[0],"onUpdate:modelValue":p=>l.value=[p,l.value[1]],onFocus:p=>{T(),i.value=a.value?.$el,x.value!==$.value&&l.value[0]===l.value[1]&&l.value[1]===$.value&&p.relatedTarget!==n.value?.$el&&(a.value?.$el.blur(),n.value?.$el.focus())},onBlur:()=>{D(),i.value=void 0},min:$.value,max:l.value[1],position:B.value,ripple:e.ripple},{"thumb-label":u["thumb-label"]}),f(C,{ref:n,"aria-describedby":k.value,focused:w&&i.value===n.value?.$el,modelValue:l.value[1],"onUpdate:modelValue":p=>l.value=[l.value[0],p],onFocus:p=>{T(),i.value=n.value?.$el,x.value!==$.value&&l.value[0]===l.value[1]&&l.value[0]===x.value&&p.relatedTarget!==a.value?.$el&&(n.value?.$el.blur(),a.value?.$el.focus())},onBlur:()=>{D(),i.value=void 0},min:l.value[0],max:x.value,position:M.value,ripple:e.ripple},{"thumb-label":u["thumb-label"]})])}})}),Y({focus:()=>a.value?.$el.focus()},b)}}),ce={__name:"DemoRangeSliderVertical",setup(e){const s=m([20,40]);return(u,t)=>(g(),S(h,{modelValue:R(s),"onUpdate:modelValue":t[0]||(t[0]=a=>_(s)?s.value=a:null),direction:"vertical"},null,8,["modelValue"]))}},me={__name:"DemoRangeSliderThumbLabel",setup(e){const s=["Winter","Spring","Summer","Fall"],u=["tabler-snowflake","tabler-leaf","tabler-flame","tabler-droplet"],t=m([1,2]);return(a,n)=>(g(),S(h,{modelValue:R(t),"onUpdate:modelValue":n[0]||(n[0]=b=>_(t)?t.value=b:null),tick:s,min:"0",max:"3",step:1,"show-ticks":"always","thumb-label":"","tick-size":"4"},{"thumb-label":ne(({modelValue:b})=>[f(ie,{icon:u[b]},null,8,["icon"])]),_:1},8,["modelValue"]))}},ve={__name:"DemoRangeSliderStep",setup(e){const s=m([20,40]);return(u,t)=>(g(),S(h,{modelValue:R(s),"onUpdate:modelValue":t[0]||(t[0]=a=>_(s)?s.value=a:null),step:"10"},null,8,["modelValue"]))}},pe={__name:"DemoRangeSliderColor",setup(e){const s=m([10,60]);return(u,t)=>(g(),S(h,{modelValue:R(s),"onUpdate:modelValue":t[0]||(t[0]=a=>_(s)?s.value=a:null),color:"success"},null,8,["modelValue"]))}},be={__name:"DemoRangeSliderDisabled",setup(e){const s=m([30,60]);return(u,t)=>(g(),S(h,{modelValue:R(s),"onUpdate:modelValue":t[0]||(t[0]=a=>_(s)?s.value=a:null),disabled:"",label:"Disabled"},null,8,["modelValue"]))}},Ve={__name:"DemoRangeSliderBasic",setup(e){const s=m([10,60]);return(u,t)=>(g(),S(h,{modelValue:R(s),"onUpdate:modelValue":t[0]||(t[0]=a=>_(s)?s.value=a:null)},null,8,["modelValue"]))}},fe={ts:`<script setup lang="ts">
const sliderValues = ref([10, 60])
<\/script>

<template>
  <VRangeSlider v-model="sliderValues" />
</template>
`,js:`<script setup>
const sliderValues = ref([
  10,
  60,
])
<\/script>

<template>
  <VRangeSlider v-model="sliderValues" />
</template>
`},ge={ts:`<script lang="ts" setup>
const sliderValues = ref([10, 60])
<\/script>

<template>
  <VRangeSlider
    v-model="sliderValues"
    color="success"
  />
</template>
`,js:`<script setup>
const sliderValues = ref([
  10,
  60,
])
<\/script>

<template>
  <VRangeSlider
    v-model="sliderValues"
    color="success"
  />
</template>
`},Se={ts:`<script lang="ts" setup>
const slidersValues = ref([30, 60])
<\/script>

<template>
  <VRangeSlider
    v-model="slidersValues"
    disabled
    label="Disabled"
  />
</template>
`,js:`<script setup>
const slidersValues = ref([
  30,
  60,
])
<\/script>

<template>
  <VRangeSlider
    v-model="slidersValues"
    disabled
    label="Disabled"
  />
</template>
`},_e={ts:`<script lang="ts" setup>
const sliderValues = ref([20, 40])
<\/script>

<template>
  <VRangeSlider
    v-model="sliderValues"
    step="10"
  />
</template>
`,js:`<script setup>
const sliderValues = ref([
  20,
  40,
])
<\/script>

<template>
  <VRangeSlider
    v-model="sliderValues"
    step="10"
  />
</template>
`},Re={ts:`<script lang="ts" setup>
const seasons = ['Winter', 'Spring', 'Summer', 'Fall']
const icons = ['tabler-snowflake', 'tabler-leaf', 'tabler-flame', 'tabler-droplet']
const sliderValues = ref([1, 2])
<\/script>

<template>
  <VRangeSlider
    v-model="sliderValues"
    :tick="seasons"
    min="0"
    max="3"
    :step="1"
    show-ticks="always"
    thumb-label
    tick-size="4"
  >
    <template #thumb-label="{ modelValue }">
      <VIcon :icon="icons[modelValue]" />
    </template>
  </VRangeSlider>
</template>
`,js:`<script setup>
const seasons = [
  'Winter',
  'Spring',
  'Summer',
  'Fall',
]

const icons = [
  'tabler-snowflake',
  'tabler-leaf',
  'tabler-flame',
  'tabler-droplet',
]

const sliderValues = ref([
  1,
  2,
])
<\/script>

<template>
  <VRangeSlider
    v-model="sliderValues"
    :tick="seasons"
    min="0"
    max="3"
    :step="1"
    show-ticks="always"
    thumb-label
    tick-size="4"
  >
    <template #thumb-label="{ modelValue }">
      <VIcon :icon="icons[modelValue]" />
    </template>
  </VRangeSlider>
</template>
`},he={ts:`<script lang="ts" setup>
const sliderValues = ref([20, 40])
<\/script>

<template>
  <VRangeSlider
    v-model="sliderValues"
    direction="vertical"
  />
</template>
`,js:`<script setup>
const sliderValues = ref([
  20,
  40,
])
<\/script>

<template>
  <VRangeSlider
    v-model="sliderValues"
    direction="vertical"
  />
</template>
`};export{Ve as _,be as a,fe as b,ge as c,Se as d,pe as e,ve as f,me as g,ce as h,_e as s,Re as t,he as v};
