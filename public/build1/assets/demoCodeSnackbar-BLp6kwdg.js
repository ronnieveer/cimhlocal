import{r as V,o as v,c as B,b as t,f as n,s as r,aj as b,b2 as k,l as u,bl as m,a0 as f,F as x}from"./main-B_pb99zg.js";const w={class:"demo-space-x"},$={__name:"DemoSnackbarTransition",setup(I){const i=V(!1),d=V(!1),a=V(!1);return(o,s)=>(v(),B("div",w,[t(b,{onClick:s[0]||(s[0]=p=>i.value=!0)},{default:n(()=>[...s[6]||(s[6]=[r(" fade snackbar ",-1)])]),_:1}),t(m,{modelValue:u(i),"onUpdate:modelValue":s[1]||(s[1]=p=>k(i)?i.value=p:null),transition:"fade-transition",location:"top start"},{default:n(()=>[...s[7]||(s[7]=[r(" I'm a fade transition snackbar. ",-1)])]),_:1},8,["modelValue"]),t(b,{onClick:s[2]||(s[2]=p=>d.value=!0)},{default:n(()=>[...s[8]||(s[8]=[r(" Scale snackbar ",-1)])]),_:1}),t(m,{modelValue:u(d),"onUpdate:modelValue":s[3]||(s[3]=p=>k(d)?d.value=p:null),transition:"scale-transition",location:"bottom end"},{default:n(()=>[...s[9]||(s[9]=[r(" I'm a scale transition snackbar. ",-1)])]),_:1},8,["modelValue"]),t(b,{onClick:s[4]||(s[4]=p=>a.value=!0)},{default:n(()=>[...s[10]||(s[10]=[r(" scroll y reverse ",-1)])]),_:1}),t(m,{modelValue:u(a),"onUpdate:modelValue":s[5]||(s[5]=p=>k(a)?a.value=p:null),transition:"scroll-y-reverse-transition",location:"top end"},{default:n(()=>[...s[11]||(s[11]=[r(" I'm a scroll y reverse transition snackbar. ",-1)])]),_:1},8,["modelValue"])]))}},T={class:"demo-space-x"},U={__name:"DemoSnackbarVariants",setup(I){const i=V(!1),d=V(!1),a=V(!1),o=V(!1),s=V(!1);return(p,l)=>(v(),B("div",T,[t(b,{onClick:l[0]||(l[0]=S=>i.value=!0)},{default:n(()=>[...l[10]||(l[10]=[r(" Default ",-1)])]),_:1}),t(m,{modelValue:u(i),"onUpdate:modelValue":l[1]||(l[1]=S=>k(i)?i.value=S:null),location:"top start"},{default:n(()=>[...l[11]||(l[11]=[r(" Jelly chocolate bar candy canes apple pie. ",-1)])]),_:1},8,["modelValue"]),t(b,{onClick:l[2]||(l[2]=S=>d.value=!0)},{default:n(()=>[...l[12]||(l[12]=[r(" tonal ",-1)])]),_:1}),t(m,{modelValue:u(d),"onUpdate:modelValue":l[3]||(l[3]=S=>k(d)?d.value=S:null),location:"top end",variant:"tonal"},{default:n(()=>[...l[13]||(l[13]=[r(" Ice cream cake candy canes. ",-1)])]),_:1},8,["modelValue"]),t(b,{onClick:l[4]||(l[4]=S=>a.value=!0)},{default:n(()=>[...l[14]||(l[14]=[r(" Text ",-1)])]),_:1}),t(m,{modelValue:u(a),"onUpdate:modelValue":l[5]||(l[5]=S=>k(a)?a.value=S:null),location:"end center",variant:"text"},{default:n(()=>[...l[15]||(l[15]=[r(" Pie icing biscuit soufflé liquorice topping. ",-1)])]),_:1},8,["modelValue"]),t(b,{onClick:l[6]||(l[6]=S=>o.value=!0)},{default:n(()=>[...l[16]||(l[16]=[r(" Outlined ",-1)])]),_:1}),t(m,{modelValue:u(o),"onUpdate:modelValue":l[7]||(l[7]=S=>k(o)?o.value=S:null),location:"bottom end",variant:"outlined",color:"error"},{default:n(()=>[...l[17]||(l[17]=[r(" Oat cake caramels sesame snaps candy. ",-1)])]),_:1},8,["modelValue"]),t(b,{onClick:l[8]||(l[8]=S=>s.value=!0)},{default:n(()=>[...l[18]||(l[18]=[r(" Flat ",-1)])]),_:1}),t(m,{modelValue:u(s),"onUpdate:modelValue":l[9]||(l[9]=S=>k(s)?s.value=S:null),location:"bottom start",variant:"flat",color:"error"},{default:n(()=>[...l[19]||(l[19]=[r(" Oat cake caramels sesame snaps candy. ",-1)])]),_:1},8,["modelValue"])]))}},C={class:"demo-space-x"},D={__name:"DemoSnackbarPosition",setup(I){const i=V(!1),d=V(!1),a=V(!1),o=V(!1),s=V(!1),p=V(!1),l=V(!1),S=V(!1),g=V(!1);return(y,e)=>(v(),B("div",C,[t(b,{icon:"",variant:"text",onClick:e[0]||(e[0]=c=>d.value=!0)},{default:n(()=>[t(f,{icon:"tabler-arrow-up"})]),_:1}),t(m,{modelValue:u(d),"onUpdate:modelValue":e[1]||(e[1]=c=>k(d)?d.value=c:null),location:"top"},{default:n(()=>[...e[18]||(e[18]=[r(" I'm a top snackbar. ",-1)])]),_:1},8,["modelValue"]),t(b,{icon:"",variant:"text",onClick:e[2]||(e[2]=c=>a.value=!0)},{default:n(()=>[t(f,{icon:"tabler-arrow-up-right"})]),_:1}),t(m,{modelValue:u(a),"onUpdate:modelValue":e[3]||(e[3]=c=>k(a)?a.value=c:null),location:"top end"},{default:n(()=>[...e[19]||(e[19]=[r(" I'm a top right snackbar. ",-1)])]),_:1},8,["modelValue"]),t(b,{icon:"",variant:"text",onClick:e[4]||(e[4]=c=>l.value=!0)},{default:n(()=>[t(f,{icon:"tabler-arrow-right"})]),_:1}),t(m,{modelValue:u(l),"onUpdate:modelValue":e[5]||(e[5]=c=>k(l)?l.value=c:null),location:"end center"},{default:n(()=>[...e[20]||(e[20]=[r(" I'm a center end snackbar. ",-1)])]),_:1},8,["modelValue"]),t(b,{icon:"",variant:"text",onClick:e[6]||(e[6]=c=>o.value=!0)},{default:n(()=>[t(f,{icon:"tabler-arrow-down-right"})]),_:1}),t(m,{modelValue:u(o),"onUpdate:modelValue":e[7]||(e[7]=c=>k(o)?o.value=c:null),location:"bottom end"},{default:n(()=>[...e[21]||(e[21]=[r(" I'm a bottom end snackbar. ",-1)])]),_:1},8,["modelValue"]),t(b,{icon:"",variant:"text",onClick:e[8]||(e[8]=c=>s.value=!0)},{default:n(()=>[t(f,{icon:"tabler-arrow-down"})]),_:1}),t(m,{modelValue:u(s),"onUpdate:modelValue":e[9]||(e[9]=c=>k(s)?s.value=c:null)},{default:n(()=>[...e[22]||(e[22]=[r(" I'm a bottom snackbar. ",-1)])]),_:1},8,["modelValue"]),t(b,{icon:"",variant:"text",onClick:e[10]||(e[10]=c=>p.value=!0)},{default:n(()=>[t(f,{icon:"tabler-arrow-down-left"})]),_:1}),t(m,{modelValue:u(p),"onUpdate:modelValue":e[11]||(e[11]=c=>k(p)?p.value=c:null),location:"bottom start"},{default:n(()=>[...e[23]||(e[23]=[r(" I'm a bottom start snackbar. ",-1)])]),_:1},8,["modelValue"]),t(b,{icon:"",variant:"text",onClick:e[12]||(e[12]=c=>S.value=!0)},{default:n(()=>[t(f,{icon:"tabler-arrow-left"})]),_:1}),t(m,{modelValue:u(S),"onUpdate:modelValue":e[13]||(e[13]=c=>k(S)?S.value=c:null),location:"start center"},{default:n(()=>[...e[24]||(e[24]=[r(" I'm a center start snackbar. ",-1)])]),_:1},8,["modelValue"]),t(b,{icon:"",variant:"text",onClick:e[14]||(e[14]=c=>i.value=!0)},{default:n(()=>[t(f,{icon:"tabler-arrow-up-left"})]),_:1}),t(m,{modelValue:u(i),"onUpdate:modelValue":e[15]||(e[15]=c=>k(i)?i.value=c:null),location:"top start"},{default:n(()=>[...e[25]||(e[25]=[r(" I'm a top start snackbar. ",-1)])]),_:1},8,["modelValue"]),t(b,{icon:"",variant:"text",onClick:e[16]||(e[16]=c=>g.value=!0)},{default:n(()=>[t(f,{icon:"tabler-arrows-minimize"})]),_:1}),t(m,{modelValue:u(g),"onUpdate:modelValue":e[17]||(e[17]=c=>k(g)?g.value=c:null),location:"center"},{default:n(()=>[...e[26]||(e[26]=[r(" I'm a center snackbar. ",-1)])]),_:1},8,["modelValue"])]))}},E={__name:"DemoSnackbarVertical",setup(I){const i=V(!1);return(d,a)=>(v(),B(x,null,[t(b,{onClick:a[0]||(a[0]=o=>i.value=!0)},{default:n(()=>[...a[4]||(a[4]=[r(" Open Snackbar ",-1)])]),_:1}),t(m,{modelValue:u(i),"onUpdate:modelValue":a[3]||(a[3]=o=>k(i)?i.value=o:null),vertical:""},{actions:n(()=>[t(b,{color:"success",onClick:a[1]||(a[1]=o=>i.value=!1)},{default:n(()=>[...a[5]||(a[5]=[r(" Undo ",-1)])]),_:1}),t(b,{color:"error",onClick:a[2]||(a[2]=o=>i.value=!1)},{default:n(()=>[...a[6]||(a[6]=[r(" Close ",-1)])]),_:1})]),default:n(()=>[a[7]||(a[7]=r(" Sugar plum chocolate bar halvah sesame snaps apple pie donut croissant marshmallow. Sweet roll donut gummies sesame snaps icing bear claw tiramisu cotton candy. ",-1))]),_:1},8,["modelValue"])],64))}},F={__name:"DemoSnackbarTimeout",setup(I){const i=V(!1);return(d,a)=>(v(),B(x,null,[t(b,{onClick:a[0]||(a[0]=o=>i.value=!0)},{default:n(()=>[...a[2]||(a[2]=[r(" Open Snackbar ",-1)])]),_:1}),t(m,{modelValue:u(i),"onUpdate:modelValue":a[1]||(a[1]=o=>k(i)?i.value=o:null),timeout:2e3},{default:n(()=>[...a[3]||(a[3]=[r(" My timeout is set to 2000. ",-1)])]),_:1},8,["modelValue"])],64))}},j={__name:"DemoSnackbarMultiLine",setup(I){const i=V(!1);return(d,a)=>(v(),B(x,null,[t(b,{onClick:a[0]||(a[0]=o=>i.value=!0)},{default:n(()=>[...a[3]||(a[3]=[r(" Open Snackbar ",-1)])]),_:1}),t(m,{modelValue:u(i),"onUpdate:modelValue":a[2]||(a[2]=o=>k(i)?i.value=o:null),"multi-line":""},{actions:n(()=>[t(b,{color:"error",onClick:a[1]||(a[1]=o=>i.value=!1)},{default:n(()=>[...a[4]||(a[4]=[r(" Close ",-1)])]),_:1})]),default:n(()=>[a[5]||(a[5]=r(" I am a multi-line snackbar. I can have more than one line. This is another line that is quite long. ",-1))]),_:1},8,["modelValue"])],64))}},R={__name:"DemoSnackbarWithAction",setup(I){const i=V(!1);return(d,a)=>(v(),B(x,null,[t(b,{onClick:a[0]||(a[0]=o=>i.value=!0)},{default:n(()=>[...a[3]||(a[3]=[r(" Open Snackbar ",-1)])]),_:1}),t(m,{modelValue:u(i),"onUpdate:modelValue":a[2]||(a[2]=o=>k(i)?i.value=o:null)},{actions:n(()=>[t(b,{color:"error",onClick:a[1]||(a[1]=o=>i.value=!1)},{default:n(()=>[...a[4]||(a[4]=[r(" Close ",-1)])]),_:1})]),default:n(()=>[a[5]||(a[5]=r(" Hello, I'm a snackbar with actions. ",-1))]),_:1},8,["modelValue"])],64))}},q={__name:"DemoSnackbarBasic",setup(I){const i=V(!1);return(d,a)=>(v(),B(x,null,[t(b,{onClick:a[0]||(a[0]=o=>i.value=!0)},{default:n(()=>[...a[2]||(a[2]=[r(" Open Snackbar ",-1)])]),_:1}),t(m,{modelValue:u(i),"onUpdate:modelValue":a[1]||(a[1]=o=>k(i)?i.value=o:null)},{default:n(()=>[...a[3]||(a[3]=[r(" Hello, I'm a snackbar ",-1)])]),_:1},8,["modelValue"])],64))}},H={ts:`<script lang="ts" setup>
const isSnackbarVisible = ref(false)
<\/script>

<template>
  <VBtn @click="isSnackbarVisible = true">
    Open Snackbar
  </VBtn>

  <!-- SnackBar -->
  <VSnackbar v-model="isSnackbarVisible">
    Hello, I'm a snackbar
  </VSnackbar>
</template>
`,js:`<script setup>
const isSnackbarVisible = ref(false)
<\/script>

<template>
  <VBtn @click="isSnackbarVisible = true">
    Open Snackbar
  </VBtn>

  <!-- SnackBar -->
  <VSnackbar v-model="isSnackbarVisible">
    Hello, I'm a snackbar
  </VSnackbar>
</template>
`},M={ts:`<script lang="ts" setup>
const isSnackbarVisible = ref(false)
<\/script>

<template>
  <VBtn @click="isSnackbarVisible = true">
    Open Snackbar
  </VBtn>

  <!-- Snackbar -->
  <VSnackbar
    v-model="isSnackbarVisible"
    multi-line
  >
    I am a multi-line snackbar. I can have more than one line. This is another line that is quite long.

    <template #actions>
      <VBtn
        color="error"
        @click="isSnackbarVisible = false"
      >
        Close
      </VBtn>
    </template>
  </VSnackbar>
</template>
`,js:`<script setup>
const isSnackbarVisible = ref(false)
<\/script>

<template>
  <VBtn @click="isSnackbarVisible = true">
    Open Snackbar
  </VBtn>

  <!-- Snackbar -->
  <VSnackbar
    v-model="isSnackbarVisible"
    multi-line
  >
    I am a multi-line snackbar. I can have more than one line. This is another line that is quite long.

    <template #actions>
      <VBtn
        color="error"
        @click="isSnackbarVisible = false"
      >
        Close
      </VBtn>
    </template>
  </VSnackbar>
</template>
`},P={ts:`<script lang="ts" setup>
const isSnackbarTopStartVisible = ref(false)
const isSnackbarTopVisible = ref(false)
const isSnackbarTopEndVisible = ref(false)
const isSnackbarBottomEndVisible = ref(false)
const isSnackbarBottomVisible = ref(false)
const isSnackbarBottomStartVisible = ref(false)
const isSnackbarEndVisible = ref(false)
const isSnackbarStartVisible = ref(false)
const isSnackbarCenteredVisible = ref(false)
<\/script>

<template>
  <div class="demo-space-x">
    <!-- top  -->
    <VBtn
      icon
      variant="text"
      @click="isSnackbarTopVisible = true"
    >
      <VIcon icon="tabler-arrow-up" />
    </VBtn>

    <VSnackbar
      v-model="isSnackbarTopVisible"
      location="top"
    >
      I'm a top snackbar.
    </VSnackbar>

    <!-- top end -->
    <VBtn
      icon
      variant="text"
      @click="isSnackbarTopEndVisible = true"
    >
      <VIcon icon="tabler-arrow-up-right" />
    </VBtn>

    <VSnackbar
      v-model="isSnackbarTopEndVisible"
      location="top end"
    >
      I'm a top right snackbar.
    </VSnackbar>

    <!-- center end -->
    <VBtn
      icon
      variant="text"
      @click="isSnackbarEndVisible = true"
    >
      <VIcon icon="tabler-arrow-right" />
    </VBtn>

    <VSnackbar
      v-model="isSnackbarEndVisible"
      location="end center"
    >
      I'm a center end snackbar.
    </VSnackbar>

    <!-- bottom end -->
    <VBtn
      icon
      variant="text"
      @click="isSnackbarBottomEndVisible = true"
    >
      <VIcon icon="tabler-arrow-down-right" />
    </VBtn>

    <VSnackbar
      v-model="isSnackbarBottomEndVisible"
      location="bottom end"
    >
      I'm a bottom end snackbar.
    </VSnackbar>

    <!-- bottom -->
    <VBtn
      icon
      variant="text"
      @click="isSnackbarBottomVisible = true"
    >
      <VIcon icon="tabler-arrow-down" />
    </VBtn>

    <VSnackbar v-model="isSnackbarBottomVisible">
      I'm a bottom snackbar.
    </VSnackbar>

    <!-- bottom start -->
    <VBtn
      icon
      variant="text"
      @click="isSnackbarBottomStartVisible = true"
    >
      <VIcon icon="tabler-arrow-down-left" />
    </VBtn>

    <VSnackbar
      v-model="isSnackbarBottomStartVisible"
      location="bottom start"
    >
      I'm a bottom start snackbar.
    </VSnackbar>

    <!-- center start -->
    <VBtn
      icon
      variant="text"
      @click="isSnackbarStartVisible = true"
    >
      <VIcon icon="tabler-arrow-left" />
    </VBtn>

    <VSnackbar
      v-model="isSnackbarStartVisible"
      location="start center"
    >
      I'm a center start snackbar.
    </VSnackbar>

    <!-- top start -->
    <VBtn
      icon
      variant="text"
      @click="isSnackbarTopStartVisible = true"
    >
      <VIcon icon="tabler-arrow-up-left" />
    </VBtn>

    <VSnackbar
      v-model="isSnackbarTopStartVisible"
      location="top start"
    >
      I'm a top start snackbar.
    </VSnackbar>

    <!-- center -->
    <VBtn
      icon
      variant="text"
      @click="isSnackbarCenteredVisible = true"
    >
      <VIcon icon="tabler-arrows-minimize" />
    </VBtn>

    <VSnackbar
      v-model="isSnackbarCenteredVisible"
      location="center"
    >
      I'm a center snackbar.
    </VSnackbar>
  </div>
</template>
`,js:`<script setup>
const isSnackbarTopStartVisible = ref(false)
const isSnackbarTopVisible = ref(false)
const isSnackbarTopEndVisible = ref(false)
const isSnackbarBottomEndVisible = ref(false)
const isSnackbarBottomVisible = ref(false)
const isSnackbarBottomStartVisible = ref(false)
const isSnackbarEndVisible = ref(false)
const isSnackbarStartVisible = ref(false)
const isSnackbarCenteredVisible = ref(false)
<\/script>

<template>
  <div class="demo-space-x">
    <!-- top  -->
    <VBtn
      icon
      variant="text"
      @click="isSnackbarTopVisible = true"
    >
      <VIcon icon="tabler-arrow-up" />
    </VBtn>

    <VSnackbar
      v-model="isSnackbarTopVisible"
      location="top"
    >
      I'm a top snackbar.
    </VSnackbar>

    <!-- top end -->
    <VBtn
      icon
      variant="text"
      @click="isSnackbarTopEndVisible = true"
    >
      <VIcon icon="tabler-arrow-up-right" />
    </VBtn>

    <VSnackbar
      v-model="isSnackbarTopEndVisible"
      location="top end"
    >
      I'm a top right snackbar.
    </VSnackbar>

    <!-- center end -->
    <VBtn
      icon
      variant="text"
      @click="isSnackbarEndVisible = true"
    >
      <VIcon icon="tabler-arrow-right" />
    </VBtn>

    <VSnackbar
      v-model="isSnackbarEndVisible"
      location="end center"
    >
      I'm a center end snackbar.
    </VSnackbar>

    <!-- bottom end -->
    <VBtn
      icon
      variant="text"
      @click="isSnackbarBottomEndVisible = true"
    >
      <VIcon icon="tabler-arrow-down-right" />
    </VBtn>

    <VSnackbar
      v-model="isSnackbarBottomEndVisible"
      location="bottom end"
    >
      I'm a bottom end snackbar.
    </VSnackbar>

    <!-- bottom -->
    <VBtn
      icon
      variant="text"
      @click="isSnackbarBottomVisible = true"
    >
      <VIcon icon="tabler-arrow-down" />
    </VBtn>

    <VSnackbar v-model="isSnackbarBottomVisible">
      I'm a bottom snackbar.
    </VSnackbar>

    <!-- bottom start -->
    <VBtn
      icon
      variant="text"
      @click="isSnackbarBottomStartVisible = true"
    >
      <VIcon icon="tabler-arrow-down-left" />
    </VBtn>

    <VSnackbar
      v-model="isSnackbarBottomStartVisible"
      location="bottom start"
    >
      I'm a bottom start snackbar.
    </VSnackbar>

    <!-- center start -->
    <VBtn
      icon
      variant="text"
      @click="isSnackbarStartVisible = true"
    >
      <VIcon icon="tabler-arrow-left" />
    </VBtn>

    <VSnackbar
      v-model="isSnackbarStartVisible"
      location="start center"
    >
      I'm a center start snackbar.
    </VSnackbar>

    <!-- top start -->
    <VBtn
      icon
      variant="text"
      @click="isSnackbarTopStartVisible = true"
    >
      <VIcon icon="tabler-arrow-up-left" />
    </VBtn>

    <VSnackbar
      v-model="isSnackbarTopStartVisible"
      location="top start"
    >
      I'm a top start snackbar.
    </VSnackbar>

    <!-- center -->
    <VBtn
      icon
      variant="text"
      @click="isSnackbarCenteredVisible = true"
    >
      <VIcon icon="tabler-arrows-minimize" />
    </VBtn>

    <VSnackbar
      v-model="isSnackbarCenteredVisible"
      location="center"
    >
      I'm a center snackbar.
    </VSnackbar>
  </div>
</template>
`},z={ts:`<script lang="ts" setup>
const isSnackbarVisible = ref(false)
<\/script>

<template>
  <VBtn @click="isSnackbarVisible = true">
    Open Snackbar
  </VBtn>

  <!-- Snackbar -->
  <VSnackbar
    v-model="isSnackbarVisible"
    :timeout="2000"
  >
    My timeout is set to 2000.
  </VSnackbar>
</template>
`,js:`<script setup>
const isSnackbarVisible = ref(false)
<\/script>

<template>
  <VBtn @click="isSnackbarVisible = true">
    Open Snackbar
  </VBtn>

  <!-- Snackbar -->
  <VSnackbar
    v-model="isSnackbarVisible"
    :timeout="2000"
  >
    My timeout is set to 2000.
  </VSnackbar>
</template>
`},J={ts:`<script lang="ts" setup>
const isSnackbarFadeVisible = ref(false)
const isSnackbarScaleVisible = ref(false)
const isSnackbarScrollReverseVisible = ref(false)
<\/script>

<template>
  <div class="demo-space-x">
    <!-- fade -->
    <VBtn @click="isSnackbarFadeVisible = true">
      fade snackbar
    </VBtn>

    <VSnackbar
      v-model="isSnackbarFadeVisible"
      transition="fade-transition"
      location="top start"
    >
      I'm a fade transition snackbar.
    </VSnackbar>

    <!-- scale -->
    <VBtn @click="isSnackbarScaleVisible = true">
      Scale snackbar
    </VBtn>

    <VSnackbar
      v-model="isSnackbarScaleVisible"
      transition="scale-transition"
      location="bottom end"
    >
      I'm a scale transition snackbar.
    </VSnackbar>

    <!-- scroll y reverse -->
    <VBtn @click="isSnackbarScrollReverseVisible = true">
      scroll y reverse
    </VBtn>

    <VSnackbar
      v-model="isSnackbarScrollReverseVisible"
      transition="scroll-y-reverse-transition"
      location="top end"
    >
      I'm a scroll y reverse transition snackbar.
    </VSnackbar>
  </div>
</template>
`,js:`<script setup>
const isSnackbarFadeVisible = ref(false)
const isSnackbarScaleVisible = ref(false)
const isSnackbarScrollReverseVisible = ref(false)
<\/script>

<template>
  <div class="demo-space-x">
    <!-- fade -->
    <VBtn @click="isSnackbarFadeVisible = true">
      fade snackbar
    </VBtn>

    <VSnackbar
      v-model="isSnackbarFadeVisible"
      transition="fade-transition"
      location="top start"
    >
      I'm a fade transition snackbar.
    </VSnackbar>

    <!-- scale -->
    <VBtn @click="isSnackbarScaleVisible = true">
      Scale snackbar
    </VBtn>

    <VSnackbar
      v-model="isSnackbarScaleVisible"
      transition="scale-transition"
      location="bottom end"
    >
      I'm a scale transition snackbar.
    </VSnackbar>

    <!-- scroll y reverse -->
    <VBtn @click="isSnackbarScrollReverseVisible = true">
      scroll y reverse
    </VBtn>

    <VSnackbar
      v-model="isSnackbarScrollReverseVisible"
      transition="scroll-y-reverse-transition"
      location="top end"
    >
      I'm a scroll y reverse transition snackbar.
    </VSnackbar>
  </div>
</template>
`},A={ts:`<script lang="ts" setup>
const isDefaultSnackbarVisible = ref(false)
const isTonalSnackbarVisible = ref(false)
const isTextSnackbarVisible = ref(false)
const isOutlinedSnackbarVisible = ref(false)
const isFlatSnackbarVisible = ref(false)
<\/script>

<template>
  <div class="demo-space-x">
    <!-- Default toggle btn -->
    <VBtn @click="isDefaultSnackbarVisible = true">
      Default
    </VBtn>

    <!-- Default snackbar -->
    <VSnackbar
      v-model="isDefaultSnackbarVisible"
      location="top start"
    >
      Jelly chocolate bar candy canes apple pie.
    </VSnackbar>

    <!-- tonal toggle btn -->
    <VBtn @click="isTonalSnackbarVisible = true">
      tonal
    </VBtn>

    <!-- tonal snackbar -->
    <VSnackbar
      v-model="isTonalSnackbarVisible"
      location="top end"
      variant="tonal"
    >
      Ice cream cake candy canes.
    </VSnackbar>

    <!-- Text toggle btn -->
    <VBtn @click="isTextSnackbarVisible = true">
      Text
    </VBtn>

    <!-- Text snackbar -->
    <VSnackbar
      v-model="isTextSnackbarVisible"
      location="end center"
      variant="text"
    >
      Pie icing biscuit soufflé liquorice topping.
    </VSnackbar>

    <!-- Outline toggle btn -->
    <VBtn @click="isOutlinedSnackbarVisible = true">
      Outlined
    </VBtn>

    <!-- Outline snackbar -->
    <VSnackbar
      v-model="isOutlinedSnackbarVisible"
      location="bottom end"
      variant="outlined"
      color="error"
    >
      Oat cake caramels sesame snaps candy.
    </VSnackbar>

    <!-- flat toggle btn -->
    <VBtn @click="isFlatSnackbarVisible = true">
      Flat
    </VBtn>

    <!-- flat snackbar -->
    <VSnackbar
      v-model="isFlatSnackbarVisible"
      location="bottom start"
      variant="flat"
      color="error"
    >
      Oat cake caramels sesame snaps candy.
    </VSnackbar>
  </div>
</template>
`,js:`<script setup>
const isDefaultSnackbarVisible = ref(false)
const isTonalSnackbarVisible = ref(false)
const isTextSnackbarVisible = ref(false)
const isOutlinedSnackbarVisible = ref(false)
const isFlatSnackbarVisible = ref(false)
<\/script>

<template>
  <div class="demo-space-x">
    <!-- Default toggle btn -->
    <VBtn @click="isDefaultSnackbarVisible = true">
      Default
    </VBtn>

    <!-- Default snackbar -->
    <VSnackbar
      v-model="isDefaultSnackbarVisible"
      location="top start"
    >
      Jelly chocolate bar candy canes apple pie.
    </VSnackbar>

    <!-- tonal toggle btn -->
    <VBtn @click="isTonalSnackbarVisible = true">
      tonal
    </VBtn>

    <!-- tonal snackbar -->
    <VSnackbar
      v-model="isTonalSnackbarVisible"
      location="top end"
      variant="tonal"
    >
      Ice cream cake candy canes.
    </VSnackbar>

    <!-- Text toggle btn -->
    <VBtn @click="isTextSnackbarVisible = true">
      Text
    </VBtn>

    <!-- Text snackbar -->
    <VSnackbar
      v-model="isTextSnackbarVisible"
      location="end center"
      variant="text"
    >
      Pie icing biscuit soufflé liquorice topping.
    </VSnackbar>

    <!-- Outline toggle btn -->
    <VBtn @click="isOutlinedSnackbarVisible = true">
      Outlined
    </VBtn>

    <!-- Outline snackbar -->
    <VSnackbar
      v-model="isOutlinedSnackbarVisible"
      location="bottom end"
      variant="outlined"
      color="error"
    >
      Oat cake caramels sesame snaps candy.
    </VSnackbar>

    <!-- flat toggle btn -->
    <VBtn @click="isFlatSnackbarVisible = true">
      Flat
    </VBtn>

    <!-- flat snackbar -->
    <VSnackbar
      v-model="isFlatSnackbarVisible"
      location="bottom start"
      variant="flat"
      color="error"
    >
      Oat cake caramels sesame snaps candy.
    </VSnackbar>
  </div>
</template>
`},L={ts:`<script lang="ts" setup>
const isSnackbarVisible = ref(false)
<\/script>

<template>
  <VBtn @click="isSnackbarVisible = true">
    Open Snackbar
  </VBtn>

  <VSnackbar
    v-model="isSnackbarVisible"
    vertical
  >
    Sugar plum chocolate bar halvah sesame snaps apple pie donut croissant marshmallow. Sweet roll donut gummies sesame snaps icing bear claw tiramisu cotton candy.

    <template #actions>
      <VBtn
        color="success"
        @click="isSnackbarVisible = false"
      >
        Undo
      </VBtn>

      <VBtn
        color="error"
        @click="isSnackbarVisible = false"
      >
        Close
      </VBtn>
    </template>
  </VSnackbar>
</template>
`,js:`<script setup>
const isSnackbarVisible = ref(false)
<\/script>

<template>
  <VBtn @click="isSnackbarVisible = true">
    Open Snackbar
  </VBtn>

  <VSnackbar
    v-model="isSnackbarVisible"
    vertical
  >
    Sugar plum chocolate bar halvah sesame snaps apple pie donut croissant marshmallow. Sweet roll donut gummies sesame snaps icing bear claw tiramisu cotton candy.

    <template #actions>
      <VBtn
        color="success"
        @click="isSnackbarVisible = false"
      >
        Undo
      </VBtn>

      <VBtn
        color="error"
        @click="isSnackbarVisible = false"
      >
        Close
      </VBtn>
    </template>
  </VSnackbar>
</template>
`},N={ts:`<script lang="ts" setup>
const isSnackbarVisibility = ref(false)
<\/script>

<template>
  <VBtn @click="isSnackbarVisibility = true">
    Open Snackbar
  </VBtn>

  <!-- Snackbar -->
  <VSnackbar v-model="isSnackbarVisibility">
    Hello, I'm a snackbar with actions.

    <template #actions>
      <VBtn
        color="error"
        @click="isSnackbarVisibility = false"
      >
        Close
      </VBtn>
    </template>
  </VSnackbar>
</template>
`,js:`<script setup>
const isSnackbarVisibility = ref(false)
<\/script>

<template>
  <VBtn @click="isSnackbarVisibility = true">
    Open Snackbar
  </VBtn>

  <!-- Snackbar -->
  <VSnackbar v-model="isSnackbarVisibility">
    Hello, I'm a snackbar with actions.

    <template #actions>
      <VBtn
        color="error"
        @click="isSnackbarVisibility = false"
      >
        Close
      </VBtn>
    </template>
  </VSnackbar>
</template>
`};export{q as _,R as a,H as b,j as c,F as d,E as e,D as f,A as g,U as h,J as i,$ as j,M as m,P as p,z as t,L as v,N as w};
