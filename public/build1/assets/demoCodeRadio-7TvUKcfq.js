import{V as r,a as u}from"./VRadioGroup-mwgKW0kh.js";import{r as p,o as n,g as f,f as d,c as v,F as V,i as G,b as a,l as s,b2 as c,e as m,s as b}from"./main-B_pb99zg.js";import{V as y}from"./VDivider-DJWxV4Rb.js";const O={__name:"DemoRadioValidation",setup(R){const o=p(1),t=[l=>l!==3?!0:"Do not select the third one!"];return(l,e)=>(n(),f(u,{modelValue:s(o),"onUpdate:modelValue":e[0]||(e[0]=i=>c(o)?o.value=i:null),inline:"",rules:t},{default:d(()=>[(n(),v(V,null,G(3,i=>a(r,{key:i,error:s(o)===3,label:`Radio ${i}`,value:i},null,8,["error","label","value"])),64))]),_:1},8,["modelValue"]))}},x={__name:"DemoRadioIcon",setup(R){const o=p(1);return(t,l)=>(n(),f(u,{modelValue:s(o),"onUpdate:modelValue":l[0]||(l[0]=e=>c(o)?o.value=e:null),"false-icon":"tabler-bell-off","true-icon":"tabler-bell"},{default:d(()=>[(n(),v(V,null,G(2,e=>a(r,{key:e,label:`Radio ${e}`,value:e},null,8,["label","value"])),64))]),_:1},8,["modelValue"]))}},$={__name:"DemoRadioLabelSlot",setup(R){const o=p("DuckDuckGo");return(t,l)=>(n(),f(u,{modelValue:s(o),"onUpdate:modelValue":l[0]||(l[0]=e=>c(o)?o.value=e:null)},{label:d(()=>[...l[1]||(l[1]=[m("div",null,[b("Your favorite "),m("strong",null,"search engine")],-1)])]),default:d(()=>[a(r,{value:"Google"},{label:d(()=>[...l[2]||(l[2]=[m("div",null,[b(" Of course it's "),m("span",{class:"text-success"}," Google ")],-1)])]),_:1}),a(r,{value:"DuckDuckGo"},{label:d(()=>[...l[3]||(l[3]=[m("div",null,[b(" Definitely "),m("span",{class:"text-primary"}," DuckDuckGo ")],-1)])]),_:1})]),_:1},8,["modelValue"]))}},L={__name:"DemoRadioDensity",setup(R){const o=p("radio-1"),t=p("radio-1");return(l,e)=>(n(),v(V,null,[a(u,{modelValue:s(o),"onUpdate:modelValue":e[0]||(e[0]=i=>c(o)?o.value=i:null)},{default:d(()=>[a(r,{label:"Option 1",value:"radio-1",density:"compact"}),a(r,{label:"Option 2",value:"radio-2",density:"compact"})]),_:1},8,["modelValue"]),a(y,{class:"my-3"}),a(u,{modelValue:s(t),"onUpdate:modelValue":e[1]||(e[1]=i=>c(t)?t.value=i:null),inline:""},{default:d(()=>[a(r,{label:"Option 1",value:"radio-1",density:"compact"}),a(r,{label:"Option 2",value:"radio-2",density:"compact"})]),_:1},8,["modelValue"])],64))}},U={__name:"DemoRadioInline",setup(R){const o=p("radio-1"),t=p("radio-1");return(l,e)=>(n(),v(V,null,[a(u,{modelValue:s(o),"onUpdate:modelValue":e[0]||(e[0]=i=>c(o)?o.value=i:null)},{default:d(()=>[a(r,{label:"Option 1",value:"radio-1"}),a(r,{label:"Option 2",value:"radio-2"})]),_:1},8,["modelValue"]),a(y,{class:"my-4"}),a(u,{modelValue:s(t),"onUpdate:modelValue":e[1]||(e[1]=i=>c(t)?t.value=i:null),inline:""},{default:d(()=>[a(r,{label:"Option 1",value:"radio-1"}),a(r,{label:"Option 2",value:"radio-2"})]),_:1},8,["modelValue"])],64))}},j={__name:"DemoRadioColors",setup(R){const o=p("primary"),t=["Primary","Secondary","Success","Info","Warning","Error"];return(l,e)=>(n(),f(u,{modelValue:s(o),"onUpdate:modelValue":e[0]||(e[0]=i=>c(o)?o.value=i:null),inline:""},{default:d(()=>[m("div",null,[(n(),v(V,null,G(t,i=>a(r,{key:i,label:i,color:i.toLocaleLowerCase(),value:i.toLocaleLowerCase()},null,8,["label","color","value"])),64))])]),_:1},8,["modelValue"]))}},_={class:""},C={__name:"DemoRadioBasic",setup(R){const o=p(1);return(t,l)=>(n(),v("div",_,[a(u,{modelValue:s(o),"onUpdate:modelValue":l[0]||(l[0]=e=>c(o)?o.value=e:null)},{default:d(()=>[(n(),v(V,null,G(2,e=>a(r,{key:e,label:`Radio ${e}`,value:e},null,8,["label","value"])),64))]),_:1},8,["modelValue"])]))}},S={ts:`<script lang="ts" setup>
const radioGroup = ref(1)
<\/script>

<template>
  <div class="">
    <VRadioGroup v-model="radioGroup">
      <VRadio
        v-for="n in 2"
        :key="n"
        :label="\`Radio \${n}\`"
        :value="n"
      />
    </VRadioGroup>
  </div>
</template>
`,js:`<script setup>
const radioGroup = ref(1)
<\/script>

<template>
  <div class="">
    <VRadioGroup v-model="radioGroup">
      <VRadio
        v-for="n in 2"
        :key="n"
        :label="\`Radio \${n}\`"
        :value="n"
      />
    </VRadioGroup>
  </div>
</template>
`},w={ts:`<script lang="ts" setup>
const selectedRadio = ref('primary')
const colorsRadio = ['Primary', 'Secondary', 'Success', 'Info', 'Warning', 'Error']
<\/script>

<template>
  <VRadioGroup
    v-model="selectedRadio"
    inline
  >
    <div>
      <VRadio
        v-for="radio in colorsRadio"
        :key="radio"
        :label="radio"
        :color="radio.toLocaleLowerCase()"
        :value="radio.toLocaleLowerCase()"
      />
    </div>
  </VRadioGroup>
</template>
`,js:`<script setup>
const selectedRadio = ref('primary')

const colorsRadio = [
  'Primary',
  'Secondary',
  'Success',
  'Info',
  'Warning',
  'Error',
]
<\/script>

<template>
  <VRadioGroup
    v-model="selectedRadio"
    inline
  >
    <div>
      <VRadio
        v-for="radio in colorsRadio"
        :key="radio"
        :label="radio"
        :color="radio.toLocaleLowerCase()"
        :value="radio.toLocaleLowerCase()"
      />
    </div>
  </VRadioGroup>
</template>
`},B={ts:`<script lang="ts" setup>
const columnRadio = ref('radio-1')
const inlineRadio = ref('radio-1')
<\/script>

<template>
  <VRadioGroup v-model="columnRadio">
    <VRadio
      label="Option 1"
      value="radio-1"
      density="compact"
    />
    <VRadio
      label="Option 2"
      value="radio-2"
      density="compact"
    />
  </VRadioGroup>

  <VDivider class="my-3" />

  <VRadioGroup
    v-model="inlineRadio"
    inline
  >
    <VRadio
      label="Option 1"
      value="radio-1"
      density="compact"
    />
    <VRadio
      label="Option 2"
      value="radio-2"
      density="compact"
    />
  </VRadioGroup>
</template>
`,js:`<script setup>
const columnRadio = ref('radio-1')
const inlineRadio = ref('radio-1')
<\/script>

<template>
  <VRadioGroup v-model="columnRadio">
    <VRadio
      label="Option 1"
      value="radio-1"
      density="compact"
    />
    <VRadio
      label="Option 2"
      value="radio-2"
      density="compact"
    />
  </VRadioGroup>

  <VDivider class="my-3" />

  <VRadioGroup
    v-model="inlineRadio"
    inline
  >
    <VRadio
      label="Option 1"
      value="radio-1"
      density="compact"
    />
    <VRadio
      label="Option 2"
      value="radio-2"
      density="compact"
    />
  </VRadioGroup>
</template>
`},I={ts:`<script lang="ts" setup>
const radioGroup = ref(1)
<\/script>

<template>
  <VRadioGroup
    v-model="radioGroup"
    false-icon="tabler-bell-off"
    true-icon="tabler-bell"
  >
    <VRadio
      v-for="n in 2"
      :key="n"
      :label="\`Radio \${n}\`"
      :value="n"
    />
  </VRadioGroup>
</template>
`,js:`<script setup>
const radioGroup = ref(1)
<\/script>

<template>
  <VRadioGroup
    v-model="radioGroup"
    false-icon="tabler-bell-off"
    true-icon="tabler-bell"
  >
    <VRadio
      v-for="n in 2"
      :key="n"
      :label="\`Radio \${n}\`"
      :value="n"
    />
  </VRadioGroup>
</template>
`},E={ts:`<script lang="ts" setup>
const columnRadio = ref('radio-1')
const inlineRadio = ref('radio-1')
<\/script>

<template>
  <VRadioGroup v-model="columnRadio">
    <VRadio
      label="Option 1"
      value="radio-1"
    />
    <VRadio
      label="Option 2"
      value="radio-2"
    />
  </VRadioGroup>

  <VDivider class="my-4" />

  <VRadioGroup
    v-model="inlineRadio"
    inline
  >
    <VRadio
      label="Option 1"
      value="radio-1"
    />
    <VRadio
      label="Option 2"
      value="radio-2"
    />
  </VRadioGroup>
</template>
`,js:`<script setup>
const columnRadio = ref('radio-1')
const inlineRadio = ref('radio-1')
<\/script>

<template>
  <VRadioGroup v-model="columnRadio">
    <VRadio
      label="Option 1"
      value="radio-1"
    />
    <VRadio
      label="Option 2"
      value="radio-2"
    />
  </VRadioGroup>

  <VDivider class="my-4" />

  <VRadioGroup
    v-model="inlineRadio"
    inline
  >
    <VRadio
      label="Option 1"
      value="radio-1"
    />
    <VRadio
      label="Option 2"
      value="radio-2"
    />
  </VRadioGroup>
</template>
`},N={ts:`<script lang="ts" setup>
const radios = ref('DuckDuckGo')
<\/script>

<template>
  <VRadioGroup v-model="radios">
    <template #label>
      <div>Your favorite <strong>search engine</strong></div>
    </template>

    <VRadio value="Google">
      <template #label>
        <div>
          Of course it's <span class="text-success">
            Google
          </span>
        </div>
      </template>
    </VRadio>

    <VRadio value="DuckDuckGo">
      <template #label>
        <div>
          Definitely <span class="text-primary">
            DuckDuckGo
          </span>
        </div>
      </template>
    </VRadio>
  </VRadioGroup>
</template>
`,js:`<script setup>
const radios = ref('DuckDuckGo')
<\/script>

<template>
  <VRadioGroup v-model="radios">
    <template #label>
      <div>Your favorite <strong>search engine</strong></div>
    </template>

    <VRadio value="Google">
      <template #label>
        <div>
          Of course it's <span class="text-success">
            Google
          </span>
        </div>
      </template>
    </VRadio>

    <VRadio value="DuckDuckGo">
      <template #label>
        <div>
          Definitely <span class="text-primary">
            DuckDuckGo
          </span>
        </div>
      </template>
    </VRadio>
  </VRadioGroup>
</template>
`},P={ts:`<script lang="ts" setup>
const radioGroup = ref(1)
const rules = [(value: number) => (value !== 3 ? true : 'Do not select the third one!')]
<\/script>

<template>
  <VRadioGroup
    v-model="radioGroup"
    inline
    :rules="rules"
  >
    <VRadio
      v-for="n in 3"
      :key="n"
      :error="radioGroup === 3 "
      :label="\`Radio \${n}\`"
      :value="n"
    />
  </VRadioGroup>
</template>
`,js:`<script setup>
const radioGroup = ref(1)
const rules = [value => value !== 3 ? true : 'Do not select the third one!']
<\/script>

<template>
  <VRadioGroup
    v-model="radioGroup"
    inline
    :rules="rules"
  >
    <VRadio
      v-for="n in 3"
      :key="n"
      :error="radioGroup === 3 "
      :label="\`Radio \${n}\`"
      :value="n"
    />
  </VRadioGroup>
</template>
`};export{C as _,j as a,S as b,w as c,U as d,B as e,L as f,$ as g,I as h,E as i,x as j,O as k,N as l,P as v};
