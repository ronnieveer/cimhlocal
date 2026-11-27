<script setup>
import { useToast, TOAST_DURATION } from '@/composables/useToast'

const { toasts, hover, dismiss } = useToast()

const iconMap = {
  success: 'tabler-circle-check',
  error: 'tabler-alert-circle',
  warning: 'tabler-alert-triangle',
  info: 'tabler-info-circle',
}
</script>

<template>
  <Teleport to="body">
    <TransitionGroup
      name="toast"
      tag="div"
      class="toast-host"
    >
      <div
        v-for="t in toasts"
        :key="t.id"
        role="alert"
        class="toast-item"
        :class="[`toast-item--${t.type}`, { 'toast-item--paused': t.paused }]"
        @mouseenter="hover(t.id, true)"
        @mouseleave="hover(t.id, false)"
      >
        <VIcon
          :icon="iconMap[t.type] || 'tabler-info-circle'"
          size="22"
          class="toast-icon"
        />

        <div class="toast-message">
          {{ t.text }}
        </div>

        <IconBtn
          size="small"
          class="toast-close"
          @click="dismiss(t.id)"
        >
          <VIcon
            icon="tabler-x"
            size="18"
          />
        </IconBtn>

        <div
          class="toast-progress"
          :style="{ animationDuration: `${TOAST_DURATION}ms` }"
          @animationend="dismiss(t.id)"
        />
      </div>
    </TransitionGroup>
  </Teleport>
</template>

<style scoped>
.toast-host {
  position: fixed;
  top: 16px;
  right: 16px;
  z-index: 9999;
  max-width: 380px;
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  pointer-events: none;
}

.toast-item {
  display: flex;
  align-items: center;
  gap: 10px;
  width: 100%;
  margin-bottom: 10px;
  padding: 12px 14px;
  border-radius: 10px;
  color: #fff;
  box-shadow: 0 4px 16px rgba(0, 0, 0, 0.18);
  pointer-events: auto;
  position: relative;
  overflow: hidden;
}

.toast-item--success { background-color: rgb(var(--v-theme-success)); }
.toast-item--error { background-color: rgb(var(--v-theme-error)); }
.toast-item--warning { background-color: rgb(var(--v-theme-warning)); }
.toast-item--info { background-color: rgb(var(--v-theme-info)); }

.toast-icon {
  flex: 0 0 auto;
}

.toast-message {
  flex: 1 1 auto;
  font-size: 14px;
  font-weight: 500;
  line-height: 1.4;
}

.toast-close {
  flex: 0 0 auto;
  color: #fff;
  opacity: 0.85;
}

.toast-close:hover {
  opacity: 1;
}

/* Auto-dismiss progress bar ------------------------------------------------
 * A bright bar at the bottom of each toast that shrinks 100% → 0% over
 * TOAST_DURATION (5 s). Hover pauses the animation (animation-play-state
 * paused) and the toast is dismissed automatically on animationend.          */

.toast-progress {
  position: absolute;
  inset-inline: 0;
  bottom: 0;
  height: 4px;
  background-color: rgba(255, 255, 255, 0.4);
  transform-origin: left;
  pointer-events: none;
  animation: toast-progress-shrink linear forwards;
}

.toast-item--paused .toast-progress {
  animation-play-state: paused;
}

@keyframes toast-progress-shrink {
  from { transform: scaleX(1); }
  to { transform: scaleX(0); }
}

/* TransitionGroup animations ---------------------------------------------- */

.toast-enter-active,
.toast-leave-active {
  transition: all 0.25s ease;
}

.toast-enter-from,
.toast-leave-to {
  opacity: 0;
  transform: translateX(16px);
}
</style>