export const aiService = {
  async getConfig() { return await $api('/ai/config') },
  async getConversations() {
    const res = await $api('/ai/conversations')
    
    return Array.isArray(res?.conversations) ? res.conversations : []
  },
  async getConversation(id) { return await $api(`/ai/conversations/${id}`) },
  async send(payload) { return await $api('/ai/chat', { method: 'POST', body: payload }) },
}
