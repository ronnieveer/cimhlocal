import{_ as S}from"./_plugin-vue_export-helper-DlAUqK2U.js";import{r as p,Z as g,o as V,c as k,e as u,t as R,l as a,b as t,f as r,g as b,I as T,x as $,cr as U,a0 as D,aj as w,b2 as d,aq as m,F as j,dD as A,s as F}from"./main-B_pb99zg.js";import{V as B}from"./VAvatar-BLpEUe8w.js";import{a as c,V as f}from"./VRow-DOOIph9Z.js";import{V as y}from"./VTextField-ILW_V3Ne.js";import{_ as P}from"./AppTextField-C406wPKW.js";const M={class:"d-flex justify-space-between ma-4"},I=["textContent"],h=40,z=218,L={__name:"DemoSliderAppendAndPrepend",setup(v){const l=p(40),o=p(!1),s=g(()=>l.value<100?"primary":l.value<125?"success":l.value<140?"info":l.value<175?"warning":"error"),n=g(()=>`${60/l.value}s`),e=()=>{l.value>h&&(l.value-=1)},i=()=>{l.value<z&&(l.value+=1)};return(C,x)=>(V(),k(j,null,[u("div",M,[u("div",null,[u("span",{class:"text-6xl font-weight-light",textContent:R(a(l))},null,8,I),x[2]||(x[2]=u("span",{class:"subheading font-weight-light me-1"},"BPM",-1)),t(U,null,{default:r(()=>[a(o)?(V(),b(B,{key:0,color:a(s),style:T({animationDuration:a(n)}),class:"mb-1 v-avatar--metronome",size:"12"},null,8,["color","style"])):$("",!0)]),_:1})]),u("div",null,[t(w,{color:a(s),icon:"",elevation:"0",onClick:x[0]||(x[0]=_=>o.value=!a(o))},{default:r(()=>[t(D,{size:"large",icon:a(o)?"tabler-pause":"tabler-play"},null,8,["icon"])]),_:1},8,["color"])])]),t(m,{modelValue:a(l),"onUpdate:modelValue":x[1]||(x[1]=_=>d(l)?l.value=_:null),color:a(s),step:1,min:h,max:z,"track-color":"secondary"},{prepend:r(()=>[t(w,{size:"small",variant:"text",icon:"tabler-minus",color:a(s),onClick:e},null,8,["color"])]),append:r(()=>[t(w,{size:"small",variant:"text",icon:"tabler-plus",color:a(s),onClick:i},null,8,["color"])]),_:1},8,["modelValue","color"])],64))}},le=S(L,[["__scopeId","data-v-9edccfc3"]]),O={class:"d-flex justify-space-between"},E={class:"d-flex justify-space-between"},N={class:"d-flex justify-space-between"},te={__name:"DemoSliderAppendTextField",setup(v){const l=p(161),o=p(105),s=p(225);return(n,e)=>(V(),k(j,null,[t(A,{style:T({background:`rgb(${a(l)}, ${a(o)}, ${a(s)})`}),height:"150px"},null,8,["style"]),t(f,{class:"mt-5"},{default:r(()=>[t(c,{cols:"12"},{default:r(()=>[u("div",O,[t(m,{modelValue:a(l),"onUpdate:modelValue":e[0]||(e[0]=i=>d(l)?l.value=i:null),max:255,step:1,"prepend-icon":"tabler-letter-r"},null,8,["modelValue"]),t(y,{modelValue:a(l),"onUpdate:modelValue":e[1]||(e[1]=i=>d(l)?l.value=i:null),type:"number",placeholder:"10",max:255,style:{"max-inline-size":"5rem"}},null,8,["modelValue"])])]),_:1}),t(c,{cols:"12"},{default:r(()=>[u("div",E,[t(m,{modelValue:a(o),"onUpdate:modelValue":e[2]||(e[2]=i=>d(o)?o.value=i:null),max:255,step:1,"prepend-icon":"tabler-letter-g"},null,8,["modelValue"]),t(y,{modelValue:a(o),"onUpdate:modelValue":e[3]||(e[3]=i=>d(o)?o.value=i:null),type:"number",placeholder:"20",max:255,style:{"max-inline-size":"5rem"}},null,8,["modelValue"])])]),_:1}),t(c,{cols:"12"},{default:r(()=>[u("div",N,[t(m,{modelValue:a(s),"onUpdate:modelValue":e[4]||(e[4]=i=>d(s)?s.value=i:null),max:255,step:1,"prepend-icon":"tabler-letter-b"},null,8,["modelValue"]),t(y,{modelValue:a(s),"onUpdate:modelValue":e[5]||(e[5]=i=>d(s)?s.value=i:null),type:"number",placeholder:"30",max:255,style:{"max-inline-size":"5rem"}},null,8,["modelValue"])])]),_:1})]),_:1})],64))}},oe={__name:"DemoSliderVertical",setup(v){const l=p(10);return(o,s)=>(V(),b(m,{modelValue:a(l),"onUpdate:modelValue":s[0]||(s[0]=n=>d(l)?l.value=n:null),direction:"vertical"},null,8,["modelValue"]))}},se={__name:"DemoSliderTicks",setup(v){const l=p(0),o=p(1),s={0:"Figs",1:"Lemon",2:"Pear",3:"Apple"};return(n,e)=>(V(),b(f,null,{default:r(()=>[t(c,{cols:"12"},{default:r(()=>[e[4]||(e[4]=u("div",{class:"text-caption"}," Show ticks when using slider ",-1)),t(m,{modelValue:a(l),"onUpdate:modelValue":e[0]||(e[0]=i=>d(l)?l.value=i:null),step:10,"show-ticks":""},null,8,["modelValue"])]),_:1}),t(c,{cols:"12"},{default:r(()=>[e[5]||(e[5]=u("div",{class:"text-caption"}," Always show ticks ",-1)),t(m,{modelValue:a(l),"onUpdate:modelValue":e[1]||(e[1]=i=>d(l)?l.value=i:null),step:10,"show-ticks":"always"},null,8,["modelValue"])]),_:1}),t(c,{cols:"12"},{default:r(()=>[e[6]||(e[6]=u("div",{class:"text-caption"}," Tick size ",-1)),t(m,{modelValue:a(l),"onUpdate:modelValue":e[2]||(e[2]=i=>d(l)?l.value=i:null),step:10,"show-ticks":"always","tick-size":"4"},null,8,["modelValue"])]),_:1}),t(c,{cols:"12"},{default:r(()=>[e[7]||(e[7]=u("div",{class:"text-caption"}," Tick labels ",-1)),t(m,{modelValue:a(o),"onUpdate:modelValue":e[3]||(e[3]=i=>d(o)?o.value=i:null),ticks:s,max:3,step:"1","show-ticks":"always","tick-size":"4"},null,8,["modelValue"])]),_:1})]),_:1}))}},ae={__name:"DemoSliderThumb",setup(v){const l=["😭","😢","😔","🙁","😐","🙂","😊","😁","😄","😍"],o=p(45);return(s,n)=>(V(),b(f,null,{default:r(()=>[t(c,{cols:"12"},{default:r(()=>[n[4]||(n[4]=u("div",{class:"text-caption"}," Show thumb when using slider ",-1)),t(m,{modelValue:a(o),"onUpdate:modelValue":n[0]||(n[0]=e=>d(o)?o.value=e:null),"thumb-label":""},null,8,["modelValue"])]),_:1}),t(c,{cols:"12"},{default:r(()=>[n[5]||(n[5]=u("div",{class:"text-caption"}," Always show thumb label ",-1)),t(m,{modelValue:a(o),"onUpdate:modelValue":n[1]||(n[1]=e=>d(o)?o.value=e:null),"thumb-label":"always"},null,8,["modelValue"])]),_:1}),t(c,{cols:"12"},{default:r(()=>[n[6]||(n[6]=u("div",{class:"text-caption"}," Custom thumb size ",-1)),t(m,{modelValue:a(o),"onUpdate:modelValue":n[2]||(n[2]=e=>d(o)?o.value=e:null),"thumb-size":30,"thumb-label":"always"},null,8,["modelValue"])]),_:1}),t(c,{cols:"12"},{default:r(()=>[n[7]||(n[7]=u("div",{class:"text-caption"}," Custom thumb label ",-1)),t(m,{modelValue:a(o),"onUpdate:modelValue":n[3]||(n[3]=e=>d(o)?o.value=e:null),"thumb-label":"always"},{"thumb-label":r(({modelValue:e})=>[F(R(l[Math.min(Math.floor(e/10),9)]),1)]),_:1},8,["modelValue"])]),_:1})]),_:1}))}},q={};function G(v,l){return V(),b(m,{step:10,"show-ticks":"","thumb-size":18,"tick-size":3,"track-size":2})}const ie=S(q,[["render",G]]),Z={class:"d-flex justify-space-between"},re={__name:"DemoSliderMinAndMax",setup(v){const l=p(-50),o=p(90),s=p(40);return(n,e)=>{const i=P;return V(),k("div",Z,[t(m,{modelValue:a(s),"onUpdate:modelValue":e[0]||(e[0]=C=>d(s)?s.value=C:null),max:a(o),min:a(l),step:1},null,8,["modelValue","max","min"]),t(i,{modelValue:a(s),"onUpdate:modelValue":e[1]||(e[1]=C=>d(s)?s.value=C:null),type:"number",placeholder:"10",style:{"max-inline-size":"5rem"}},null,8,["modelValue"])])}}},ne={__name:"DemoSliderValidation",setup(v){const l=p(30),o=[s=>s<=40||"Only 40 in stock"];return(s,n)=>(V(),b(m,{modelValue:a(l),"onUpdate:modelValue":n[0]||(n[0]=e=>d(l)?l.value=e:null),error:a(l)>40,rules:o,step:10,"thumb-label":"always","show-ticks":""},null,8,["modelValue","error"]))}},de={__name:"DemoSliderStep",setup(v){const l=p(0);return(o,s)=>(V(),b(m,{modelValue:a(l),"onUpdate:modelValue":s[0]||(s[0]=n=>d(l)?l.value=n:null),min:0,max:1,step:.2,"thumb-label":""},null,8,["modelValue"]))}},me={__name:"DemoSliderIcons",setup(v){const l=p(0),o=p(0),s=p(10);return(n,e)=>(V(),b(f,null,{default:r(()=>[t(c,{cols:"12"},{default:r(()=>[t(m,{modelValue:a(l),"onUpdate:modelValue":e[0]||(e[0]=i=>d(l)?l.value=i:null),"prepend-icon":"tabler-volume"},null,8,["modelValue"])]),_:1}),t(c,{cols:"12"},{default:r(()=>[t(m,{modelValue:a(o),"onUpdate:modelValue":e[1]||(e[1]=i=>d(o)?o.value=i:null),"append-icon":"tabler-alarm"},null,8,["modelValue"])]),_:1}),t(c,{cols:"12"},{default:r(()=>[t(m,{modelValue:a(s),"onUpdate:modelValue":e[2]||(e[2]=i=>d(s)?s.value=i:null),"append-icon":"tabler-minus","prepend-icon":"tabler-plus"},null,8,["modelValue"])]),_:1})]),_:1}))}},ue={__name:"DemoSliderColors",setup(v){const l=p(25),o=p(75),s=p(50);return(n,e)=>(V(),b(f,null,{default:r(()=>[t(c,{cols:"12"},{default:r(()=>[e[3]||(e[3]=u("div",{class:"text-caption"}," color ",-1)),t(m,{modelValue:a(l),"onUpdate:modelValue":e[0]||(e[0]=i=>d(l)?l.value=i:null),color:"error"},null,8,["modelValue"])]),_:1}),t(c,{cols:"12"},{default:r(()=>[e[4]||(e[4]=u("div",{class:"text-caption"}," track-color ",-1)),t(m,{modelValue:a(o),"onUpdate:modelValue":e[1]||(e[1]=i=>d(o)?o.value=i:null),"track-color":"error"},null,8,["modelValue"])]),_:1}),t(c,{cols:"12"},{default:r(()=>[e[5]||(e[5]=u("div",{class:"text-caption"}," thumb-color ",-1)),t(m,{modelValue:a(s),"onUpdate:modelValue":e[2]||(e[2]=i=>d(s)?s.value=i:null),"thumb-color":"error","thumb-label":"always"},null,8,["modelValue"])]),_:1})]),_:1}))}},H={};function J(v,l){return V(),b(f,null,{default:r(()=>[t(c,{cols:"12"},{default:r(()=>[l[0]||(l[0]=u("div",{class:"text-caption"}," Disabled ",-1)),t(m,{disabled:"",label:"Disabled","model-value":30})]),_:1}),t(c,{cols:"12"},{default:r(()=>[l[1]||(l[1]=u("div",{class:"text-caption"}," Readonly ",-1)),t(m,{readonly:"",label:"Readonly","model-value":30})]),_:1})]),_:1})}const ce=S(H,[["render",J]]),pe={__name:"DemoSliderBasic",setup(v){const l=p(30);return(o,s)=>(V(),b(f,null,{default:r(()=>[t(c,{cols:"12"},{default:r(()=>[t(m)]),_:1}),t(c,{cols:"12"},{default:r(()=>[t(m,{modelValue:a(l),"onUpdate:modelValue":s[0]||(s[0]=n=>d(l)?l.value=n:null)},null,8,["modelValue"])]),_:1})]),_:1}))}},Ve={ts:`<script lang="ts" setup>
const bpm = ref(40)
const min = 40
const max = 218
const isPlaying = ref(false)

const color = computed(() => {
  if (bpm.value < 100)
    return 'primary'
  if (bpm.value < 125)
    return 'success'
  if (bpm.value < 140)
    return 'info'
  if (bpm.value < 175)
    return 'warning'

  return 'error'
})

const animationDuration = computed(() => {
  return \`\${60 / bpm.value}s\`
})

const decrement = () => {
  if (bpm.value > min)
    bpm.value -= 1
}

const increment = () => {
  if (bpm.value < max)
    bpm.value += 1
}
<\/script>

<template>
  <div class="d-flex justify-space-between ma-4">
    <div>
      <span
        class="text-6xl font-weight-light"
        v-text="bpm"
      />
      <span class="subheading font-weight-light me-1">BPM</span>

      <VFadeTransition>
        <VAvatar
          v-if="isPlaying"
          :color="color"
          :style="{
            animationDuration,
          }"
          class="mb-1 v-avatar--metronome"
          size="12"
        />
      </VFadeTransition>
    </div>

    <div>
      <VBtn
        :color="color"
        icon
        elevation="0"
        @click="isPlaying = !isPlaying"
      >
        <VIcon
          size="large"
          :icon="isPlaying ? 'tabler-pause' : 'tabler-play'"
        />
      </VBtn>
    </div>
  </div>

  <VSlider
    v-model="bpm"
    :color="color"
    :step="1"
    :min="min"
    :max="max"
    track-color="secondary"
  >
    <template #prepend>
      <VBtn
        size="small"
        variant="text"
        icon="tabler-minus"
        :color="color"
        @click="decrement"
      />
    </template>

    <template #append>
      <VBtn
        size="small"
        variant="text"
        icon="tabler-plus"
        :color="color"
        @click="increment"
      />
    </template>
  </VSlider>
</template>

<style lang="scss" scoped>
  @keyframes metronome-example {
    from {
      transform: scale(0.5);
    }

    to {
      transform: scale(1);
    }
  }

  .v-avatar--metronome {
    animation-direction: alternate;
    animation-iteration-count: infinite;
    animation-name: metronome-example;
  }
</style>
`,js:`<script setup>
const bpm = ref(40)
const min = 40
const max = 218
const isPlaying = ref(false)

const color = computed(() => {
  if (bpm.value < 100)
    return 'primary'
  if (bpm.value < 125)
    return 'success'
  if (bpm.value < 140)
    return 'info'
  if (bpm.value < 175)
    return 'warning'
  
  return 'error'
})

const animationDuration = computed(() => {
  return \`\${ 60 / bpm.value }s\`
})

const decrement = () => {
  if (bpm.value > min)
    bpm.value -= 1
}

const increment = () => {
  if (bpm.value < max)
    bpm.value += 1
}
<\/script>

<template>
  <div class="d-flex justify-space-between ma-4">
    <div>
      <span
        class="text-6xl font-weight-light"
        v-text="bpm"
      />
      <span class="subheading font-weight-light me-1">BPM</span>

      <VFadeTransition>
        <VAvatar
          v-if="isPlaying"
          :color="color"
          :style="{
            animationDuration,
          }"
          class="mb-1 v-avatar--metronome"
          size="12"
        />
      </VFadeTransition>
    </div>

    <div>
      <VBtn
        :color="color"
        icon
        elevation="0"
        @click="isPlaying = !isPlaying"
      >
        <VIcon
          size="large"
          :icon="isPlaying ? 'tabler-pause' : 'tabler-play'"
        />
      </VBtn>
    </div>
  </div>

  <VSlider
    v-model="bpm"
    :color="color"
    :step="1"
    :min="min"
    :max="max"
    track-color="secondary"
  >
    <template #prepend>
      <VBtn
        size="small"
        variant="text"
        icon="tabler-minus"
        :color="color"
        @click="decrement"
      />
    </template>

    <template #append>
      <VBtn
        size="small"
        variant="text"
        icon="tabler-plus"
        :color="color"
        @click="increment"
      />
    </template>
  </VSlider>
</template>

<style lang="scss" scoped>
  @keyframes metronome-example {
    from {
      transform: scale(0.5);
    }

    to {
      transform: scale(1);
    }
  }

  .v-avatar--metronome {
    animation-direction: alternate;
    animation-iteration-count: infinite;
    animation-name: metronome-example;
  }
</style>
`},ve={ts:`<script lang="ts" setup>
const redColorValue = ref(161)
const greenColorValue = ref(105)
const blueColorValue = ref(225)
<\/script>

<template>
  <VResponsive
    :style="{ background: \`rgb(\${redColorValue}, \${greenColorValue}, \${blueColorValue})\` }"
    height="150px"
  />

  <VRow class="mt-5">
    <VCol cols="12">
      <!-- R -->
      <div class="d-flex justify-space-between">
        <VSlider
          v-model="redColorValue"
          :max="255"
          :step="1"
          prepend-icon="tabler-letter-r"
        />

        <VTextField
          v-model="redColorValue"
          type="number"
          placeholder="10"
          :max="255"
          style="max-inline-size: 5rem;"
        />
      </div>
    </VCol>

    <VCol cols="12">
      <!-- G -->
      <div class="d-flex justify-space-between">
        <VSlider
          v-model="greenColorValue"
          :max="255"
          :step="1"
          prepend-icon="tabler-letter-g"
        />

        <VTextField
          v-model="greenColorValue"
          type="number"
          placeholder="20"
          :max="255"
          style="max-inline-size: 5rem;"
        />
      </div>
    </VCol>

    <VCol cols="12">
      <!-- B -->
      <div class="d-flex justify-space-between">
        <VSlider
          v-model="blueColorValue"
          :max="255"
          :step="1"
          prepend-icon="tabler-letter-b"
        />
        <VTextField
          v-model="blueColorValue"
          type="number"
          placeholder="30"
          :max="255"
          style="max-inline-size: 5rem;"
        />
      </div>
    </VCol>
  </VRow>
</template>
`,js:`<script setup>
const redColorValue = ref(161)
const greenColorValue = ref(105)
const blueColorValue = ref(225)
<\/script>

<template>
  <VResponsive
    :style="{ background: \`rgb(\${redColorValue}, \${greenColorValue}, \${blueColorValue})\` }"
    height="150px"
  />

  <VRow class="mt-5">
    <VCol cols="12">
      <!-- R -->
      <div class="d-flex justify-space-between">
        <VSlider
          v-model="redColorValue"
          :max="255"
          :step="1"
          prepend-icon="tabler-letter-r"
        />

        <VTextField
          v-model="redColorValue"
          type="number"
          placeholder="10"
          :max="255"
          style="max-inline-size: 5rem;"
        />
      </div>
    </VCol>

    <VCol cols="12">
      <!-- G -->
      <div class="d-flex justify-space-between">
        <VSlider
          v-model="greenColorValue"
          :max="255"
          :step="1"
          prepend-icon="tabler-letter-g"
        />

        <VTextField
          v-model="greenColorValue"
          type="number"
          placeholder="20"
          :max="255"
          style="max-inline-size: 5rem;"
        />
      </div>
    </VCol>

    <VCol cols="12">
      <!-- B -->
      <div class="d-flex justify-space-between">
        <VSlider
          v-model="blueColorValue"
          :max="255"
          :step="1"
          prepend-icon="tabler-letter-b"
        />
        <VTextField
          v-model="blueColorValue"
          type="number"
          placeholder="30"
          :max="255"
          style="max-inline-size: 5rem;"
        />
      </div>
    </VCol>
  </VRow>
</template>
`},be={ts:`<script setup lang="ts">
const sliderValue = ref(30)
<\/script>

<template>
  <VRow>
    <VCol cols="12">
      <VSlider />
    </VCol>

    <VCol cols="12">
      <VSlider v-model="sliderValue" />
    </VCol>
  </VRow>
</template>
`,js:`<script setup>
const sliderValue = ref(30)
<\/script>

<template>
  <VRow>
    <VCol cols="12">
      <VSlider />
    </VCol>

    <VCol cols="12">
      <VSlider v-model="sliderValue" />
    </VCol>
  </VRow>
</template>
`},fe={ts:`<script lang="ts" setup>
const sliderColorValue = ref(25)
const sliderTrackColorValue = ref(75)
const sliderThumbColorValue = ref(50)
<\/script>

<template>
  <VRow>
    <VCol cols="12">
      <div class="text-caption">
        color
      </div>
      <VSlider
        v-model="sliderColorValue"
        color="error"
      />
    </VCol>

    <VCol cols="12">
      <div class="text-caption">
        track-color
      </div>
      <VSlider
        v-model="sliderTrackColorValue"
        track-color="error"
      />
    </VCol>

    <VCol cols="12">
      <div class="text-caption">
        thumb-color
      </div>
      <VSlider
        v-model="sliderThumbColorValue"
        thumb-color="error"
        thumb-label="always"
      />
    </VCol>
  </VRow>
</template>
`,js:`<script setup>
const sliderColorValue = ref(25)
const sliderTrackColorValue = ref(75)
const sliderThumbColorValue = ref(50)
<\/script>

<template>
  <VRow>
    <VCol cols="12">
      <div class="text-caption">
        color
      </div>
      <VSlider
        v-model="sliderColorValue"
        color="error"
      />
    </VCol>

    <VCol cols="12">
      <div class="text-caption">
        track-color
      </div>
      <VSlider
        v-model="sliderTrackColorValue"
        track-color="error"
      />
    </VCol>

    <VCol cols="12">
      <div class="text-caption">
        thumb-color
      </div>
      <VSlider
        v-model="sliderThumbColorValue"
        thumb-color="error"
        thumb-label="always"
      />
    </VCol>
  </VRow>
</template>
`},xe={ts:`<template>
  <VRow>
    <VCol cols="12">
      <div class="text-caption">
        Disabled
      </div>
      <VSlider
        disabled
        label="Disabled"
        :model-value="30"
      />
    </VCol>

    <VCol cols="12">
      <div class="text-caption">
        Readonly
      </div>
      <VSlider
        readonly
        label="Readonly"
        :model-value="30"
      />
    </VCol>
  </VRow>
</template>
`,js:`<template>
  <VRow>
    <VCol cols="12">
      <div class="text-caption">
        Disabled
      </div>
      <VSlider
        disabled
        label="Disabled"
        :model-value="30"
      />
    </VCol>

    <VCol cols="12">
      <div class="text-caption">
        Readonly
      </div>
      <VSlider
        readonly
        label="Readonly"
        :model-value="30"
      />
    </VCol>
  </VRow>
</template>
`},Ce={ts:`<script lang="ts" setup>
const mediaSlider = ref(0)
const alarmSlider = ref(0)
const zoomInOut = ref(10)
<\/script>

<template>
  <VRow>
    <VCol cols="12">
      <VSlider
        v-model="mediaSlider"
        prepend-icon="tabler-volume"
      />
    </VCol>

    <VCol cols="12">
      <VSlider
        v-model="alarmSlider"
        append-icon="tabler-alarm"
      />
    </VCol>

    <VCol cols="12">
      <VSlider
        v-model="zoomInOut"
        append-icon="tabler-minus"
        prepend-icon="tabler-plus"
      />
    </VCol>
  </VRow>
</template>
`,js:`<script setup>
const mediaSlider = ref(0)
const alarmSlider = ref(0)
const zoomInOut = ref(10)
<\/script>

<template>
  <VRow>
    <VCol cols="12">
      <VSlider
        v-model="mediaSlider"
        prepend-icon="tabler-volume"
      />
    </VCol>

    <VCol cols="12">
      <VSlider
        v-model="alarmSlider"
        append-icon="tabler-alarm"
      />
    </VCol>

    <VCol cols="12">
      <VSlider
        v-model="zoomInOut"
        append-icon="tabler-minus"
        prepend-icon="tabler-plus"
      />
    </VCol>
  </VRow>
</template>
`},we={ts:`<script lang="ts" setup>
const min = ref(-50)
const max = ref(90)
const slider = ref(40)
<\/script>

<template>
  <div class="d-flex justify-space-between">
    <VSlider
      v-model="slider"
      :max="max"
      :min="min"
      :step="1"
    />

    <AppTextField
      v-model="slider"
      type="number"
      placeholder="10"
      style="max-inline-size: 5rem;"
    />
  </div>
</template>
`,js:`<script setup>
const min = ref(-50)
const max = ref(90)
const slider = ref(40)
<\/script>

<template>
  <div class="d-flex justify-space-between">
    <VSlider
      v-model="slider"
      :max="max"
      :min="min"
      :step="1"
    />

    <AppTextField
      v-model="slider"
      type="number"
      placeholder="10"
      style="max-inline-size: 5rem;"
    />
  </div>
</template>
`},ye={ts:`<template>
  <VSlider
    :step="10"
    show-ticks
    :thumb-size="18"
    :tick-size="3"
    :track-size="2"
  />
</template>
`,js:`<template>
  <VSlider
    :step="10"
    show-ticks
    :thumb-size="18"
    :tick-size="3"
    :track-size="2"
  />
</template>
`},Se={ts:`<script lang="ts" setup>
const value = ref(0)
<\/script>

<template>
  <VSlider
    v-model="value"
    :min="0"
    :max="1"
    :step="0.2"
    thumb-label
  />
</template>
`,js:`<script setup>
const value = ref(0)
<\/script>

<template>
  <VSlider
    v-model="value"
    :min="0"
    :max="1"
    :step="0.2"
    thumb-label
  />
</template>
`},ke={ts:`<script lang="ts" setup>
const satisfactionEmojis = ['😭', '😢', '😔', '🙁', '😐', '🙂', '😊', '😁', '😄', '😍']
const slider = ref(45)
<\/script>

<template>
  <VRow>
    <VCol cols="12">
      <div class="text-caption">
        Show thumb when using slider
      </div>
      <VSlider
        v-model="slider"
        thumb-label
      />
    </VCol>

    <VCol cols="12">
      <div class="text-caption">
        Always show thumb label
      </div>
      <VSlider
        v-model="slider"
        thumb-label="always"
      />
    </VCol>

    <VCol cols="12">
      <div class="text-caption">
        Custom thumb size
      </div>
      <VSlider
        v-model="slider"
        :thumb-size="30"
        thumb-label="always"
      />
    </VCol>

    <VCol cols="12">
      <div class="text-caption">
        Custom thumb label
      </div>
      <VSlider
        v-model="slider"
        thumb-label="always"
      >
        <template #thumb-label="{ modelValue }">
          {{ satisfactionEmojis[Math.min(Math.floor(modelValue / 10), 9)] }}
        </template>
      </VSlider>
    </VCol>
  </VRow>
</template>
`,js:`<script setup>
const satisfactionEmojis = [
  '😭',
  '😢',
  '😔',
  '🙁',
  '😐',
  '🙂',
  '😊',
  '😁',
  '😄',
  '😍',
]

const slider = ref(45)
<\/script>

<template>
  <VRow>
    <VCol cols="12">
      <div class="text-caption">
        Show thumb when using slider
      </div>
      <VSlider
        v-model="slider"
        thumb-label
      />
    </VCol>

    <VCol cols="12">
      <div class="text-caption">
        Always show thumb label
      </div>
      <VSlider
        v-model="slider"
        thumb-label="always"
      />
    </VCol>

    <VCol cols="12">
      <div class="text-caption">
        Custom thumb size
      </div>
      <VSlider
        v-model="slider"
        :thumb-size="30"
        thumb-label="always"
      />
    </VCol>

    <VCol cols="12">
      <div class="text-caption">
        Custom thumb label
      </div>
      <VSlider
        v-model="slider"
        thumb-label="always"
      >
        <template #thumb-label="{ modelValue }">
          {{ satisfactionEmojis[Math.min(Math.floor(modelValue / 10), 9)] }}
        </template>
      </VSlider>
    </VCol>
  </VRow>
</template>
`},_e={ts:`<script lang="ts" setup>
const value = ref(0)
const fruits = ref(1)
const ticksLabels = { 0: 'Figs', 1: 'Lemon', 2: 'Pear', 3: 'Apple' }
<\/script>

<template>
  <VRow>
    <VCol cols="12">
      <div class="text-caption">
        Show ticks when using slider
      </div>
      <VSlider
        v-model="value"
        :step="10"
        show-ticks
      />
    </VCol>

    <VCol cols="12">
      <div class="text-caption">
        Always show ticks
      </div>
      <VSlider
        v-model="value"
        :step="10"
        show-ticks="always"
      />
    </VCol>

    <VCol cols="12">
      <div class="text-caption">
        Tick size
      </div>
      <VSlider
        v-model="value"
        :step="10"
        show-ticks="always"
        tick-size="4"
      />
    </VCol>

    <VCol cols="12">
      <div class="text-caption">
        Tick labels
      </div>
      <VSlider
        v-model="fruits"
        :ticks="ticksLabels"
        :max="3"
        step="1"
        show-ticks="always"
        tick-size="4"
      />
    </VCol>
  </VRow>
</template>
`,js:`<script setup>
const value = ref(0)
const fruits = ref(1)

const ticksLabels = {
  0: 'Figs',
  1: 'Lemon',
  2: 'Pear',
  3: 'Apple',
}
<\/script>

<template>
  <VRow>
    <VCol cols="12">
      <div class="text-caption">
        Show ticks when using slider
      </div>
      <VSlider
        v-model="value"
        :step="10"
        show-ticks
      />
    </VCol>

    <VCol cols="12">
      <div class="text-caption">
        Always show ticks
      </div>
      <VSlider
        v-model="value"
        :step="10"
        show-ticks="always"
      />
    </VCol>

    <VCol cols="12">
      <div class="text-caption">
        Tick size
      </div>
      <VSlider
        v-model="value"
        :step="10"
        show-ticks="always"
        tick-size="4"
      />
    </VCol>

    <VCol cols="12">
      <div class="text-caption">
        Tick labels
      </div>
      <VSlider
        v-model="fruits"
        :ticks="ticksLabels"
        :max="3"
        step="1"
        show-ticks="always"
        tick-size="4"
      />
    </VCol>
  </VRow>
</template>
`},ge={ts:`<script lang="ts" setup>
const value = ref(30)
const rules = [(v: number) => v <= 40 || 'Only 40 in stock']
<\/script>

<template>
  <VSlider
    v-model="value"
    :error="value > 40"
    :rules="rules"
    :step="10"
    thumb-label="always"
    show-ticks
  />
</template>
`,js:`<script setup>
const value = ref(30)
const rules = [v => v <= 40 || 'Only 40 in stock']
<\/script>

<template>
  <VSlider
    v-model="value"
    :error="value > 40"
    :rules="rules"
    :step="10"
    thumb-label="always"
    show-ticks
  />
</template>
`},he={ts:`<script lang="ts" setup>
const value = ref(10)
<\/script>

<template>
  <VSlider
    v-model="value"
    direction="vertical"
  />
</template>
`,js:`<script setup>
const value = ref(10)
<\/script>

<template>
  <VSlider
    v-model="value"
    direction="vertical"
  />
</template>
`};export{pe as _,ce as a,be as b,fe as c,xe as d,ue as e,me as f,de as g,ne as h,Ce as i,re as j,ye as k,ie as l,we as m,ae as n,_e as o,se as p,he as q,oe as r,Se as s,ke as t,ve as u,ge as v,te as w,Ve as x,le as y};
