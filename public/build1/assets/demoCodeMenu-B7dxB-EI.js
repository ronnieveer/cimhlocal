import{V as s,a as _}from"./VList-BRRKvBgJ.js";import{o as c,g as O,f as t,b as e,ba as M,e as L,aj as p,ak as l,al as m,p as B,s as n,b1 as r,r as T,a as g,l as f,b2 as x,c as v,F as w,i as k,t as y}from"./main-B_pb99zg.js";import{a as P}from"./avatar-1-mrBiEG2D.js";import{V as C,d as D}from"./VCard-Dp32xu8f.js";import{V as S}from"./VDivider-DJWxV4Rb.js";import{V as I}from"./VCardText-ePJQcqQB.js";const X={__name:"DemoMenuActivatorAndTooltip",setup(V){const i=[{title:"Option 1",value:"Option 1"},{title:"Option 2",value:"Option 2"},{title:"Option 3",value:"Option 3"}];return(d,o)=>(c(),O(r,{location:"top"},{activator:t(({props:a})=>[e(M,{location:"top"},{activator:t(({props:u})=>[e(p,l(m(B(a,u))),{default:t(()=>[...o[0]||(o[0]=[n(" Dropdown w/ Tooltip ",-1)])]),_:1},16)]),default:t(()=>[o[1]||(o[1]=L("span",null,"I am a Tooltip",-1))]),_:2},1024)]),default:t(()=>[e(s,{items:i})]),_:1}))}},Y={__name:"DemoMenuPopover",setup(V){const i=T(!1);return(d,o)=>{const a=g("IconBtn");return c(),O(r,{modelValue:f(i),"onUpdate:modelValue":o[0]||(o[0]=u=>x(i)?i.value=u:null),location:"top"},{activator:t(({props:u})=>[e(p,l(m(u)),{default:t(()=>[...o[1]||(o[1]=[n(" Menu as Popover ",-1)])]),_:1},16)]),default:t(()=>[e(C,{"max-width":"300"},{default:t(()=>[e(s,null,{default:t(()=>[e(_,{"prepend-avatar":f(P),title:"John Leider",subtitle:"Founder of Vuetify",class:"mx-0"},null,8,["prepend-avatar"])]),_:1}),e(S),e(I,null,{default:t(()=>[...o[2]||(o[2]=[n(" Gingerbread bear claw cake. Soufflé candy sesame snaps chocolate ice cream cake. Dessert candy canes oat cake pudding cupcake. Bear claw sweet wafer bonbon dragée toffee. ",-1)])]),_:1}),e(D,null,{default:t(()=>[e(a,{icon:"tabler-heart"}),e(a,{icon:"tabler-bookmark"}),e(a,{icon:"tabler-thumb-down"})]),_:1})]),_:1})]),_:1},8,["modelValue"])}}},H={__name:"DemoMenuOpenOnHover",setup(V){const i=[{title:"Option 1",value:"Option 1"},{title:"Option 2",value:"Option 2"},{title:"Option 3",value:"Option 3"}];return(d,o)=>(c(),O(r,{"open-on-hover":""},{activator:t(({props:a})=>[e(p,l(m(a)),{default:t(()=>[...o[0]||(o[0]=[n(" On hover ",-1)])]),_:1},16)]),default:t(()=>[e(s,{items:i})]),_:1}))}},A={class:"demo-space-x"},R={__name:"DemoMenuLocation",setup(V){const i=[{title:"Option 1",value:"Option 1"},{title:"Option 2",value:"Option 2"},{title:"Option 3",value:"Option 3"}];return(d,o)=>(c(),v("div",A,[e(r,{location:"top"},{activator:t(({props:a})=>[e(p,l(m(a)),{default:t(()=>[...o[0]||(o[0]=[n(" Top ",-1)])]),_:1},16)]),default:t(()=>[e(s,{items:i})]),_:1}),e(r,{location:"bottom"},{activator:t(({props:a})=>[e(p,l(m(a)),{default:t(()=>[...o[1]||(o[1]=[n(" Bottom ",-1)])]),_:1},16)]),default:t(()=>[e(s,{items:i})]),_:1}),e(r,{location:"start"},{activator:t(({props:a})=>[e(p,l(m(a)),{default:t(()=>[...o[2]||(o[2]=[n(" Start ",-1)])]),_:1},16)]),default:t(()=>[e(s,{items:i})]),_:1}),e(r,{location:"end"},{activator:t(({props:a})=>[e(p,l(m(a)),{default:t(()=>[...o[3]||(o[3]=[n(" End ",-1)])]),_:1},16)]),default:t(()=>[e(s,{items:i})]),_:1})]))}},j={class:"demo-space-x"},z={__name:"DemoMenuCustomTransitions",setup(V){const i=[{title:"Option 1",value:"Option 1"},{title:"Option 2",value:"Option 2"},{title:"Option 3",value:"Option 3"}];return(d,o)=>(c(),v("div",j,[e(r,{transition:"scale-transition"},{activator:t(({props:a})=>[e(p,l(m(a)),{default:t(()=>[...o[0]||(o[0]=[n(" Scale Transition ",-1)])]),_:1},16)]),default:t(()=>[e(s,{items:i})]),_:1}),e(r,{transition:"slide-x-transition"},{activator:t(({props:a})=>[e(p,l(m(a)),{default:t(()=>[...o[1]||(o[1]=[n(" Slide X Transition ",-1)])]),_:1},16)]),default:t(()=>[e(s,{items:i})]),_:1}),e(r,{transition:"slide-y-transition"},{activator:t(({props:a})=>[e(p,l(m(a)),{default:t(()=>[...o[2]||(o[2]=[n(" Slide Y Transition ",-1)])]),_:1},16)]),default:t(()=>[e(s,{items:i})]),_:1})]))}},$={class:"demo-space-x"},U={__name:"DemoMenuBasic",setup(V){const i=["primary","secondary","success","info","warning","error"],d=[{title:"Option 1",value:"Option 1"},{title:"Option 2",value:"Option 2"},{title:"Option 3",value:"Option 3"}];return(o,a)=>(c(),v("div",$,[(c(),v(w,null,k(i,u=>e(r,{key:u},{activator:t(({props:b})=>[e(p,B({color:u},{ref_for:!0},b),{default:t(()=>[n(y(u),1)]),_:2},1040,["color"])]),default:t(()=>[e(s,{items:d})]),_:2},1024)),64))]))}},q={ts:`<script lang="ts" setup>
import { mergeProps } from 'vue'

const items = [{ title: 'Option 1', value: 'Option 1' }, { title: 'Option 2', value: 'Option 2' }, { title: 'Option 3', value: 'Option 3' }]
<\/script>

<template>
  <VMenu location="top">
    <template #activator="{ props: menuProps }">
      <VTooltip location="top">
        <template #activator="{ props: tooltipProps }">
          <VBtn v-bind="mergeProps(menuProps, tooltipProps)">
            Dropdown w/ Tooltip
          </VBtn>
        </template>
        <span>I am a Tooltip</span>
      </VTooltip>
    </template>

    <VList :items="items" />
  </VMenu>
</template>
`,js:`<script setup>
import { mergeProps } from 'vue'

const items = [
  {
    title: 'Option 1',
    value: 'Option 1',
  },
  {
    title: 'Option 2',
    value: 'Option 2',
  },
  {
    title: 'Option 3',
    value: 'Option 3',
  },
]
<\/script>

<template>
  <VMenu location="top">
    <template #activator="{ props: menuProps }">
      <VTooltip location="top">
        <template #activator="{ props: tooltipProps }">
          <VBtn v-bind="mergeProps(menuProps, tooltipProps)">
            Dropdown w/ Tooltip
          </VBtn>
        </template>
        <span>I am a Tooltip</span>
      </VTooltip>
    </template>

    <VList :items="items" />
  </VMenu>
</template>
`},K={ts:`<script lang="ts" setup>
const menusVariant = ['primary', 'secondary', 'success', 'info', 'warning', 'error']
const items = [{ title: 'Option 1', value: 'Option 1' }, { title: 'Option 2', value: 'Option 2' }, { title: 'Option 3', value: 'Option 3' }]
<\/script>

<template>
  <div class="demo-space-x">
    <VMenu
      v-for="menu in menusVariant"
      :key="menu"
    >
      <template #activator="{ props }">
        <VBtn
          :color="menu"
          v-bind="props"
        >
          {{ menu }}
        </VBtn>
      </template>

      <VList :items="items" />
    </VMenu>
  </div>
</template>
`,js:`<script setup>
const menusVariant = [
  'primary',
  'secondary',
  'success',
  'info',
  'warning',
  'error',
]

const items = [
  {
    title: 'Option 1',
    value: 'Option 1',
  },
  {
    title: 'Option 2',
    value: 'Option 2',
  },
  {
    title: 'Option 3',
    value: 'Option 3',
  },
]
<\/script>

<template>
  <div class="demo-space-x">
    <VMenu
      v-for="menu in menusVariant"
      :key="menu"
    >
      <template #activator="{ props }">
        <VBtn
          :color="menu"
          v-bind="props"
        >
          {{ menu }}
        </VBtn>
      </template>

      <VList :items="items" />
    </VMenu>
  </div>
</template>
`},Q={ts:`<script lang="ts" setup>
const items = [{ title: 'Option 1', value: 'Option 1' }, { title: 'Option 2', value: 'Option 2' }, { title: 'Option 3', value: 'Option 3' }]
<\/script>

<template>
  <div class="demo-space-x">
    <VMenu transition="scale-transition">
      <template #activator="{ props }">
        <VBtn v-bind="props">
          Scale Transition
        </VBtn>
      </template>

      <VList :items="items" />
    </VMenu>

    <VMenu transition="slide-x-transition">
      <template #activator="{ props }">
        <VBtn v-bind="props">
          Slide X Transition
        </VBtn>
      </template>

      <VList :items="items" />
    </VMenu>

    <VMenu transition="slide-y-transition">
      <template #activator="{ props }">
        <VBtn v-bind="props">
          Slide Y Transition
        </VBtn>
      </template>

      <VList :items="items" />
    </VMenu>
  </div>
</template>
`,js:`<script setup>
const items = [
  {
    title: 'Option 1',
    value: 'Option 1',
  },
  {
    title: 'Option 2',
    value: 'Option 2',
  },
  {
    title: 'Option 3',
    value: 'Option 3',
  },
]
<\/script>

<template>
  <div class="demo-space-x">
    <VMenu transition="scale-transition">
      <template #activator="{ props }">
        <VBtn v-bind="props">
          Scale Transition
        </VBtn>
      </template>

      <VList :items="items" />
    </VMenu>

    <VMenu transition="slide-x-transition">
      <template #activator="{ props }">
        <VBtn v-bind="props">
          Slide X Transition
        </VBtn>
      </template>

      <VList :items="items" />
    </VMenu>

    <VMenu transition="slide-y-transition">
      <template #activator="{ props }">
        <VBtn v-bind="props">
          Slide Y Transition
        </VBtn>
      </template>

      <VList :items="items" />
    </VMenu>
  </div>
</template>
`},W={ts:`<script lang="ts" setup>
const items = [{ title: 'Option 1', value: 'Option 1' }, { title: 'Option 2', value: 'Option 2' }, { title: 'Option 3', value: 'Option 3' }]
<\/script>

<template>
  <div class="demo-space-x">
    <VMenu location="top">
      <template #activator="{ props }">
        <VBtn v-bind="props">
          Top
        </VBtn>
      </template>

      <VList :items="items" />
    </VMenu>

    <VMenu location="bottom">
      <template #activator="{ props }">
        <VBtn v-bind="props">
          Bottom
        </VBtn>
      </template>

      <VList :items="items" />
    </VMenu>

    <VMenu location="start">
      <template #activator="{ props }">
        <VBtn v-bind="props">
          Start
        </VBtn>
      </template>

      <VList :items="items" />
    </VMenu>

    <VMenu location="end">
      <template #activator="{ props }">
        <VBtn v-bind="props">
          End
        </VBtn>
      </template>

      <VList :items="items" />
    </VMenu>
  </div>
</template>
`,js:`<script setup>
const items = [
  {
    title: 'Option 1',
    value: 'Option 1',
  },
  {
    title: 'Option 2',
    value: 'Option 2',
  },
  {
    title: 'Option 3',
    value: 'Option 3',
  },
]
<\/script>

<template>
  <div class="demo-space-x">
    <VMenu location="top">
      <template #activator="{ props }">
        <VBtn v-bind="props">
          Top
        </VBtn>
      </template>

      <VList :items="items" />
    </VMenu>

    <VMenu location="bottom">
      <template #activator="{ props }">
        <VBtn v-bind="props">
          Bottom
        </VBtn>
      </template>

      <VList :items="items" />
    </VMenu>

    <VMenu location="start">
      <template #activator="{ props }">
        <VBtn v-bind="props">
          Start
        </VBtn>
      </template>

      <VList :items="items" />
    </VMenu>

    <VMenu location="end">
      <template #activator="{ props }">
        <VBtn v-bind="props">
          End
        </VBtn>
      </template>

      <VList :items="items" />
    </VMenu>
  </div>
</template>
`},Z={ts:`<script lang="ts" setup>
const items = [{ title: 'Option 1', value: 'Option 1' }, { title: 'Option 2', value: 'Option 2' }, { title: 'Option 3', value: 'Option 3' }]
<\/script>

<template>
  <VMenu open-on-hover>
    <template #activator="{ props }">
      <VBtn v-bind="props">
        On hover
      </VBtn>
    </template>

    <VList :items="items" />
  </VMenu>
</template>
`,js:`<script setup>
const items = [
  {
    title: 'Option 1',
    value: 'Option 1',
  },
  {
    title: 'Option 2',
    value: 'Option 2',
  },
  {
    title: 'Option 3',
    value: 'Option 3',
  },
]
<\/script>

<template>
  <VMenu open-on-hover>
    <template #activator="{ props }">
      <VBtn v-bind="props">
        On hover
      </VBtn>
    </template>

    <VList :items="items" />
  </VMenu>
</template>
`},tt={ts:`<script lang="ts" setup>
import avatar1 from '@images/avatars/avatar-1.png'

const menu = ref(false)
<\/script>

<template>
  <VMenu
    v-model="menu"
    location="top"
  >
    <template #activator="{ props }">
      <VBtn v-bind="props">
        Menu as Popover
      </VBtn>
    </template>

    <VCard max-width="300">
      <VList>
        <VListItem
          :prepend-avatar="avatar1"
          title="John Leider"
          subtitle="Founder of Vuetify"
          class="mx-0"
        />
      </VList>

      <VDivider />

      <VCardText>
        Gingerbread bear claw cake. Soufflé candy sesame snaps chocolate ice cream cake.
        Dessert candy canes oat cake pudding cupcake. Bear claw sweet wafer bonbon dragée toffee.
      </VCardText>

      <VCardActions>
        <IconBtn icon="tabler-heart" />
        <IconBtn icon="tabler-bookmark" />
        <IconBtn icon="tabler-thumb-down" />
      </VCardActions>
    </VCard>
  </VMenu>
</template>
`,js:`<script setup>
import avatar1 from '@images/avatars/avatar-1.png'

const menu = ref(false)
<\/script>

<template>
  <VMenu
    v-model="menu"
    location="top"
  >
    <template #activator="{ props }">
      <VBtn v-bind="props">
        Menu as Popover
      </VBtn>
    </template>

    <VCard max-width="300">
      <VList>
        <VListItem
          :prepend-avatar="avatar1"
          title="John Leider"
          subtitle="Founder of Vuetify"
          class="mx-0"
        />
      </VList>

      <VDivider />

      <VCardText>
        Gingerbread bear claw cake. Soufflé candy sesame snaps chocolate ice cream cake.
        Dessert candy canes oat cake pudding cupcake. Bear claw sweet wafer bonbon dragée toffee.
      </VCardText>

      <VCardActions>
        <IconBtn icon="tabler-heart" />
        <IconBtn icon="tabler-bookmark" />
        <IconBtn icon="tabler-thumb-down" />
      </VCardActions>
    </VCard>
  </VMenu>
</template>
`};export{U as _,z as a,K as b,Q as c,R as d,H as e,Y as f,q as g,X as h,W as l,Z as o,tt as p};
