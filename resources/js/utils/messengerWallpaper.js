export const WALLPAPER_PRESETS = [
  { value: null, label: 'Default', swatch: 'transparent' },
  { value: 'mint', label: 'Mint', swatch: 'linear-gradient(135deg, #d9fdd3, #b8e6cf)' },
  { value: 'sky', label: 'Sky', swatch: 'linear-gradient(135deg, #d7f2ff, #bfd8ff)' },
  { value: 'sand', label: 'Sand', swatch: 'linear-gradient(135deg, #f7e7c6, #efd7b8)' },
  { value: 'lavender', label: 'Lavender', swatch: 'linear-gradient(135deg, #e9ddff, #d6ccff)' },
  { value: '#1f2c34', label: 'Slate', swatch: '#1f2c34' },
]

const GRADIENTS = {
  mint: 'linear-gradient(135deg, rgba(217, 253, 211, 0.92), rgba(184, 230, 207, 0.92))',
  sky: 'linear-gradient(135deg, rgba(215, 242, 255, 0.92), rgba(191, 216, 255, 0.92))',
  sand: 'linear-gradient(135deg, rgba(247, 231, 198, 0.92), rgba(239, 215, 184, 0.92))',
  lavender: 'linear-gradient(135deg, rgba(233, 221, 255, 0.92), rgba(214, 204, 255, 0.92))',
}

export const resolveWallpaper = (conversation, preferences) => {
  const prefs = preferences && typeof preferences === 'object' ? preferences : {}
  const conversationId = conversation?.id == null ? null : String(conversation.id)
  const conversationPrefs = conversationId == null ? null : prefs.conversations?.[conversationId]

  return conversationPrefs?.wallpaper ?? conversation?.wallpaper ?? conversation?.group_wallpaper ?? null
}

export const wallpaperStyle = wallpaper => {
  if (!wallpaper || wallpaper === 'default' || wallpaper === 'none')
    return null

  if (/^#[0-9a-f]{6}$/i.test(String(wallpaper))) {
    return {
      backgroundColor: String(wallpaper),
      backgroundImage: 'none',
    }
  }

  const gradient = GRADIENTS[String(wallpaper)]
  if (gradient) {
    return {
      backgroundImage: gradient,
      backgroundColor: 'transparent',
    }
  }

  return null
}
