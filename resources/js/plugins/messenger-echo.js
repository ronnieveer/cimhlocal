import Echo from 'laravel-echo'
import Pusher from 'pusher-js'

const getCookie = name => {
  if (typeof document === 'undefined')
    return ''

  const prefix = `${name}=`
  const found = document.cookie.split('; ').find(part => part.startsWith(prefix))

  return found ? found.slice(prefix.length) : ''
}

const getXsrfToken = () => {
  const cookie = useCookie('XSRF-TOKEN').value || getCookie('XSRF-TOKEN')

  try {
    return decodeURIComponent(cookie)
  }
  catch {
    return cookie
  }
}

const resolveScheme = () => (import.meta.env.VITE_REVERB_SCHEME || 'http').toLowerCase()

const LOCAL_HOSTS = ['localhost', '127.0.0.1', '::1', '0.0.0.0']

// Herd, Valet, Laragon and local dev servers serve trusted-host TLDs. Reverb
// is usually not running there, and a failed WebSocket attempt logs a browser
// console error on every retry, so realtime stays off unless asked for.
const isLocalHost = () => {
  const host = window.location.hostname

  return LOCAL_HOSTS.includes(host)
    || host.endsWith('.test')
    || host.endsWith('.local')
    || host.endsWith('.localhost')
}

const shouldEnableRealtime = () => {
  const key = import.meta.env.VITE_REVERB_APP_KEY
  if (!key)
    return false

  // VITE_REVERB_ENABLED is the explicit switch: "true" forces a connection
  // (e.g. running Reverb locally), "false" disables it everywhere.
  const explicit = String(import.meta.env.VITE_REVERB_ENABLED ?? '').toLowerCase()
  if (explicit === 'true')
    return true
  if (explicit === 'false')
    return false

  return import.meta.env.PROD && !isLocalHost()
}

// Pusher reconnects forever by default; a stopped Reverb server would keep
// logging connection errors. Give it a few attempts, then stop quietly.
const MAX_UNAVAILABLE_RETRIES = 3
const UNAVAILABLE_TIMEOUT_MS = 5000

const buildEchoConfig = () => {
  if (!shouldEnableRealtime())
    return null

  const key = import.meta.env.VITE_REVERB_APP_KEY
  const scheme = resolveScheme()

  return {
    broadcaster: 'reverb',
    key,
    wsHost: import.meta.env.VITE_REVERB_HOST || window.location.hostname,
    wsPort: Number(import.meta.env.VITE_REVERB_PORT || 8080),
    wssPort: Number(import.meta.env.VITE_REVERB_PORT || 8080),
    forceTLS: scheme === 'https',
    enabledTransports: ['ws', 'wss'],
    unavailableTimeout: UNAVAILABLE_TIMEOUT_MS,
    authEndpoint: '/api/broadcasting/auth',
    withCredentials: true,
    authorizer: channel => ({
      authorize: (socketId, callback) => {
        void fetch('/api/broadcasting/auth', {
          method: 'POST',
          credentials: 'same-origin',
          headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': getXsrfToken(),
          },
          body: JSON.stringify({
            // eslint-disable-next-line camelcase
            socket_id: socketId,
            // eslint-disable-next-line camelcase
            channel_name: channel.name,
          }),
        })
          .then(async response => {
            if (!response.ok)
              throw new Error(`Broadcast auth failed (${response.status})`)

            return await response.json()
          })
          .then(data => {
            // Echo's authorizer requires a Node-style callback after the async auth request.
            // eslint-disable-next-line promise/no-callback-in-promise
            callback(null, data)
          })
          .catch(error => {
            // eslint-disable-next-line promise/no-callback-in-promise
            callback(true, error)
          })
      },
    }),
  }
}

export default function (app) {
  if (typeof window === 'undefined')
    return

  window.Pusher = Pusher
  Pusher.logToConsole = false

  const config = buildEchoConfig()
  if (!config)
    return

  try {
    const echo = new Echo(config)

    // Messenger realtime is optional; Reverb may not be running in local/dev.
    // Disable noisy auto-reconnect errors and fail quietly.
    const connector = echo.connector?.pusher
    const connection = connector?.connection
    if (connection?.unbind) {
      connection.unbind('error')
      connection.bind('error', () => {})
    }
    if (connection?.bind) {
      // Stop retrying once the server has been unreachable for a few attempts
      // so a stopped Reverb server does not spam the browser console.
      let unavailableRetries = 0
      connection.bind('unavailable', () => {
        unavailableRetries += 1

        if (unavailableRetries >= MAX_UNAVAILABLE_RETRIES)
          echo.disconnect?.()
      })
      connection.bind('failed', () => {})
    }

    window.Echo = echo
    app.config.globalProperties.$echo = echo
  }
  catch {
    // Leave window.Echo unset so messenger falls back to non-realtime behavior.
  }
}
