import{V as _,a as k,b as P,d as D}from"./VList-BRRKvBgJ.js";import{V as E}from"./VListItemAction-nfgaRkwT.js";import{r as V,o,g as u,f as a,b as e,s,aj as $,a0 as C,ak as W,al as w,b2 as I,l as t,b1 as L,c as d,e as y,x as f}from"./main-B_pb99zg.js";import{V as r}from"./VChip-BNr6isKR.js";import{_ as z}from"./AppCombobox-BPv1deLl.js";import{_ as h}from"./_plugin-vue_export-helper-DlAUqK2U.js";import{a as M}from"./avatar-1-mrBiEG2D.js";import{a as A}from"./avatar-2-J3iDMrW6.js";import{a as j}from"./avatar-3-CCfT4M2Q.js";import{a as J}from"./avatar-4-CkT0aFRW.js";import{V as x}from"./VAvatar-BLpEUe8w.js";const vi={__name:"DemoChipExpandable",setup(m){const i=V(!1);return(n,p)=>(o(),u(L,{modelValue:t(i),"onUpdate:modelValue":p[1]||(p[1]=c=>I(i)?i.value=c:null),transition:"scale-transition"},{activator:a(({props:c})=>[e(r,W(w(c)),{default:a(()=>[...p[2]||(p[2]=[s(" VueJS ",-1)])]),_:1},16)]),default:a(()=>[e(_,null,{default:a(()=>[e(k,null,{append:a(()=>[e(E,{class:"ms-3"},{default:a(()=>[e($,{icon:"",variant:"text",size:"x-small",color:"default",onClick:p[0]||(p[0]=c=>i.value=!1)},{default:a(()=>[e(C,{size:"20",icon:"tabler-x"})]),_:1})]),_:1})]),default:a(()=>[e(P,{class:"mb-2"},{default:a(()=>[...p[3]||(p[3]=[s(" VueJS ",-1)])]),_:1}),e(D,null,{default:a(()=>[...p[4]||(p[4]=[s("The Progressive JavaScript Framework",-1)])]),_:1})]),_:1})]),_:1})]),_:1},8,["modelValue"]))}},hi={__name:"DemoChipInSelects",setup(m){const i=V(["Programming","Playing games","Sleeping"]),n=V(["Streaming","Eating","Programming","Playing games","Sleeping"]);return(p,c)=>{const b=z;return o(),u(b,{modelValue:t(i),"onUpdate:modelValue":c[0]||(c[0]=g=>I(i)?i.value=g:null),chips:"",clearable:"",multiple:"","closable-chips":"","clear-icon":"tabler-circle-x",items:t(n),label:"Your favorite hobbies","prepend-icon":"tabler-filter"},null,8,["modelValue","items"])}}},N={},B={class:"demo-space-x"};function T(m,i){return o(),d("div",B,[e(r,{size:"x-small"},{default:a(()=>[...i[0]||(i[0]=[s(" x-small chip ",-1)])]),_:1}),e(r,{size:"small"},{default:a(()=>[...i[1]||(i[1]=[s(" small chip ",-1)])]),_:1}),e(r,{size:"default"},{default:a(()=>[...i[2]||(i[2]=[s(" Default ",-1)])]),_:1}),e(r,{size:"large"},{default:a(()=>[...i[3]||(i[3]=[s(" large chip ",-1)])]),_:1}),e(r,{size:"x-large"},{default:a(()=>[...i[4]||(i[4]=[s(" x-large chip ",-1)])]),_:1})])}const bi=h(N,[["render",T]]),F={class:"demo-space-x"},gi={__name:"DemoChipWithAvatar",setup(m){return(i,n)=>(o(),d("div",F,[e(r,null,{default:a(()=>[e(x,{start:"",image:t(M)},null,8,["image"]),n[0]||(n[0]=y("span",null,"John Doe",-1))]),_:1}),e(r,null,{default:a(()=>[e(x,{start:"",image:t(A)},null,8,["image"]),n[1]||(n[1]=y("span",null,"Darcy Nooser",-1))]),_:1}),e(r,{pill:"",label:!1,"prepend-avatar":t(j)},{default:a(()=>[...n[2]||(n[2]=[y("span",null,"Felicia Risker",-1)])]),_:1},8,["prepend-avatar"]),e(r,{pill:"",label:!1},{default:a(()=>[e(x,{start:"",image:t(J)},null,8,["image"]),n[3]||(n[3]=y("span",null,"Minnie Mostly",-1))]),_:1})]))}},Y={},R={class:"demo-space-x"};function U(m,i){return o(),d("div",R,[e(r,null,{default:a(()=>[e(C,{start:"",icon:"tabler-user"}),i[0]||(i[0]=s(" Account ",-1))]),_:1}),e(r,{color:"primary"},{default:a(()=>[e(C,{start:"",icon:"tabler-star"}),i[1]||(i[1]=s(" Premium ",-1))]),_:1}),e(r,{color:"secondary"},{default:a(()=>[e(C,{start:"",icon:"tabler-cake"}),i[2]||(i[2]=s(" 1 Year ",-1))]),_:1}),e(r,{color:"success"},{default:a(()=>[e(C,{start:"",icon:"tabler-bell"}),i[3]||(i[3]=s(" Notification ",-1))]),_:1}),e(r,{color:"info"},{default:a(()=>[e(C,{start:"",icon:"tabler-messages"}),i[4]||(i[4]=s(" Message ",-1))]),_:1}),e(r,{color:"warning"},{default:a(()=>[e(C,{start:"",icon:"tabler-alert-triangle"}),i[5]||(i[5]=s(" Warning ",-1))]),_:1}),e(r,{color:"error"},{default:a(()=>[e(C,{start:"",icon:"tabler-alert-circle"}),i[6]||(i[6]=s(" Error ",-1))]),_:1})])}const yi=h(Y,[["render",U]]),q={class:"demo-space-x"},Si={__name:"DemoChipClosable",setup(m){const i=V(!0),n=V(!0),p=V(!0),c=V(!0),b=V(!0),g=V(!0),S=V(!0);return(li,l)=>(o(),d("div",q,[t(i)?(o(),u(r,{key:0,closable:"","onClick:close":l[0]||(l[0]=v=>i.value=!t(i))},{default:a(()=>[...l[7]||(l[7]=[s(" Default ",-1)])]),_:1})):f("",!0),t(n)?(o(),u(r,{key:1,closable:"",color:"primary","onClick:close":l[1]||(l[1]=v=>n.value=!t(n))},{default:a(()=>[...l[8]||(l[8]=[s(" Primary ",-1)])]),_:1})):f("",!0),t(p)?(o(),u(r,{key:2,closable:"",color:"secondary","onClick:close":l[2]||(l[2]=v=>p.value=!t(p))},{default:a(()=>[...l[9]||(l[9]=[s(" Secondary ",-1)])]),_:1})):f("",!0),t(c)?(o(),u(r,{key:3,closable:"",color:"success","onClick:close":l[3]||(l[3]=v=>c.value=!t(c))},{default:a(()=>[...l[10]||(l[10]=[s(" Success ",-1)])]),_:1})):f("",!0),t(b)?(o(),u(r,{key:4,closable:"",color:"info","onClick:close":l[4]||(l[4]=v=>b.value=!t(b))},{default:a(()=>[...l[11]||(l[11]=[s(" Info ",-1)])]),_:1})):f("",!0),t(g)?(o(),u(r,{key:5,closable:"",color:"warning","onClick:close":l[5]||(l[5]=v=>g.value=!t(g))},{default:a(()=>[...l[12]||(l[12]=[s(" Warning ",-1)])]),_:1})):f("",!0),t(S)?(o(),u(r,{key:6,closable:"",color:"error","onClick:close":l[6]||(l[6]=v=>S.value=!t(S))},{default:a(()=>[...l[13]||(l[13]=[s(" Error ",-1)])]),_:1})):f("",!0)]))}},G={},H={class:"demo-space-x"};function K(m,i){return o(),d("div",H,[e(r,{label:!1},{default:a(()=>[...i[0]||(i[0]=[s(" Default ",-1)])]),_:1}),e(r,{label:!1,color:"primary"},{default:a(()=>[...i[1]||(i[1]=[s(" Primary ",-1)])]),_:1}),e(r,{label:!1,color:"secondary"},{default:a(()=>[...i[2]||(i[2]=[s(" Secondary ",-1)])]),_:1}),e(r,{label:!1,color:"success"},{default:a(()=>[...i[3]||(i[3]=[s(" Success ",-1)])]),_:1}),e(r,{label:!1,color:"info"},{default:a(()=>[...i[4]||(i[4]=[s(" Info ",-1)])]),_:1}),e(r,{label:!1,color:"warning"},{default:a(()=>[...i[5]||(i[5]=[s(" Warning ",-1)])]),_:1}),e(r,{label:!1,color:"error"},{default:a(()=>[...i[6]||(i[6]=[s(" Error ",-1)])]),_:1})])}const xi=h(G,[["render",K]]),O={},Q={class:"demo-space-x"};function X(m,i){return o(),d("div",Q,[e(r,{variant:"outlined"},{default:a(()=>[...i[0]||(i[0]=[s(" Default ",-1)])]),_:1}),e(r,{color:"primary",variant:"outlined"},{default:a(()=>[...i[1]||(i[1]=[s(" Primary ",-1)])]),_:1}),e(r,{color:"secondary",variant:"outlined"},{default:a(()=>[...i[2]||(i[2]=[s(" Secondary ",-1)])]),_:1}),e(r,{color:"success",variant:"outlined"},{default:a(()=>[...i[3]||(i[3]=[s(" Success ",-1)])]),_:1}),e(r,{color:"info",variant:"outlined"},{default:a(()=>[...i[4]||(i[4]=[s(" Info ",-1)])]),_:1}),e(r,{color:"warning",variant:"outlined"},{default:a(()=>[...i[5]||(i[5]=[s(" Warning ",-1)])]),_:1}),e(r,{color:"error",variant:"outlined"},{default:a(()=>[...i[6]||(i[6]=[s(" Error ",-1)])]),_:1})])}const Ii=h(O,[["render",X]]),Z={},ii={class:"demo-space-x"};function ei(m,i){return o(),d("div",ii,[e(r,{variant:"elevated"},{default:a(()=>[...i[0]||(i[0]=[s(" Default ",-1)])]),_:1}),e(r,{color:"primary",variant:"elevated"},{default:a(()=>[...i[1]||(i[1]=[s(" Primary ",-1)])]),_:1}),e(r,{color:"secondary",variant:"elevated"},{default:a(()=>[...i[2]||(i[2]=[s(" Secondary ",-1)])]),_:1}),e(r,{color:"success",variant:"elevated"},{default:a(()=>[...i[3]||(i[3]=[s(" Success ",-1)])]),_:1}),e(r,{color:"info",variant:"elevated"},{default:a(()=>[...i[4]||(i[4]=[s(" Info ",-1)])]),_:1}),e(r,{color:"warning",variant:"elevated"},{default:a(()=>[...i[5]||(i[5]=[s(" Warning ",-1)])]),_:1}),e(r,{color:"error",variant:"elevated"},{default:a(()=>[...i[6]||(i[6]=[s(" Error ",-1)])]),_:1})])}const _i=h(Z,[["render",ei]]),ai={},ri={class:"demo-space-x"};function si(m,i){return o(),d("div",ri,[e(r,null,{default:a(()=>[...i[0]||(i[0]=[s(" Default ",-1)])]),_:1}),e(r,{color:"primary"},{default:a(()=>[...i[1]||(i[1]=[s(" Primary ",-1)])]),_:1}),e(r,{color:"secondary"},{default:a(()=>[...i[2]||(i[2]=[s(" Secondary ",-1)])]),_:1}),e(r,{color:"success"},{default:a(()=>[...i[3]||(i[3]=[s(" Success ",-1)])]),_:1}),e(r,{color:"info"},{default:a(()=>[...i[4]||(i[4]=[s(" Info ",-1)])]),_:1}),e(r,{color:"warning"},{default:a(()=>[...i[5]||(i[5]=[s(" Warning ",-1)])]),_:1}),e(r,{color:"error"},{default:a(()=>[...i[6]||(i[6]=[s(" Error ",-1)])]),_:1})])}const ki=h(ai,[["render",si]]),Pi={ts:`<script lang="ts" setup>
const isDefaultChipVisible = ref(true)
const isPrimaryChipVisible = ref(true)
const isSecondaryChipVisible = ref(true)
const isSuccessChipVisible = ref(true)
const isInfoChipVisible = ref(true)
const isWarningChipVisible = ref(true)
const isErrorChipVisible = ref(true)
<\/script>

<template>
  <div class="demo-space-x">
    <VChip
      v-if="isDefaultChipVisible"
      closable
      @click:close="isDefaultChipVisible = !isDefaultChipVisible"
    >
      Default
    </VChip>

    <VChip
      v-if="isPrimaryChipVisible"
      closable
      color="primary"
      @click:close="isPrimaryChipVisible = !isPrimaryChipVisible"
    >
      Primary
    </VChip>

    <VChip
      v-if="isSecondaryChipVisible"
      closable
      color="secondary"
      @click:close="isSecondaryChipVisible = !isSecondaryChipVisible"
    >
      Secondary
    </VChip>

    <VChip
      v-if="isSuccessChipVisible"
      closable
      color="success"
      @click:close="isSuccessChipVisible = !isSuccessChipVisible"
    >
      Success
    </VChip>

    <VChip
      v-if="isInfoChipVisible"
      closable
      color="info"
      @click:close="isInfoChipVisible = !isInfoChipVisible"
    >
      Info
    </VChip>

    <VChip
      v-if="isWarningChipVisible"
      closable
      color="warning"
      @click:close="isWarningChipVisible = !isWarningChipVisible"
    >
      Warning
    </VChip>

    <VChip
      v-if="isErrorChipVisible"
      closable
      color="error"
      @click:close="isErrorChipVisible = !isErrorChipVisible"
    >
      Error
    </VChip>
  </div>
</template>
`,js:`<script setup>
const isDefaultChipVisible = ref(true)
const isPrimaryChipVisible = ref(true)
const isSecondaryChipVisible = ref(true)
const isSuccessChipVisible = ref(true)
const isInfoChipVisible = ref(true)
const isWarningChipVisible = ref(true)
const isErrorChipVisible = ref(true)
<\/script>

<template>
  <div class="demo-space-x">
    <VChip
      v-if="isDefaultChipVisible"
      closable
      @click:close="isDefaultChipVisible = !isDefaultChipVisible"
    >
      Default
    </VChip>

    <VChip
      v-if="isPrimaryChipVisible"
      closable
      color="primary"
      @click:close="isPrimaryChipVisible = !isPrimaryChipVisible"
    >
      Primary
    </VChip>

    <VChip
      v-if="isSecondaryChipVisible"
      closable
      color="secondary"
      @click:close="isSecondaryChipVisible = !isSecondaryChipVisible"
    >
      Secondary
    </VChip>

    <VChip
      v-if="isSuccessChipVisible"
      closable
      color="success"
      @click:close="isSuccessChipVisible = !isSuccessChipVisible"
    >
      Success
    </VChip>

    <VChip
      v-if="isInfoChipVisible"
      closable
      color="info"
      @click:close="isInfoChipVisible = !isInfoChipVisible"
    >
      Info
    </VChip>

    <VChip
      v-if="isWarningChipVisible"
      closable
      color="warning"
      @click:close="isWarningChipVisible = !isWarningChipVisible"
    >
      Warning
    </VChip>

    <VChip
      v-if="isErrorChipVisible"
      closable
      color="error"
      @click:close="isErrorChipVisible = !isErrorChipVisible"
    >
      Error
    </VChip>
  </div>
</template>
`},Di={ts:`<template>
  <div class="demo-space-x">
    <VChip>
      Default
    </VChip>

    <VChip color="primary">
      Primary
    </VChip>

    <VChip color="secondary">
      Secondary
    </VChip>

    <VChip color="success">
      Success
    </VChip>

    <VChip color="info">
      Info
    </VChip>

    <VChip color="warning">
      Warning
    </VChip>

    <VChip color="error">
      Error
    </VChip>
  </div>
</template>
`,js:`<template>
  <div class="demo-space-x">
    <VChip>
      Default
    </VChip>

    <VChip color="primary">
      Primary
    </VChip>

    <VChip color="secondary">
      Secondary
    </VChip>

    <VChip color="success">
      Success
    </VChip>

    <VChip color="info">
      Info
    </VChip>

    <VChip color="warning">
      Warning
    </VChip>

    <VChip color="error">
      Error
    </VChip>
  </div>
</template>
`},Ei={ts:`<template>
  <div class="demo-space-x">
    <VChip variant="elevated">
      Default
    </VChip>

    <VChip
      color="primary"
      variant="elevated"
    >
      Primary
    </VChip>

    <VChip
      color="secondary"
      variant="elevated"
    >
      Secondary
    </VChip>

    <VChip
      color="success"
      variant="elevated"
    >
      Success
    </VChip>

    <VChip
      color="info"
      variant="elevated"
    >
      Info
    </VChip>

    <VChip
      color="warning"
      variant="elevated"
    >
      Warning
    </VChip>

    <VChip
      color="error"
      variant="elevated"
    >
      Error
    </VChip>
  </div>
</template>
`,js:`<template>
  <div class="demo-space-x">
    <VChip variant="elevated">
      Default
    </VChip>

    <VChip
      color="primary"
      variant="elevated"
    >
      Primary
    </VChip>

    <VChip
      color="secondary"
      variant="elevated"
    >
      Secondary
    </VChip>

    <VChip
      color="success"
      variant="elevated"
    >
      Success
    </VChip>

    <VChip
      color="info"
      variant="elevated"
    >
      Info
    </VChip>

    <VChip
      color="warning"
      variant="elevated"
    >
      Warning
    </VChip>

    <VChip
      color="error"
      variant="elevated"
    >
      Error
    </VChip>
  </div>
</template>
`},$i={ts:`<script lang="ts" setup>
const isMenuVisible = ref(false)
<\/script>

<template>
  <VMenu
    v-model="isMenuVisible"
    transition="scale-transition"
  >
    <!-- v-menu activator -->
    <template #activator="{ props }">
      <VChip v-bind="props">
        VueJS
      </VChip>
    </template>

    <!-- v-menu list -->
    <VList>
      <VListItem>
        <VListItemTitle class="mb-2">
          VueJS
        </VListItemTitle>
        <VListItemSubtitle>The Progressive JavaScript Framework</VListItemSubtitle>

        <template #append>
          <VListItemAction class="ms-3">
            <VBtn
              icon
              variant="text"
              size="x-small"
              color="default"
              @click="isMenuVisible = false"
            >
              <VIcon
                size="20"
                icon="tabler-x"
              />
            </VBtn>
          </VListItemAction>
        </template>
      </VListItem>
    </VList>
  </VMenu>
</template>
`,js:`<script setup>
const isMenuVisible = ref(false)
<\/script>

<template>
  <VMenu
    v-model="isMenuVisible"
    transition="scale-transition"
  >
    <!-- v-menu activator -->
    <template #activator="{ props }">
      <VChip v-bind="props">
        VueJS
      </VChip>
    </template>

    <!-- v-menu list -->
    <VList>
      <VListItem>
        <VListItemTitle class="mb-2">
          VueJS
        </VListItemTitle>
        <VListItemSubtitle>The Progressive JavaScript Framework</VListItemSubtitle>

        <template #append>
          <VListItemAction class="ms-3">
            <VBtn
              icon
              variant="text"
              size="x-small"
              color="default"
              @click="isMenuVisible = false"
            >
              <VIcon
                size="20"
                icon="tabler-x"
              />
            </VBtn>
          </VListItemAction>
        </template>
      </VListItem>
    </VList>
  </VMenu>
</template>
`},Wi={ts:`<script lang="ts" setup>
const chips = ref(['Programming', 'Playing games', 'Sleeping'])
const items = ref(['Streaming', 'Eating', 'Programming', 'Playing games', 'Sleeping'])
<\/script>

<template>
  <AppCombobox
    v-model="chips"
    chips
    clearable
    multiple
    closable-chips
    clear-icon="tabler-circle-x"
    :items="items"
    label="Your favorite hobbies"
    prepend-icon="tabler-filter"
  />
</template>
`,js:`<script setup>
const chips = ref([
  'Programming',
  'Playing games',
  'Sleeping',
])

const items = ref([
  'Streaming',
  'Eating',
  'Programming',
  'Playing games',
  'Sleeping',
])
<\/script>

<template>
  <AppCombobox
    v-model="chips"
    chips
    clearable
    multiple
    closable-chips
    clear-icon="tabler-circle-x"
    :items="items"
    label="Your favorite hobbies"
    prepend-icon="tabler-filter"
  />
</template>
`},wi={ts:`<template>
  <div class="demo-space-x">
    <VChip variant="outlined">
      Default
    </VChip>

    <VChip
      color="primary"
      variant="outlined"
    >
      Primary
    </VChip>

    <VChip
      color="secondary"
      variant="outlined"
    >
      Secondary
    </VChip>

    <VChip
      color="success"
      variant="outlined"
    >
      Success
    </VChip>

    <VChip
      color="info"
      variant="outlined"
    >
      Info
    </VChip>

    <VChip
      color="warning"
      variant="outlined"
    >
      Warning
    </VChip>

    <VChip
      color="error"
      variant="outlined"
    >
      Error
    </VChip>
  </div>
</template>
`,js:`<template>
  <div class="demo-space-x">
    <VChip variant="outlined">
      Default
    </VChip>

    <VChip
      color="primary"
      variant="outlined"
    >
      Primary
    </VChip>

    <VChip
      color="secondary"
      variant="outlined"
    >
      Secondary
    </VChip>

    <VChip
      color="success"
      variant="outlined"
    >
      Success
    </VChip>

    <VChip
      color="info"
      variant="outlined"
    >
      Info
    </VChip>

    <VChip
      color="warning"
      variant="outlined"
    >
      Warning
    </VChip>

    <VChip
      color="error"
      variant="outlined"
    >
      Error
    </VChip>
  </div>
</template>
`},Li={ts:`<template>
  <div class="demo-space-x">
    <VChip :label="false">
      Default
    </VChip>

    <VChip
      :label="false"
      color="primary"
    >
      Primary
    </VChip>

    <VChip
      :label="false"
      color="secondary"
    >
      Secondary
    </VChip>

    <VChip
      :label="false"
      color="success"
    >
      Success
    </VChip>

    <VChip
      :label="false"
      color="info"
    >
      Info
    </VChip>

    <VChip
      :label="false"
      color="warning"
    >
      Warning
    </VChip>

    <VChip
      :label="false"
      color="error"
    >
      Error
    </VChip>
  </div>
</template>
`,js:`<template>
  <div class="demo-space-x">
    <VChip :label="false">
      Default
    </VChip>

    <VChip
      :label="false"
      color="primary"
    >
      Primary
    </VChip>

    <VChip
      :label="false"
      color="secondary"
    >
      Secondary
    </VChip>

    <VChip
      :label="false"
      color="success"
    >
      Success
    </VChip>

    <VChip
      :label="false"
      color="info"
    >
      Info
    </VChip>

    <VChip
      :label="false"
      color="warning"
    >
      Warning
    </VChip>

    <VChip
      :label="false"
      color="error"
    >
      Error
    </VChip>
  </div>
</template>
`},zi={ts:`<template>
  <div class="demo-space-x">
    <VChip size="x-small">
      x-small chip
    </VChip>

    <VChip size="small">
      small chip
    </VChip>

    <VChip size="default">
      Default
    </VChip>

    <VChip size="large">
      large chip
    </VChip>

    <VChip size="x-large">
      x-large chip
    </VChip>
  </div>
</template>
`,js:`<template>
  <div class="demo-space-x">
    <VChip size="x-small">
      x-small chip
    </VChip>

    <VChip size="small">
      small chip
    </VChip>

    <VChip size="default">
      Default
    </VChip>

    <VChip size="large">
      large chip
    </VChip>

    <VChip size="x-large">
      x-large chip
    </VChip>
  </div>
</template>
`},Mi={ts:`<script setup lang="ts">
import avatar1 from '@images/avatars/avatar-1.png'
import avatar2 from '@images/avatars/avatar-2.png'
import avatar3 from '@images/avatars/avatar-3.png'
import avatar4 from '@images/avatars/avatar-4.png'
<\/script>

<template>
  <div class="demo-space-x">
    <VChip>
      <VAvatar
        start
        :image="avatar1"
      />
      <span>John Doe</span>
    </VChip>

    <VChip>
      <VAvatar
        start
        :image="avatar2"
      />
      <span>Darcy Nooser</span>
    </VChip>

    <VChip
      pill
      :label="false"
      :prepend-avatar="avatar3"
    >
      <span>Felicia Risker</span>
    </VChip>

    <VChip
      pill
      :label="false"
    >
      <VAvatar
        start
        :image="avatar4"
      />
      <span>Minnie Mostly</span>
    </VChip>
  </div>
</template>
`,js:`<script setup>
import avatar1 from '@images/avatars/avatar-1.png'
import avatar2 from '@images/avatars/avatar-2.png'
import avatar3 from '@images/avatars/avatar-3.png'
import avatar4 from '@images/avatars/avatar-4.png'
<\/script>

<template>
  <div class="demo-space-x">
    <VChip>
      <VAvatar
        start
        :image="avatar1"
      />
      <span>John Doe</span>
    </VChip>

    <VChip>
      <VAvatar
        start
        :image="avatar2"
      />
      <span>Darcy Nooser</span>
    </VChip>

    <VChip
      pill
      :label="false"
      :prepend-avatar="avatar3"
    >
      <span>Felicia Risker</span>
    </VChip>

    <VChip
      pill
      :label="false"
    >
      <VAvatar
        start
        :image="avatar4"
      />
      <span>Minnie Mostly</span>
    </VChip>
  </div>
</template>
`},Ai={ts:`<template>
  <div class="demo-space-x">
    <VChip>
      <VIcon
        start
        icon="tabler-user"
      />
      Account
    </VChip>

    <VChip color="primary">
      <VIcon
        start
        icon="tabler-star"
      />
      Premium
    </VChip>

    <VChip color="secondary">
      <VIcon
        start
        icon="tabler-cake"
      />
      1 Year
    </VChip>

    <VChip color="success">
      <VIcon
        start
        icon="tabler-bell"
      />
      Notification
    </VChip>

    <VChip color="info">
      <VIcon
        start
        icon="tabler-messages"
      />
      Message
    </VChip>

    <VChip color="warning">
      <VIcon
        start
        icon="tabler-alert-triangle"
      />
      Warning
    </VChip>

    <VChip color="error">
      <VIcon
        start
        icon="tabler-alert-circle"
      />
      Error
    </VChip>
  </div>
</template>
`,js:`<template>
  <div class="demo-space-x">
    <VChip>
      <VIcon
        start
        icon="tabler-user"
      />
      Account
    </VChip>

    <VChip color="primary">
      <VIcon
        start
        icon="tabler-star"
      />
      Premium
    </VChip>

    <VChip color="secondary">
      <VIcon
        start
        icon="tabler-cake"
      />
      1 Year
    </VChip>

    <VChip color="success">
      <VIcon
        start
        icon="tabler-bell"
      />
      Notification
    </VChip>

    <VChip color="info">
      <VIcon
        start
        icon="tabler-messages"
      />
      Message
    </VChip>

    <VChip color="warning">
      <VIcon
        start
        icon="tabler-alert-triangle"
      />
      Warning
    </VChip>

    <VChip color="error">
      <VIcon
        start
        icon="tabler-alert-circle"
      />
      Error
    </VChip>
  </div>
</template>
`};export{ki as _,_i as a,Ii as b,Di as c,xi as d,Ei as e,Pi as f,Si as g,yi as h,Mi as i,gi as j,bi as k,Wi as l,hi as m,$i as n,wi as o,vi as p,Li as r,zi as s,Ai as w};
