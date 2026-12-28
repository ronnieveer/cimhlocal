const asArray = value => (Array.isArray(value) ? value : [])
const asObject = value => (value && typeof value === 'object' && !Array.isArray(value) ? value : {})
const toId = value => (value == null ? null : String(value))

const toNumber = value => {
  const number = Number(value)

  return Number.isFinite(number) ? number : 0
}

export const DELIVERY_STATES = {
  sent: { icon: 'tabler-check', color: '#1E88E5', label: 'Sent' },
  delivered: { icon: 'tabler-checks', color: '#1E88E5', label: 'Delivered' },
  seen: { icon: 'tabler-checks', color: '#28C76F', label: 'Seen' },
}

export const normalizeDeliveryReceipts = receipts => {
  const values = Array.isArray(receipts)
    ? receipts
    : Object.values(asObject(receipts))

  return values.reduce((result, receipt) => {
    const userId = toId(asObject(receipt).user_id)

    if (userId)
      result[userId] = asObject(receipt)

    return result
  }, {})
}

const activeRecipients = (conversation, currentUserId) => asArray(conversation?.participants)
  .filter(participant => participant?.status == null || Number(participant.status) === 1)
  .map(participant => toId(participant.user_id ?? participant.user?.id))
  .filter(id => id && id !== currentUserId)

const hasSeen = (receipt, messageId) => {
  const lastRead = toNumber(receipt?.last_read_message_id)

  return messageId > 0 && lastRead > 0 && lastRead >= messageId
}

export const resolveMessageDelivery = ({ message, conversation, currentUserId, onlineUserIds = [] }) => {
  const senderId = toId(message?.sender_user_id ?? message?.sender?.id)
  if (!currentUserId || senderId !== String(currentUserId))
    return null

  const recipients = activeRecipients(conversation, String(currentUserId))
  if (!recipients.length)
    return DELIVERY_STATES.seen

  const receipts = normalizeDeliveryReceipts(conversation?.read_receipts)
  const online = new Set(asArray(onlineUserIds).map(toId).filter(Boolean))
  const messageId = toNumber(message?.id)
  const readers = recipients.filter(id => hasSeen(receipts[id], messageId))

  const allSeen = conversation?.type === 'group'
    ? readers.length === recipients.length
    : readers.length > 0

  const delivered = recipients.some(id => online.has(id))

  if (allSeen)
    return DELIVERY_STATES.seen
  if (delivered)
    return DELIVERY_STATES.delivered

  return DELIVERY_STATES.sent
}
