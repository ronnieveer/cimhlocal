import{r as m,b as S,i as L,a as j,c as O,l as M,p as $,d as D,f as Y,e as y,u as I}from"./validators-DpYrMFzk.js";import{r as d,o as g,g as P,f as a,b as r,l as e,b2 as u,aj as A,s as T,bc as R}from"./main-B_pb99zg.js";import{_ as N}from"./AppTextField-C406wPKW.js";import{V as U,a as t}from"./VRow-DOOIph9Z.js";import{V as B}from"./VForm-CGS1H2BB.js";const K={__name:"DemoFormValidationValidationTypes",setup(E){const C=d(""),b=d(""),F=d(""),V=d(""),p=d(""),h=d(""),f=d(""),n=d(""),i=d(""),v=d(""),c=d(""),q=d(""),k=d();return(l,o)=>{const w=N;return g(),P(e(B),{ref_key:"refForm",ref:k,onSubmit:o[13]||(o[13]=R(()=>{},["prevent"]))},{default:a(()=>[r(U,null,{default:a(()=>[r(t,{cols:"12",md:"6"},{default:a(()=>[r(w,{modelValue:e(C),"onUpdate:modelValue":o[0]||(o[0]=s=>u(C)?C.value=s:null),"persistent-placeholder":"",placeholder:"This field is required",rules:["requiredValidator"in l?l.requiredValidator:e(m)]},null,8,["modelValue","rules"])]),_:1}),r(t,{cols:"12",md:"6"},{default:a(()=>[r(w,{modelValue:e(b),"onUpdate:modelValue":o[1]||(o[1]=s=>u(b)?b.value=s:null),"persistent-placeholder":"",placeholder:"Enter Number between 10 & 20",rules:["requiredValidator"in l?l.requiredValidator:e(m),("betweenValidator"in l?l.betweenValidator:e(S))(e(b),10,20)]},null,8,["modelValue","rules"])]),_:1}),r(t,{cols:"12",md:"6"},{default:a(()=>[r(w,{modelValue:e(F),"onUpdate:modelValue":o[2]||(o[2]=s=>u(F)?F.value=s:null),"persistent-placeholder":"",placeholder:"Must only consist of numbers",rules:["requiredValidator"in l?l.requiredValidator:e(m),"integerValidator"in l?l.integerValidator:e(L)]},null,8,["modelValue","rules"])]),_:1}),r(t,{cols:"12",md:"6"},{default:a(()=>[r(w,{modelValue:e(V),"onUpdate:modelValue":o[3]||(o[3]=s=>u(V)?V.value=s:null),"persistent-placeholder":"",placeholder:"Must match the specified regular expression : ^([0-9]+)$ - numbers only",rules:["requiredValidator"in l?l.requiredValidator:e(m),("regexValidator"in l?l.regexValidator:e(j))(e(V),"^([0-9]+)$")]},null,8,["modelValue","rules"])]),_:1}),r(t,{cols:"12",md:"6"},{default:a(()=>[r(w,{modelValue:e(p),"onUpdate:modelValue":o[4]||(o[4]=s=>u(p)?p.value=s:null),"persistent-placeholder":"",placeholder:"Only alphabetic characters",rules:["requiredValidator"in l?l.requiredValidator:e(m),"alphaValidator"in l?l.alphaValidator:e(O)]},null,8,["modelValue","rules"])]),_:1}),r(t,{cols:"12",md:"6"},{default:a(()=>[r(w,{modelValue:e(h),"onUpdate:modelValue":o[5]||(o[5]=s=>u(h)?h.value=s:null),"persistent-placeholder":"",placeholder:"Length must be exactly 3 characters.",rules:["requiredValidator"in l?l.requiredValidator:e(m),("lengthValidator"in l?l.lengthValidator:e(M))(e(h),3)]},null,8,["modelValue","rules"])]),_:1}),r(t,{cols:"12",md:"6"},{default:a(()=>[r(w,{modelValue:e(f),"onUpdate:modelValue":o[6]||(o[6]=s=>u(f)?f.value=s:null),"persistent-placeholder":"",placeholder:"Password Input Field",type:"password",rules:["requiredValidator"in l?l.requiredValidator:e(m),"passwordValidator"in l?l.passwordValidator:e($)],autocomplete:"on"},null,8,["modelValue","rules"])]),_:1}),r(t,{cols:"12",md:"6"},{default:a(()=>[r(w,{modelValue:e(n),"onUpdate:modelValue":o[7]||(o[7]=s=>u(n)?n.value=s:null),"persistent-placeholder":"",placeholder:"The digits field must be numeric and exactly contain 3 digits",rules:["requiredValidator"in l?l.requiredValidator:e(m),("lengthValidator"in l?l.lengthValidator:e(M))(e(n),3),"integerValidator"in l?l.integerValidator:e(L)]},null,8,["modelValue","rules"])]),_:1}),r(t,{cols:"12",md:"6"},{default:a(()=>[r(w,{modelValue:e(i),"onUpdate:modelValue":o[8]||(o[8]=s=>u(i)?i.value=s:null),"persistent-placeholder":"",placeholder:"Repeat password must match",type:"password",rules:["requiredValidator"in l?l.requiredValidator:e(m),("confirmedValidator"in l?l.confirmedValidator:e(D))(e(i),e(f))],autocomplete:"on"},null,8,["modelValue","rules"])]),_:1}),r(t,{cols:"12",md:"6"},{default:a(()=>[r(w,{modelValue:e(v),"onUpdate:modelValue":o[9]||(o[9]=s=>u(v)?v.value=s:null),"persistent-placeholder":"",placeholder:"Only alphabetic characters, numbers, dashes or underscores",rules:["requiredValidator"in l?l.requiredValidator:e(m),"alphaDashValidator"in l?l.alphaDashValidator:e(Y)]},null,8,["modelValue","rules"])]),_:1}),r(t,{cols:"12",md:"6"},{default:a(()=>[r(w,{modelValue:e(c),"onUpdate:modelValue":o[10]||(o[10]=s=>u(c)?c.value=s:null),"persistent-placeholder":"",placeholder:"Must be a valid email",rules:["requiredValidator"in l?l.requiredValidator:e(m),"emailValidator"in l?l.emailValidator:e(y)]},null,8,["modelValue","rules"])]),_:1}),r(t,{cols:"12",md:"6"},{default:a(()=>[r(w,{modelValue:e(q),"onUpdate:modelValue":o[11]||(o[11]=s=>u(q)?q.value=s:null),"persistent-placeholder":"",placeholder:"Must be a valid url",rules:["requiredValidator"in l?l.requiredValidator:e(m),"urlValidator"in l?l.urlValidator:e(I)]},null,8,["modelValue","rules"])]),_:1}),r(t,{cols:"12"},{default:a(()=>[r(A,{type:"submit",onClick:o[12]||(o[12]=s=>e(k)?.validate())},{default:a(()=>[...o[14]||(o[14]=[T(" Submit ",-1)])]),_:1})]),_:1})]),_:1})]),_:1},512)}}},Q={__name:"DemoFormValidationValidatingMultipleRules",setup(E){const C=d(),b=d(),F=d(),V=d(),p=d(),h=d(!1),f=d(!1);return(n,i)=>{const v=N;return g(),P(e(B),{ref_key:"refForm",ref:F,onSubmit:R(()=>{},["prevent"])},{default:a(()=>[r(U,null,{default:a(()=>[r(t,{cols:"12",md:"6"},{default:a(()=>[r(v,{modelValue:e(C),"onUpdate:modelValue":i[0]||(i[0]=c=>u(C)?C.value=c:null),label:"Name",placeholder:"Your Name",rules:["requiredValidator"in n?n.requiredValidator:e(m)]},null,8,["modelValue","rules"])]),_:1}),r(t,{cols:"12",md:"6"},{default:a(()=>[r(v,{modelValue:e(b),"onUpdate:modelValue":i[1]||(i[1]=c=>u(b)?b.value=c:null),label:"Email",placeholder:"Your Email",rules:["requiredValidator"in n?n.requiredValidator:e(m),"emailValidator"in n?n.emailValidator:e(y)]},null,8,["modelValue","rules"])]),_:1}),r(t,{cols:"12",md:"6"},{default:a(()=>[r(v,{modelValue:e(V),"onUpdate:modelValue":i[2]||(i[2]=c=>u(V)?V.value=c:null),label:"Password",type:e(h)?"text":"password","append-inner-icon":e(h)?"tabler-eye-off":"tabler-eye",placeholder:"Enter Password",rules:["requiredValidator"in n?n.requiredValidator:e(m),"passwordValidator"in n?n.passwordValidator:e($)],autocomplete:"on","onClick:appendInner":i[3]||(i[3]=c=>h.value=!e(h))},null,8,["modelValue","type","append-inner-icon","rules"])]),_:1}),r(t,{cols:"12",md:"6"},{default:a(()=>[r(v,{modelValue:e(p),"onUpdate:modelValue":i[4]||(i[4]=c=>u(p)?p.value=c:null),label:"Confirm Password",autocomplete:"confirm-password",type:e(f)?"text":"password",placeholder:"Confirm Password","append-inner-icon":e(p)?"tabler-eye-off":"tabler-eye",rules:["requiredValidator"in n?n.requiredValidator:e(m),("confirmedValidator"in n?n.confirmedValidator:e(D))(e(p),e(V))],"onClick:appendInner":i[5]||(i[5]=c=>f.value=!e(f))},null,8,["modelValue","type","append-inner-icon","rules"])]),_:1}),r(t,{cols:"12"},{default:a(()=>[r(A,{type:"submit",onClick:i[6]||(i[6]=c=>e(F)?.validate())},{default:a(()=>[...i[7]||(i[7]=[T(" Submit ",-1)])]),_:1})]),_:1})]),_:1})]),_:1},512)}}},W={__name:"DemoFormValidationSimpleFormValidation",setup(E){const C=d(""),b=d(""),F=d();return(V,p)=>{const h=N;return g(),P(e(B),{ref_key:"refForm",ref:F,onSubmit:R(()=>{},["prevent"])},{default:a(()=>[r(U,null,{default:a(()=>[r(t,{cols:"12",md:"6"},{default:a(()=>[r(h,{modelValue:e(C),"onUpdate:modelValue":p[0]||(p[0]=f=>u(C)?C.value=f:null),label:"First Name",placeholder:"John",rules:["requiredValidator"in V?V.requiredValidator:e(m)]},null,8,["modelValue","rules"])]),_:1}),r(t,{cols:"12",md:"6"},{default:a(()=>[r(h,{modelValue:e(b),"onUpdate:modelValue":p[1]||(p[1]=f=>u(b)?b.value=f:null),label:"Email",placeholder:"john@email.com",rules:["requiredValidator"in V?V.requiredValidator:e(m),"emailValidator"in V?V.emailValidator:e(y)]},null,8,["modelValue","rules"])]),_:1}),r(t,{cols:"12"},{default:a(()=>[r(A,{type:"submit",onClick:p[2]||(p[2]=f=>e(F)?.validate())},{default:a(()=>[...p[3]||(p[3]=[T(" Submit ",-1)])]),_:1})]),_:1})]),_:1})]),_:1},512)}}},X={ts:`<script lang="ts" setup>
import { VForm } from 'vuetify/components/VForm'

const firstName = ref('')
const email = ref('')

const refForm = ref<VForm>()
<\/script>

<template>
  <VForm
    ref="refForm"
    @submit.prevent="() => {}"
  >
    <VRow>
      <VCol
        cols="12"
        md="6"
      >
        <AppTextField
          v-model="firstName"
          label="First Name"
          placeholder="John"
          :rules="[requiredValidator]"
        />
      </VCol>

      <VCol
        cols="12"
        md="6"
      >
        <AppTextField
          v-model="email"
          label="Email"
          placeholder="john@email.com"
          :rules="[requiredValidator, emailValidator]"
        />
      </VCol>

      <VCol cols="12">
        <VBtn
          type="submit"
          @click="refForm?.validate()"
        >
          Submit
        </VBtn>
      </VCol>
    </VRow>
  </VForm>
</template>
`,js:`<script setup>
import { VForm } from 'vuetify/components/VForm'

const firstName = ref('')
const email = ref('')
const refForm = ref()
<\/script>

<template>
  <VForm
    ref="refForm"
    @submit.prevent="() => {}"
  >
    <VRow>
      <VCol
        cols="12"
        md="6"
      >
        <AppTextField
          v-model="firstName"
          label="First Name"
          placeholder="John"
          :rules="[requiredValidator]"
        />
      </VCol>

      <VCol
        cols="12"
        md="6"
      >
        <AppTextField
          v-model="email"
          label="Email"
          placeholder="john@email.com"
          :rules="[requiredValidator, emailValidator]"
        />
      </VCol>

      <VCol cols="12">
        <VBtn
          type="submit"
          @click="refForm?.validate()"
        >
          Submit
        </VBtn>
      </VCol>
    </VRow>
  </VForm>
</template>
`},Z={ts:`<script lang="ts" setup>
import { VForm } from 'vuetify/components/VForm'

const name = ref()
const email = ref()
const refForm = ref<VForm>()
const password = ref()
const confirmPassword = ref()
const isPasswordVisible = ref(false)
const isConfirmPasswordVisible = ref(false)
<\/script>

<template>
  <VForm
    ref="refForm"
    @submit.prevent="() => {}"
  >
    <VRow>
      <VCol
        cols="12"
        md="6"
      >
        <AppTextField
          v-model="name"
          label="Name"
          placeholder="Your Name"
          :rules="[requiredValidator]"
        />
      </VCol>

      <VCol
        cols="12"
        md="6"
      >
        <AppTextField
          v-model="email"
          label="Email"
          placeholder="Your Email"
          :rules="[requiredValidator, emailValidator]"
        />
      </VCol>

      <VCol
        cols="12"
        md="6"
      >
        <AppTextField
          v-model="password"
          label="Password"
          :type="isPasswordVisible ? 'text' : 'password'"
          :append-inner-icon="isPasswordVisible ? 'tabler-eye-off' : 'tabler-eye'"
          placeholder="Enter Password"
          :rules="[requiredValidator, passwordValidator]"
          autocomplete="on"
          @click:append-inner="isPasswordVisible = !isPasswordVisible"
        />
      </VCol>

      <VCol
        cols="12"
        md="6"
      >
        <AppTextField
          v-model="confirmPassword"
          label="Confirm Password"
          autocomplete="confirm-password"
          :type="isConfirmPasswordVisible ? 'text' : 'password'"
          placeholder="Confirm Password"
          :append-inner-icon="confirmPassword ? 'tabler-eye-off' : 'tabler-eye'"
          :rules="[requiredValidator, confirmedValidator(confirmPassword, password)]"
          @click:append-inner="isConfirmPasswordVisible = !isConfirmPasswordVisible"
        />
      </VCol>

      <VCol cols="12">
        <VBtn
          type="submit"
          @click="refForm?.validate()"
        >
          Submit
        </VBtn>
      </VCol>
    </VRow>
  </VForm>
</template>
`,js:`<script setup>
import { VForm } from 'vuetify/components/VForm'

const name = ref()
const email = ref()
const refForm = ref()
const password = ref()
const confirmPassword = ref()
const isPasswordVisible = ref(false)
const isConfirmPasswordVisible = ref(false)
<\/script>

<template>
  <VForm
    ref="refForm"
    @submit.prevent="() => {}"
  >
    <VRow>
      <VCol
        cols="12"
        md="6"
      >
        <AppTextField
          v-model="name"
          label="Name"
          placeholder="Your Name"
          :rules="[requiredValidator]"
        />
      </VCol>

      <VCol
        cols="12"
        md="6"
      >
        <AppTextField
          v-model="email"
          label="Email"
          placeholder="Your Email"
          :rules="[requiredValidator, emailValidator]"
        />
      </VCol>

      <VCol
        cols="12"
        md="6"
      >
        <AppTextField
          v-model="password"
          label="Password"
          :type="isPasswordVisible ? 'text' : 'password'"
          :append-inner-icon="isPasswordVisible ? 'tabler-eye-off' : 'tabler-eye'"
          placeholder="Enter Password"
          :rules="[requiredValidator, passwordValidator]"
          autocomplete="on"
          @click:append-inner="isPasswordVisible = !isPasswordVisible"
        />
      </VCol>

      <VCol
        cols="12"
        md="6"
      >
        <AppTextField
          v-model="confirmPassword"
          label="Confirm Password"
          autocomplete="confirm-password"
          :type="isConfirmPasswordVisible ? 'text' : 'password'"
          placeholder="Confirm Password"
          :append-inner-icon="confirmPassword ? 'tabler-eye-off' : 'tabler-eye'"
          :rules="[requiredValidator, confirmedValidator(confirmPassword, password)]"
          @click:append-inner="isConfirmPasswordVisible = !isConfirmPasswordVisible"
        />
      </VCol>

      <VCol cols="12">
        <VBtn
          type="submit"
          @click="refForm?.validate()"
        >
          Submit
        </VBtn>
      </VCol>
    </VRow>
  </VForm>
</template>
`},_={ts:`<script lang="ts" setup>
import { VForm } from 'vuetify/components/VForm'

const requiredField = ref('')
const numberBetween10to20 = ref('')
const onlyConsistNumber = ref('')
const matchRegularEx = ref('')
const onlyAlphabeticCharacters = ref('')
const specifiedLength = ref('')
const password = ref('')
const digits = ref('')
const repeatPassword = ref('')
const onlyAlphabeticNumbersDashesUnderscores = ref('')
const email = ref('')
const validURL = ref('')
const refForm = ref<VForm>()
<\/script>

<template>
  <VForm
    ref="refForm"
    @submit.prevent
  >
    <VRow>
      <VCol
        cols="12"
        md="6"
      >
        <AppTextField
          v-model="requiredField"
          persistent-placeholder
          placeholder="This field is required"
          :rules="[requiredValidator]"
        />
      </VCol>

      <VCol
        cols="12"
        md="6"
      >
        <AppTextField
          v-model="numberBetween10to20"
          persistent-placeholder
          placeholder="Enter Number between 10 & 20"
          :rules="[requiredValidator, betweenValidator(numberBetween10to20, 10, 20)]"
        />
      </VCol>

      <VCol
        cols="12"
        md="6"
      >
        <AppTextField
          v-model="onlyConsistNumber"
          persistent-placeholder
          placeholder="Must only consist of numbers"
          :rules="[requiredValidator, integerValidator]"
        />
      </VCol>

      <VCol
        cols="12"
        md="6"
      >
        <AppTextField
          v-model="matchRegularEx"
          persistent-placeholder
          placeholder="Must match the specified regular expression : ^([0-9]+)$ - numbers only"
          :rules="[requiredValidator, regexValidator(matchRegularEx, '^([0-9]+)$')]"
        />
      </VCol>

      <VCol
        cols="12"
        md="6"
      >
        <AppTextField
          v-model="onlyAlphabeticCharacters"
          persistent-placeholder
          placeholder="Only alphabetic characters"
          :rules="[requiredValidator, alphaValidator]"
        />
      </VCol>

      <VCol
        cols="12"
        md="6"
      >
        <AppTextField
          v-model="specifiedLength"
          persistent-placeholder
          placeholder="Length must be exactly 3 characters."
          :rules="[requiredValidator, lengthValidator(specifiedLength, 3)]"
        />
      </VCol>

      <VCol
        cols="12"
        md="6"
      >
        <AppTextField
          v-model="password"
          persistent-placeholder
          placeholder="Password Input Field"
          type="password"
          :rules="[requiredValidator, passwordValidator]"
          autocomplete="on"
        />
      </VCol>

      <VCol
        cols="12"
        md="6"
      >
        <AppTextField
          v-model="digits"
          persistent-placeholder
          placeholder="The digits field must be numeric and exactly contain 3 digits"
          :rules="[requiredValidator, lengthValidator(digits, 3), integerValidator]"
        />
      </VCol>

      <VCol
        cols="12"
        md="6"
      >
        <AppTextField
          v-model="repeatPassword"
          persistent-placeholder
          placeholder="Repeat password must match"
          type="password"
          :rules="[requiredValidator, confirmedValidator(repeatPassword, password)]"
          autocomplete="on"
        />
      </VCol>

      <VCol
        cols="12"
        md="6"
      >
        <AppTextField
          v-model="onlyAlphabeticNumbersDashesUnderscores"
          persistent-placeholder
          placeholder="Only alphabetic characters, numbers, dashes or underscores"
          :rules="[requiredValidator, alphaDashValidator]"
        />
      </VCol>

      <VCol
        cols="12"
        md="6"
      >
        <AppTextField
          v-model="email"
          persistent-placeholder
          placeholder="Must be a valid email"
          :rules="[requiredValidator, emailValidator]"
        />
      </VCol>

      <VCol
        cols="12"
        md="6"
      >
        <AppTextField
          v-model="validURL"
          persistent-placeholder
          placeholder="Must be a valid url"
          :rules="[requiredValidator, urlValidator]"
        />
      </VCol>

      <VCol cols="12">
        <VBtn
          type="submit"
          @click="refForm?.validate()"
        >
          Submit
        </VBtn>
      </VCol>
    </VRow>
  </VForm>
</template>
`,js:`<script setup>
import { VForm } from 'vuetify/components/VForm'

const requiredField = ref('')
const numberBetween10to20 = ref('')
const onlyConsistNumber = ref('')
const matchRegularEx = ref('')
const onlyAlphabeticCharacters = ref('')
const specifiedLength = ref('')
const password = ref('')
const digits = ref('')
const repeatPassword = ref('')
const onlyAlphabeticNumbersDashesUnderscores = ref('')
const email = ref('')
const validURL = ref('')
const refForm = ref()
<\/script>

<template>
  <VForm
    ref="refForm"
    @submit.prevent
  >
    <VRow>
      <VCol
        cols="12"
        md="6"
      >
        <AppTextField
          v-model="requiredField"
          persistent-placeholder
          placeholder="This field is required"
          :rules="[requiredValidator]"
        />
      </VCol>

      <VCol
        cols="12"
        md="6"
      >
        <AppTextField
          v-model="numberBetween10to20"
          persistent-placeholder
          placeholder="Enter Number between 10 & 20"
          :rules="[requiredValidator, betweenValidator(numberBetween10to20, 10, 20)]"
        />
      </VCol>

      <VCol
        cols="12"
        md="6"
      >
        <AppTextField
          v-model="onlyConsistNumber"
          persistent-placeholder
          placeholder="Must only consist of numbers"
          :rules="[requiredValidator, integerValidator]"
        />
      </VCol>

      <VCol
        cols="12"
        md="6"
      >
        <AppTextField
          v-model="matchRegularEx"
          persistent-placeholder
          placeholder="Must match the specified regular expression : ^([0-9]+)$ - numbers only"
          :rules="[requiredValidator, regexValidator(matchRegularEx, '^([0-9]+)$')]"
        />
      </VCol>

      <VCol
        cols="12"
        md="6"
      >
        <AppTextField
          v-model="onlyAlphabeticCharacters"
          persistent-placeholder
          placeholder="Only alphabetic characters"
          :rules="[requiredValidator, alphaValidator]"
        />
      </VCol>

      <VCol
        cols="12"
        md="6"
      >
        <AppTextField
          v-model="specifiedLength"
          persistent-placeholder
          placeholder="Length must be exactly 3 characters."
          :rules="[requiredValidator, lengthValidator(specifiedLength, 3)]"
        />
      </VCol>

      <VCol
        cols="12"
        md="6"
      >
        <AppTextField
          v-model="password"
          persistent-placeholder
          placeholder="Password Input Field"
          type="password"
          :rules="[requiredValidator, passwordValidator]"
          autocomplete="on"
        />
      </VCol>

      <VCol
        cols="12"
        md="6"
      >
        <AppTextField
          v-model="digits"
          persistent-placeholder
          placeholder="The digits field must be numeric and exactly contain 3 digits"
          :rules="[requiredValidator, lengthValidator(digits, 3), integerValidator]"
        />
      </VCol>

      <VCol
        cols="12"
        md="6"
      >
        <AppTextField
          v-model="repeatPassword"
          persistent-placeholder
          placeholder="Repeat password must match"
          type="password"
          :rules="[requiredValidator, confirmedValidator(repeatPassword, password)]"
          autocomplete="on"
        />
      </VCol>

      <VCol
        cols="12"
        md="6"
      >
        <AppTextField
          v-model="onlyAlphabeticNumbersDashesUnderscores"
          persistent-placeholder
          placeholder="Only alphabetic characters, numbers, dashes or underscores"
          :rules="[requiredValidator, alphaDashValidator]"
        />
      </VCol>

      <VCol
        cols="12"
        md="6"
      >
        <AppTextField
          v-model="email"
          persistent-placeholder
          placeholder="Must be a valid email"
          :rules="[requiredValidator, emailValidator]"
        />
      </VCol>

      <VCol
        cols="12"
        md="6"
      >
        <AppTextField
          v-model="validURL"
          persistent-placeholder
          placeholder="Must be a valid url"
          :rules="[requiredValidator, urlValidator]"
        />
      </VCol>

      <VCol cols="12">
        <VBtn
          type="submit"
          @click="refForm?.validate()"
        >
          Submit
        </VBtn>
      </VCol>
    </VRow>
  </VForm>
</template>
`};export{W as _,Q as a,_ as b,K as c,X as s,Z as v};
