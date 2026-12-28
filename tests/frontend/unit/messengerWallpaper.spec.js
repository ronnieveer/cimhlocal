/* eslint-disable camelcase */
import { describe, expect, it } from 'vitest'
import { WALLPAPER_PRESETS, resolveWallpaper, wallpaperStyle } from '@/utils/messengerWallpaper'

describe('messengerWallpaper', () => {
  it('prefers a personal conversation wallpaper over the shared group wallpaper', () => {
    const conversation = { id: 7, wallpaper: 'legacy', group_wallpaper: 'sky' }
    const preferences = { conversations: { 7: { wallpaper: 'mint' } } }

    expect(resolveWallpaper(conversation, preferences)).toBe('mint')
  })

  it('falls back to the shared group wallpaper when no personal preference exists', () => {
    expect(resolveWallpaper({ id: 7, group_wallpaper: 'sand' }, { conversations: {} })).toBe('sand')
  })

  it('renders known gradients and hex colours but rejects arbitrary values', () => {
    expect(wallpaperStyle('sky')?.backgroundImage).toContain('linear-gradient')
    expect(wallpaperStyle('#1f2c34')).toEqual({ backgroundColor: '#1f2c34', backgroundImage: 'none' })
    expect(wallpaperStyle('javascript:alert(1)')).toBeNull()
    expect(WALLPAPER_PRESETS.some(preset => preset.value === 'sky')).toBe(true)
  })
})
