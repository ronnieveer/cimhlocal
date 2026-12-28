import { defineStore } from 'pinia'
import { aiService } from '@/services/ai'

export const useAIStore = defineStore('ai', {
  state: () => ({
    config: null,
    conversations: [],
    activeConversation: null,
    messages: [],
    loading: false,
    sending: false,
  }),
  actions: {
    async loadConfig() {
      try { this.config = await aiService.getConfig() } catch { this.config = null }
      
      return this.config
    },
    async loadConversations() {
      this.loading = true
      try { this.conversations = await aiService.getConversations() } finally { this.loading = false }
    },
    async openConversation(conversation) {
      this.activeConversation = conversation
      this.loading = true
      try {
        const res = await aiService.getConversation(conversation.id)

        this.messages = Array.isArray(res?.messages) ? res.messages : []
      } finally { this.loading = false }
    },
    startNew() {
      this.activeConversation = null
      this.messages = []
    },
    async send(message, page = {}) {
      this.sending = true
      try {
        this.messages.push({ id: `tmp-${Date.now()}`, role: 'user', message })

        const res = await aiService.send({ conversation_id: this.activeConversation?.id ?? null, message, page })
        if (res?.conversation) this.activeConversation = res.conversation
        if (res?.assistant_message) this.messages.push(res.assistant_message)
        await this.loadConversations().catch(() => {})
        
        return res
      } finally { this.sending = false }
    },
  },
})
