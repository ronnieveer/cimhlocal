import { test, expect } from '@playwright/test'

test.describe('Messenger smoke', () => {
  test('login page loads', async ({ page }) => {
    await page.goto('/login')
    await expect(page).toHaveTitle(/./)
  })
})
