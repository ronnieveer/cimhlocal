import { ref } from 'vue'

const toasts = ref([])
let idCounter = 0
export const TOAST_DURATION = 5000

const dismiss = id => {
  toasts.value = toasts.value.filter(t => t.id !== id)
}

const push = (type, text) => {
  const id = ++idCounter

  toasts.value.push({ id, type, text, paused: false })

  return id
}

export const useToast = () => {
  const hover = (id, active) => {
    // Hover pauses the toast's auto-dismiss countdown (progress bar); leaving
    // resumes it from where it stopped.
    const toast = toasts.value.find(t => t.id === id)

    if (toast)
      toast.paused = active
  }

  return {
    toasts,
    success: text => push('success', text),
    warning: text => push('warning', text),
    error: text => push('error', text),
    info: text => push('info', text),
    hover,
    dismiss,
    TOAST_DURATION,
  }
}