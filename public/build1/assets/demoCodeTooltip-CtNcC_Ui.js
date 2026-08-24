import{a as f}from"./avatar-4-CkT0aFRW.js";import{o as s,c as v,b as o,f as n,s as a,ba as i,aj as l,bb as B,l as d,e as p,a0 as u,p as m,r as O,g as _}from"./main-B_pb99zg.js";import{V as b}from"./VAvatar-BLpEUe8w.js";import{_ as V}from"./_plugin-vue_export-helper-DlAUqK2U.js";const x={class:"demo-space-x"},Y={__name:"DemoTooltipTooltipOnVariousElements",setup(c){return(t,r)=>(s(),v("div",x,[o(l,null,{default:n(()=>[r[1]||(r[1]=a(" Button ",-1)),o(i,{location:"top",activator:"parent"},{default:n(()=>[...r[0]||(r[0]=[a(" Tooltip ",-1)])]),_:1})]),_:1}),o(b,{color:"info"},{default:n(()=>[o(B,{src:d(f)},null,8,["src"]),o(i,{location:"top",activator:"parent"},{default:n(()=>[...r[2]||(r[2]=[a(" Tooltip on Avatar ",-1)])]),_:1})]),_:1}),o(i,{location:"top"},{activator:n(({props:e})=>[o(u,m(e,{size:"30",icon:"tabler-user"}),null,16)]),default:n(()=>[r[3]||(r[3]=p("span",null,"Tooltip on Icon",-1))]),_:1})]))}},g={},y={class:"demo-space-x"};function S(c,t){return s(),v("div",y,[o(l,null,{default:n(()=>[t[1]||(t[1]=a(" scale transition ",-1)),o(i,{location:"top",transition:"scale-transition",activator:"parent"},{default:n(()=>[...t[0]||(t[0]=[p("span",null,"Scale Transition",-1)])]),_:1})]),_:1}),o(l,null,{default:n(()=>[t[3]||(t[3]=a(" scroll X transition ",-1)),o(i,{location:"top",activator:"parent",transition:"scroll-x-transition"},{default:n(()=>[...t[2]||(t[2]=[p("span",null,"Scroll X Transition",-1)])]),_:1})]),_:1}),o(l,null,{default:n(()=>[t[5]||(t[5]=a(" scroll y transition ",-1)),o(i,{location:"top",activator:"parent",transition:"scroll-y-transition"},{default:n(()=>[...t[4]||(t[4]=[p("span",null,"Scroll Y Transition",-1)])]),_:1})]),_:1})])}const C=V(g,[["render",S]]),H={class:"demo-space-x"},M={__name:"DemoTooltipVModelSupport",setup(c){const t=O(!1);return(r,e)=>(s(),v("div",H,[o(l,{onClick:e[0]||(e[0]=T=>t.value=!d(t))},{default:n(()=>[...e[1]||(e[1]=[a(" toggle tooltip ",-1)])]),_:1}),o(i,{"model-value":d(t),location:"top"},{activator:n(({props:T})=>[o(u,m(T,{icon:"tabler-brand-instagram"}),null,16)]),default:n(()=>[e[2]||(e[2]=p("span",null,"Programmatic tooltip",-1))]),_:1},8,["model-value"])]))}},k={};function $(c,t){return s(),_(l,{variant:"outlined"},{default:n(()=>[t[1]||(t[1]=p("span",null,"Open Delay On Hover",-1)),t[2]||(t[2]=a()),o(i,{"open-delay":"500",location:"top",activator:"parent"},{default:n(()=>[...t[0]||(t[0]=[p("span",null,"Open Delay On Hover",-1)])]),_:1})]),_:1})}const w=V(k,[["render",$]]),I={},D={class:"demo-space-x"};function E(c,t){return s(),v("div",D,[o(l,{variant:"outlined"},{default:n(()=>[t[1]||(t[1]=p("span",null,"Open On Hover",-1)),o(i,{activator:"parent",location:"top"},{default:n(()=>[...t[0]||(t[0]=[a(" Open On Hover ",-1)])]),_:1})]),_:1}),o(l,{variant:"outlined",color:"primary"},{default:n(()=>[t[3]||(t[3]=p("span",null,"Open On click",-1)),o(i,{"open-on-click":"","open-on-hover":!1,location:"top",activator:"parent"},{default:n(()=>[...t[2]||(t[2]=[a(" Open On click ",-1)])]),_:1})]),_:1}),o(l,{variant:"outlined"},{default:n(()=>[t[5]||(t[5]=p("span",null,"Open On Hover + Focus",-1)),o(i,{"open-on-focus":"",location:"top",activator:"parent"},{default:n(()=>[...t[4]||(t[4]=[a(" Open On Hover + Focus ",-1)])]),_:1})]),_:1})])}const q=V(I,[["render",E]]),A={},j={class:"demo-space-x"};function F(c,t){return s(),v("div",j,[o(l,{variant:"tonal"},{default:n(()=>[t[1]||(t[1]=a(" Tooltip on End ",-1)),o(i,{activator:"parent",location:"end"},{default:n(()=>[...t[0]||(t[0]=[a(" End Tooltip ",-1)])]),_:1})]),_:1}),o(l,{variant:"tonal"},{default:n(()=>[t[3]||(t[3]=a(" Tooltip on Start ",-1)),o(i,{activator:"parent",location:"start"},{default:n(()=>[...t[2]||(t[2]=[a(" Start Tooltip ",-1)])]),_:1})]),_:1}),o(l,{variant:"tonal"},{default:n(()=>[t[5]||(t[5]=a(" Tooltip on Top ",-1)),o(i,{activator:"parent",location:"top"},{default:n(()=>[...t[4]||(t[4]=[a(" Top Tooltip ",-1)])]),_:1})]),_:1}),o(l,{variant:"tonal"},{default:n(()=>[t[7]||(t[7]=a(" Tooltip on Bottom ",-1)),o(i,{activator:"parent",location:"bottom"},{default:n(()=>[...t[6]||(t[6]=[a(" Bottom Tooltip ",-1)])]),_:1})]),_:1})])}const G=V(A,[["render",F]]),J={ts:`<template>
  <!-- Delay on open -->
  <VBtn variant="outlined">
    <span>Open Delay On Hover</span> <VTooltip
      open-delay="500"
      location="top"
      activator="parent"
    >
      <span>Open Delay On Hover</span>
    </VTooltip>
  </VBtn>
</template>
`,js:`<template>
  <!-- Delay on open -->
  <VBtn variant="outlined">
    <span>Open Delay On Hover</span> <VTooltip
      open-delay="500"
      location="top"
      activator="parent"
    >
      <span>Open Delay On Hover</span>
    </VTooltip>
  </VBtn>
</template>
`},K={ts:`<template>
  <div class="demo-space-x">
    <!-- open on hover -->
    <VBtn variant="outlined">
      <span>Open On Hover</span>
      <VTooltip
        activator="parent"
        location="top"
      >
        Open On Hover
      </VTooltip>
    </VBtn>

    <!-- open on click -->
    <VBtn
      variant="outlined"
      color="primary"
    >
      <span>Open On click</span>

      <VTooltip
        open-on-click
        :open-on-hover="false"
        location="top"
        activator="parent"
      >
        Open On click
      </VTooltip>
    </VBtn>

    <!-- open on focus -->
    <VBtn variant="outlined">
      <span>Open On Hover + Focus</span>
      <VTooltip
        open-on-focus
        location="top"
        activator="parent"
      >
        Open On Hover + Focus
      </VTooltip>
    </VBtn>
  </div>
</template>
`,js:`<template>
  <div class="demo-space-x">
    <!-- open on hover -->
    <VBtn variant="outlined">
      <span>Open On Hover</span>
      <VTooltip
        activator="parent"
        location="top"
      >
        Open On Hover
      </VTooltip>
    </VBtn>

    <!-- open on click -->
    <VBtn
      variant="outlined"
      color="primary"
    >
      <span>Open On click</span>

      <VTooltip
        open-on-click
        :open-on-hover="false"
        location="top"
        activator="parent"
      >
        Open On click
      </VTooltip>
    </VBtn>

    <!-- open on focus -->
    <VBtn variant="outlined">
      <span>Open On Hover + Focus</span>
      <VTooltip
        open-on-focus
        location="top"
        activator="parent"
      >
        Open On Hover + Focus
      </VTooltip>
    </VBtn>
  </div>
</template>
`},L={ts:`<template>
  <div class="demo-space-x">
    <VBtn variant="tonal">
      Tooltip on End
      <VTooltip
        activator="parent"
        location="end"
      >
        End Tooltip
      </VTooltip>
    </VBtn>

    <VBtn variant="tonal">
      Tooltip on Start
      <VTooltip
        activator="parent"
        location="start"
      >
        Start Tooltip
      </VTooltip>
    </VBtn>

    <VBtn variant="tonal">
      Tooltip on Top
      <VTooltip
        activator="parent"
        location="top"
      >
        Top Tooltip
      </VTooltip>
    </VBtn>

    <VBtn variant="tonal">
      Tooltip on Bottom
      <VTooltip
        activator="parent"
        location="bottom"
      >
        Bottom Tooltip
      </VTooltip>
    </VBtn>
  </div>
</template>
`,js:`<template>
  <div class="demo-space-x">
    <VBtn variant="tonal">
      Tooltip on End
      <VTooltip
        activator="parent"
        location="end"
      >
        End Tooltip
      </VTooltip>
    </VBtn>

    <VBtn variant="tonal">
      Tooltip on Start
      <VTooltip
        activator="parent"
        location="start"
      >
        Start Tooltip
      </VTooltip>
    </VBtn>

    <VBtn variant="tonal">
      Tooltip on Top
      <VTooltip
        activator="parent"
        location="top"
      >
        Top Tooltip
      </VTooltip>
    </VBtn>

    <VBtn variant="tonal">
      Tooltip on Bottom
      <VTooltip
        activator="parent"
        location="bottom"
      >
        Bottom Tooltip
      </VTooltip>
    </VBtn>
  </div>
</template>
`},Q={ts:`<script setup lang="ts">
import avatar4 from '@images/avatars/avatar-4.png'
<\/script>

<template>
  <div class="demo-space-x">
    <VBtn>
      Button
      <VTooltip
        location="top"
        activator="parent"
      >
        Tooltip
      </VTooltip>
    </VBtn>

    <VAvatar color="info">
      <VImg :src="avatar4" />
      <VTooltip
        location="top"
        activator="parent"
      >
        Tooltip on Avatar
      </VTooltip>
    </VAvatar>

    <VTooltip location="top">
      <template #activator="{ props }">
        <VIcon
          v-bind="props"
          size="30"
          icon="tabler-user"
        />
      </template>
      <span>Tooltip on Icon</span>
    </VTooltip>
  </div>
</template>
`,js:`<script setup>
import avatar4 from '@images/avatars/avatar-4.png'
<\/script>

<template>
  <div class="demo-space-x">
    <VBtn>
      Button
      <VTooltip
        location="top"
        activator="parent"
      >
        Tooltip
      </VTooltip>
    </VBtn>

    <VAvatar color="info">
      <VImg :src="avatar4" />
      <VTooltip
        location="top"
        activator="parent"
      >
        Tooltip on Avatar
      </VTooltip>
    </VAvatar>

    <VTooltip location="top">
      <template #activator="{ props }">
        <VIcon
          v-bind="props"
          size="30"
          icon="tabler-user"
        />
      </template>
      <span>Tooltip on Icon</span>
    </VTooltip>
  </div>
</template>
`},R={ts:`<template>
  <div class="demo-space-x">
    <!-- Scale transition -->
    <VBtn>
      scale transition
      <VTooltip
        location="top"
        transition="scale-transition"
        activator="parent"
      >
        <span>Scale Transition</span>
      </VTooltip>
    </VBtn>

    <!-- Scroll x transition -->
    <VBtn>
      scroll X transition
      <VTooltip
        location="top"
        activator="parent"
        transition="scroll-x-transition"
      >
        <span>Scroll X Transition</span>
      </VTooltip>
    </VBtn>

    <!-- Scroll y transition -->
    <VBtn>
      scroll y transition
      <VTooltip
        location="top"
        activator="parent"
        transition="scroll-y-transition"
      >
        <span>Scroll Y Transition</span>
      </VTooltip>
    </VBtn>
  </div>
</template>
`,js:`<template>
  <div class="demo-space-x">
    <!-- Scale transition -->
    <VBtn>
      scale transition
      <VTooltip
        location="top"
        transition="scale-transition"
        activator="parent"
      >
        <span>Scale Transition</span>
      </VTooltip>
    </VBtn>

    <!-- Scroll x transition -->
    <VBtn>
      scroll X transition
      <VTooltip
        location="top"
        activator="parent"
        transition="scroll-x-transition"
      >
        <span>Scroll X Transition</span>
      </VTooltip>
    </VBtn>

    <!-- Scroll y transition -->
    <VBtn>
      scroll y transition
      <VTooltip
        location="top"
        activator="parent"
        transition="scroll-y-transition"
      >
        <span>Scroll Y Transition</span>
      </VTooltip>
    </VBtn>
  </div>
</template>
`},U={ts:`<script lang="ts" setup>
const isTooltipVisible = ref(false)
<\/script>

<template>
  <div class="demo-space-x">
    <VBtn @click="isTooltipVisible = !isTooltipVisible">
      toggle tooltip
    </VBtn>

    <VTooltip
      :model-value="isTooltipVisible"
      location="top"
    >
      <template #activator="{ props }">
        <VIcon
          v-bind="props"
          icon="tabler-brand-instagram"
        />
      </template>
      <span>Programmatic tooltip</span>
    </VTooltip>
  </div>
</template>
`,js:`<script setup>
const isTooltipVisible = ref(false)
<\/script>

<template>
  <div class="demo-space-x">
    <VBtn @click="isTooltipVisible = !isTooltipVisible">
      toggle tooltip
    </VBtn>

    <VTooltip
      :model-value="isTooltipVisible"
      location="top"
    >
      <template #activator="{ props }">
        <VIcon
          v-bind="props"
          icon="tabler-brand-instagram"
        />
      </template>
      <span>Programmatic tooltip</span>
    </VTooltip>
  </div>
</template>
`};export{G as _,q as a,w as b,M as c,J as d,K as e,C as f,Q as g,Y as h,L as l,R as t,U as v};
