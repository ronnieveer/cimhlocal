import { abilitiesPlugin } from '@casl/vue'
import { ability } from './ability'

export default function (app) {
  // Use the single shared ability instance (also imported by stores/auth.js)
  // so runtime updates via ability.update() stay in sync with $can / v-can.
  ability.update(useCookie('userAbilityRules').value ?? [])

  app.use(abilitiesPlugin, ability, {
    useGlobalProperties: true,
  })
}