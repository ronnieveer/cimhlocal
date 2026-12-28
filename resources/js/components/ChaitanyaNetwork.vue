<script setup>
const props = defineProps({
  compact: {
    type: Boolean,
    default: false,
  },
})

const center = { x: 500, y: 350 }
const centerRadius = 112

const nodeW = 160
const nodeH = 58

const modules = [
  { id: 'patients', label: 'PATIENTS', icon: 'patients', x: 500, y: 78, color: 'var(--ch-patients)', accent: 'var(--ch-patients-accent)' },
  { id: 'doctors', label: 'DOCTORS', icon: 'doctors', x: 760, y: 130, color: 'var(--ch-doctors)', accent: 'var(--ch-doctors-accent)' },
  { id: 'hr', label: 'HR', icon: 'hr', x: 900, y: 320, color: 'var(--ch-hr)', accent: 'var(--ch-hr-accent)' },
  { id: 'payroll', label: 'PAYROLL', icon: 'payroll', x: 835, y: 540, color: 'var(--ch-payroll)', accent: 'var(--ch-payroll-accent)' },
  { id: 'accounting', label: 'ACCOUNTING', icon: 'accounting', x: 620, y: 635, color: 'var(--ch-accounting)', accent: 'var(--ch-accounting-accent)' },
  { id: 'billing', label: 'BILLING', icon: 'billing', x: 380, y: 635, color: 'var(--ch-billing)', accent: 'var(--ch-billing-accent)' },
  { id: 'medicine', label: 'MEDICINE', icon: 'medicine', x: 165, y: 540, color: 'var(--ch-medicine)', accent: 'var(--ch-medicine-accent)' },
  { id: 'suppliers', label: 'SUPPLIERS', icon: 'suppliers', x: 100, y: 320, color: 'var(--ch-suppliers)', accent: 'var(--ch-suppliers-accent)' },
  { id: 'reports', label: 'REPORTS', icon: 'reports', x: 240, y: 130, color: 'var(--ch-reports)', accent: 'var(--ch-reports-accent)' },
]

// Stop the connector on the outer box border instead of at the label inside it.
const boxEdge = m => {
  const dx = center.x - m.x
  const dy = center.y - m.y
  const halfW = nodeW / 2
  const halfH = nodeH / 2
  const tx = dx === 0 ? Infinity : halfW / Math.abs(dx)
  const ty = dy === 0 ? Infinity : halfH / Math.abs(dy)
  const t = Math.min(tx, ty)

  return { x: m.x + dx * t, y: m.y + dy * t }
}

const coreEdge = moduleEdge => {
  const dx = moduleEdge.x - center.x
  const dy = moduleEdge.y - center.y
  const len = Math.hypot(dx, dy) || 1

  return {
    x: center.x + (dx / len) * centerRadius,
    y: center.y + (dy / len) * centerRadius,
  }
}

const connection = m => {
  const outer = boxEdge(m)
  const inner = coreEdge(outer)
  const dx = outer.x - inner.x
  const dy = outer.y - inner.y
  const mx = (outer.x + inner.x) / 2
  const my = (outer.y + inner.y) / 2
  const len = Math.hypot(dx, dy) || 1

  // Perpendicular offset for a gentle curve; alternate direction by position.
  const curve = ((m.x + m.y) % 2 === 0 ? 1 : -1) * 42
  const cx = mx - (dy / len) * curve
  const cy = my + (dx / len) * curve

  return {
    outer,
    inner,
    d: `M ${outer.x} ${outer.y} Q ${cx} ${cy} ${inner.x} ${inner.y}`,
  }
}

const paths = modules.map((m, i) => ({
  ...m,
  ...connection(m),
  gradientId: `ch-line-${m.id}`,
  delay: `${(i * 0.55).toFixed(2)}s`,
  dur: `${(6.5 + (i % 3) * 0.9).toFixed(2)}s`,
  particleDur: `${(4.8 + (i % 4) * 0.7).toFixed(2)}s`,
}))

const iconPaths = {
  patients: 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 7a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm13 14v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75',
  doctors: 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 0 0 3-3v-7a3 3 0 0 0-3-3H6a3 3 0 0 0-3 3v7a3 3 0 0 0 3 3Z',
  hr: 'M17 20h5v-2a3 3 0 0 0-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 0 1 5.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 0 1 9.288 0M15 7a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z',
  payroll: 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8V7m0 10v1m-7-6a7 7 0 1 0 14 0 7 7 0 0 0-14 0Z',
  accounting: 'M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5.586l5.414 5.414V19a2 2 0 0 1-2 2Z',
  billing: 'M9 5H7a2 2 0 0 0-2 2v12l3-2 3 2 3-2 3 2V7a2 2 0 0 0-2-2h-2M9 5a2 2 0 0 0 2 2h2a2 2 0 0 0 2-2M9 5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2m-6 7h6m-6 4h4',
  medicine: 'M9 3h6l1 7H8l1-7Zm-1 7h8v8a3 3 0 0 1-3 3h-2a3 3 0 0 1-3-3v-8Zm4 2v4m-2-2h4',
  suppliers: 'M8 7h8l4 5v5a2 2 0 0 1-2 2h-1m-4 0H9m-4 0H4a2 2 0 0 1-2-2v-5l4-5h2m8 0V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2m12 10a2 2 0 1 1-4 0 2 2 0 0 1 4 0Zm-10 0a2 2 0 1 1-4 0 2 2 0 0 1 4 0Z',
  reports: 'M9 19v-6m3 6V9m3 10v-4m4 4H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2Z',
}
</script>

<template>
  <div
    class="ch-network"
    :class="{ 'ch-network--compact': compact }"
    aria-hidden="true"
  >
    <svg
      class="ch-network__svg"
      viewBox="0 0 1000 700"
      xmlns="http://www.w3.org/2000/svg"
      role="img"
    >
      <defs>
        <linearGradient
          v-for="p in paths"
          :id="p.gradientId"
          :key="p.gradientId"
          gradientUnits="userSpaceOnUse"
          :x1="p.outer.x"
          :y1="p.outer.y"
          :x2="p.inner.x"
          :y2="p.inner.y"
        >
          <stop
            offset="0%"
            :stop-color="p.color"
            stop-opacity="0.35"
          />
          <stop
            offset="35%"
            :stop-color="p.color"
            stop-opacity="1"
          />
          <stop
            offset="100%"
            :stop-color="p.accent"
            stop-opacity="0.55"
          />
        </linearGradient>
        <linearGradient
          id="ch-core"
          x1="0%"
          y1="0%"
          x2="100%"
          y2="100%"
        >
          <stop
            offset="0%"
            stop-color="rgb(var(--v-theme-info))"
          />
          <stop
            offset="50%"
            stop-color="rgb(var(--v-theme-primary))"
          />
          <stop
            offset="100%"
            stop-color="var(--ch-accent-alt)"
          />
        </linearGradient>
        <radialGradient
          id="ch-core-fill"
          cx="35%"
          cy="30%"
          r="75%"
        >
          <stop
            offset="0%"
            stop-color="var(--ch-core-fill-start)"
            stop-opacity="0.97"
          />
          <stop
            offset="100%"
            stop-color="var(--ch-core-fill-end)"
            stop-opacity="0.98"
          />
        </radialGradient>
        <radialGradient
          id="ch-bg-glow"
          cx="50%"
          cy="50%"
          r="50%"
        >
          <stop
            offset="0%"
            stop-color="rgb(var(--v-theme-info))"
            stop-opacity="0.16"
          />
          <stop
            offset="55%"
            stop-color="rgb(var(--v-theme-primary))"
            stop-opacity="0.08"
          />
          <stop
            offset="100%"
            stop-color="rgb(var(--v-theme-primary))"
            stop-opacity="0"
          />
        </radialGradient>
        <filter
          id="ch-glow"
          x="-30%"
          y="-30%"
          width="160%"
          height="160%"
        >
          <feGaussianBlur
            stdDeviation="6"
            result="blur"
          />
          <feMerge>
            <feMergeNode in="blur" />
            <feMergeNode in="SourceGraphic" />
          </feMerge>
        </filter>
        <filter
          id="ch-soft-glow"
          x="-20%"
          y="-20%"
          width="140%"
          height="140%"
        >
          <feGaussianBlur
            stdDeviation="2.5"
            result="blur"
          />
          <feMerge>
            <feMergeNode in="blur" />
            <feMergeNode in="SourceGraphic" />
          </feMerge>
        </filter>
        <filter
          id="ch-particle-glow"
          x="-100%"
          y="-100%"
          width="300%"
          height="300%"
        >
          <feGaussianBlur
            stdDeviation="3"
            result="blur"
          />
          <feMerge>
            <feMergeNode in="blur" />
            <feMergeNode in="SourceGraphic" />
          </feMerge>
        </filter>
      </defs>

      <!-- Ambient background glow -->
      <ellipse
        cx="500"
        cy="350"
        rx="340"
        ry="260"
        fill="url(#ch-bg-glow)"
        class="ch-network__ambient"
      />

      <!-- Decorative rings -->
      <circle
        cx="500"
        cy="350"
        r="250"
        fill="none"
        stroke="var(--ch-ring-a)"
        stroke-opacity="0.1"
        stroke-width="1"
        stroke-dasharray="6 10"
        class="ch-network__ring ch-network__ring--outer"
      />
      <circle
        cx="500"
        cy="350"
        r="165"
        fill="none"
        stroke="var(--ch-ring-b)"
        stroke-opacity="0.12"
        stroke-width="1"
        stroke-dasharray="4 8"
        class="ch-network__ring ch-network__ring--inner"
      />

      <!-- Connection lines -->
      <g
        v-for="p in paths"
        :key="`line-${p.id}`"
      >
        <!-- Base track -->
        <path
          :d="p.d"
          fill="none"
          :stroke="p.color"
          stroke-opacity="var(--ch-line-track-opacity)"
          stroke-width="1.5"
        />
        <!-- Animated flowing line -->
        <path
          :d="p.d"
          fill="none"
          :stroke="`url(#${p.gradientId})`"
          stroke-width="2"
          stroke-linecap="round"
          class="ch-network__flow"
          :style="{ animationDelay: p.delay, animationDuration: p.dur }"
        />
        <!-- Traveling particle -->
        <circle
          r="3.5"
          :fill="p.accent"
          class="ch-network__particle"
          :style="{ offsetPath: `path('${p.d}')`, animationDelay: p.delay, animationDuration: p.particleDur }"
          filter="url(#ch-particle-glow)"
        />
        <!-- Secondary smaller particle -->
        <circle
          r="2"
          :fill="p.color"
          class="ch-network__particle ch-network__particle--small"
          :style="{ offsetPath: `path('${p.d}')`, animationDelay: `calc(${p.delay} + ${p.particleDur} / 2)`, animationDuration: p.particleDur }"
          filter="url(#ch-particle-glow)"
        />
      </g>

      <!-- Module nodes -->
      <g
        v-for="m in modules"
        :key="m.id"
        class="ch-network__module"
      >
        <g :transform="`translate(${m.x - nodeW / 2}, ${m.y - nodeH / 2})`">
          <rect
            x="0"
            y="0"
            :width="nodeW"
            :height="nodeH"
            rx="14"
            fill="var(--ch-node-fill)"
            stroke="var(--ch-node-stroke)"
            stroke-width="1"
          />
          <rect
            x="0.5"
            y="0.5"
            :width="nodeW - 1"
            :height="nodeH - 1"
            rx="13.5"
            fill="none"
            :stroke="m.color"
            stroke-opacity="var(--ch-node-accent-opacity)"
            stroke-width="1"
          />
          <!-- Icon container -->
          <rect
            x="10"
            y="13"
            width="32"
            height="32"
            rx="9"
            :fill="m.color"
            fill-opacity="0.12"
            :stroke="m.color"
            stroke-opacity="0.36"
            stroke-width="0.8"
          />
          <g
            transform="translate(14, 17)"
            :stroke="m.accent"
            stroke-width="1.5"
            fill="none"
            stroke-linecap="round"
            stroke-linejoin="round"
          >
            <path :d="iconPaths[m.icon]" />
          </g>
          <!-- Label -->
          <text
            x="54"
            y="35"
            fill="var(--ch-text)"
            font-size="11"
            font-weight="700"
            letter-spacing="0.6"
            font-family="Inter, system-ui, -apple-system, sans-serif"
          >{{ m.label }}</text>
          <!-- Status dot -->
          <circle
            :cx="nodeW - 14"
            cy="14"
            r="3"
            :fill="m.color"
            class="ch-network__status-dot"
          />
        </g>
      </g>

      <!-- Central node -->
      <g class="ch-network__center">
        <!-- Outer glow ring -->
        <circle
          cx="500"
          cy="350"
          r="128"
          fill="none"
          stroke="url(#ch-core)"
          stroke-opacity="0.28"
          stroke-width="1.5"
          class="ch-network__pulse-ring"
        />
        <circle
          cx="500"
          cy="350"
          r="118"
          fill="none"
          stroke="rgb(var(--v-theme-info))"
          stroke-opacity="0.14"
          stroke-width="10"
          filter="url(#ch-glow)"
          class="ch-network__pulse-glow"
        />

        <!-- Core circle -->
        <circle
          cx="500"
          cy="350"
          r="108"
          fill="url(#ch-core-fill)"
          stroke="url(#ch-core)"
          stroke-width="2"
        />
        <circle
          cx="500"
          cy="350"
          r="100"
          fill="none"
          stroke="var(--ch-divider)"
          stroke-width="1"
        />

        <!-- Inner decorative ring -->
        <circle
          cx="500"
          cy="350"
          r="84"
          fill="none"
          stroke="var(--ch-ring-a)"
          stroke-opacity="0.2"
          stroke-width="1"
          stroke-dasharray="3 5"
        />

        <!-- Logo mark (cross/medical + network hint) -->
        <g
          transform="translate(482, 286)"
          filter="url(#ch-soft-glow)"
        >
          <path
            d="M16 2v10h10v8H16v10H8V20H-2v-8H8V2h8Z"
            fill="url(#ch-core)"
            opacity="0.95"
            transform="translate(2,0) scale(0.9)"
          />
        </g>

        <!-- Text -->
        <text
          x="500"
          y="352"
          text-anchor="middle"
          fill="var(--ch-core-title)"
          font-size="23"
          font-weight="800"
          letter-spacing="1.8"
          font-family="Inter, system-ui, -apple-system, sans-serif"
        >CHAITANYA</text>
        <rect
          x="410"
          y="360"
          width="180"
          height="22"
          rx="11"
          fill="var(--ch-subtitle-fill)"
        />
        <text
          x="500"
          y="375"
          text-anchor="middle"
          fill="var(--ch-text-muted)"
          font-size="9.5"
          font-weight="600"
          letter-spacing="0.4"
          font-family="Inter, system-ui, -apple-system, sans-serif"
        >Hospital Management System</text>

        <!-- Status pill -->
        <g transform="translate(446, 390)">
          <rect
            x="0"
            y="0"
            width="108"
            height="24"
            rx="12"
            fill="var(--ch-status-fill)"
            stroke="var(--ch-status-stroke)"
            stroke-width="1"
          />
          <circle
            cx="15"
            cy="12"
            r="3.5"
            fill="var(--ch-status-dot)"
            class="ch-network__online-dot"
          />
          <text
            x="54"
            y="15.5"
            text-anchor="middle"
            fill="var(--ch-status-text)"
            font-size="8.5"
            font-weight="700"
            letter-spacing="1"
            font-family="Inter, system-ui, -apple-system, sans-serif"
          >SYSTEM ONLINE</text>
        </g>
      </g>
    </svg>
  </div>
</template>

<style scoped>
.ch-network {
  --ch-node-fill: rgba(15, 23, 42, 0.74);
  --ch-node-stroke: rgba(148, 163, 184, 0.22);
  --ch-node-accent-opacity: 0.24;
  --ch-text: #e2e8f0;
  --ch-text-muted: #94a3b8;
  --ch-core-title: #f8fafc;
  --ch-core-fill-start: #1e3a5f;
  --ch-core-fill-end: #0b1220;
  --ch-divider: rgba(255, 255, 255, 0.08);
  --ch-ring-a: #38bdf8;
  --ch-ring-b: #818cf8;
  --ch-accent-alt: #14b8a6;
  --ch-subtitle-fill: rgba(148, 163, 184, 0.14);
  --ch-status-fill: rgba(16, 185, 129, 0.14);
  --ch-status-stroke: rgba(16, 185, 129, 0.38);
  --ch-status-dot: #34d399;
  --ch-status-text: #6ee7b7;
  --ch-line-track-opacity: 0.18;
  --ch-caption: rgba(203, 213, 225, 0.9);

  --ch-patients: #38bdf8;
  --ch-patients-accent: #7dd3fc;
  --ch-doctors: #a78bfa;
  --ch-doctors-accent: #c4b5fd;
  --ch-hr: #f472b6;
  --ch-hr-accent: #f9a8d4;
  --ch-payroll: #fbbf24;
  --ch-payroll-accent: #fcd34d;
  --ch-accounting: #34d399;
  --ch-accounting-accent: #6ee7b7;
  --ch-billing: #22d3ee;
  --ch-billing-accent: #67e8f9;
  --ch-medicine: #818cf8;
  --ch-medicine-accent: #a5b4fc;
  --ch-suppliers: #2dd4bf;
  --ch-suppliers-accent: #5eead4;
  --ch-reports: #fb7185;
  --ch-reports-accent: #fda4af;

  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  width: 100%;
  max-width: 980px;
  padding: 1rem;
  margin-inline: auto;
  pointer-events: none;
  user-select: none;
}

:global(.v-theme--light .ch-network) {
  --ch-node-fill: rgba(255, 255, 255, 0.92);
  --ch-node-stroke: rgba(47, 43, 61, 0.14);
  --ch-node-accent-opacity: 0.34;
  --ch-text: #2f2b3d;
  --ch-text-muted: #616161;
  --ch-core-title: #2f2b3d;
  --ch-core-fill-start: rgba(255, 255, 255, 0.98);
  --ch-core-fill-end: rgba(248, 247, 250, 0.98);
  --ch-divider: rgba(47, 43, 61, 0.1);
  --ch-ring-a: rgb(var(--v-theme-primary));
  --ch-ring-b: rgb(var(--v-theme-info));
  --ch-accent-alt: rgb(var(--v-theme-success));
  --ch-subtitle-fill: rgba(47, 43, 61, 0.06);
  --ch-status-fill: rgba(40, 199, 111, 0.12);
  --ch-status-stroke: rgba(40, 199, 111, 0.42);
  --ch-status-dot: rgb(var(--v-theme-success));
  --ch-status-text: #1b8f4b;
  --ch-line-track-opacity: 0.24;
  --ch-caption: rgba(97, 97, 97, 0.9);

  --ch-patients: #0284c7;
  --ch-patients-accent: #0369a1;
  --ch-doctors: #7c3aed;
  --ch-doctors-accent: #6d28d9;
  --ch-hr: #db2777;
  --ch-hr-accent: #be185d;
  --ch-payroll: #b45309;
  --ch-payroll-accent: #92400e;
  --ch-accounting: #059669;
  --ch-accounting-accent: #047857;
  --ch-billing: #0891b2;
  --ch-billing-accent: #0e7490;
  --ch-medicine: #4f46e5;
  --ch-medicine-accent: #4338ca;
  --ch-suppliers: #0d9488;
  --ch-suppliers-accent: #0f766e;
  --ch-reports: #e11d48;
  --ch-reports-accent: #be123c;
}

.ch-network__svg {
  display: block;
  width: 100%;
  height: auto;
  overflow: visible;
}


.ch-network__flow {
  stroke-dasharray: 10 18 4 18;
  stroke-dashoffset: 220;
  animation-name: ch-flow;
  animation-timing-function: linear;
  animation-iteration-count: infinite;
}

.ch-network__particle {
  offset-rotate: 0deg;
  animation-name: ch-travel;
  animation-timing-function: linear;
  animation-iteration-count: infinite;
}

.ch-network__particle--small {
  opacity: 0.75;
}

.ch-network__pulse-ring {
  transform-origin: 500px 350px;
  animation: ch-pulse-ring 3.6s ease-in-out infinite;
}

.ch-network__pulse-glow {
  transform-origin: 500px 350px;
  animation: ch-pulse-glow 3.6s ease-in-out infinite;
}

.ch-network__ambient {
  transform-origin: 500px 350px;
  animation: ch-ambient 6s ease-in-out infinite;
}

.ch-network__online-dot {
  transform-origin: 461px 402px;
  animation: ch-blink 2.2s ease-in-out infinite;
}

.ch-network__status-dot {
  animation: ch-blink 2.8s ease-in-out infinite;
}

.ch-network__ring--outer {
  transform-origin: 500px 350px;
  animation: ch-spin 90s linear infinite;
}

.ch-network__ring--inner {
  transform-origin: 500px 350px;
  animation: ch-spin-rev 70s linear infinite;
}

@keyframes ch-flow {
  to {
    stroke-dashoffset: 0;
  }
}

@keyframes ch-travel {
  from {
    offset-distance: 0%;
    opacity: 0;
  }

  8% {
    opacity: 1;
  }

  92% {
    opacity: 1;
  }

  to {
    offset-distance: 100%;
    opacity: 0;
  }
}

@keyframes ch-pulse-ring {
  0%,
  100% {
    transform: scale(1);
    stroke-opacity: 0.25;
  }

  50% {
    transform: scale(1.05);
    stroke-opacity: 0.5;
  }
}

@keyframes ch-pulse-glow {
  0%,
  100% {
    transform: scale(1);
    opacity: 0.55;
  }

  50% {
    transform: scale(1.08);
    opacity: 1;
  }
}

@keyframes ch-ambient {
  0%,
  100% {
    transform: scale(1);
    opacity: 0.85;
  }

  50% {
    transform: scale(1.06);
    opacity: 1;
  }
}

@keyframes ch-blink {
  0%,
  100% {
    opacity: 1;
  }

  50% {
    opacity: 0.25;
  }
}

@keyframes ch-spin {
  to {
    transform: rotate(360deg);
  }
}

@keyframes ch-spin-rev {
  to {
    transform: rotate(-360deg);
  }
}

.ch-network--compact {
  max-width: 560px;
  padding: 0.5rem 0.5rem 0;
}


@media (max-width: 959px) {
  .ch-network {
    max-width: 620px;
    padding: 0.5rem 0.25rem 0;
  }
}

@media (prefers-reduced-motion: reduce) {
  .ch-network__flow,
  .ch-network__particle,
  .ch-network__pulse-ring,
  .ch-network__pulse-glow,
  .ch-network__ambient,
  .ch-network__online-dot,
  .ch-network__status-dot,
  .ch-network__ring--outer,
  .ch-network__ring--inner {
    animation: none !important;
  }

  .ch-network__flow {
    stroke-dasharray: none;
    stroke-dashoffset: 0;
    opacity: 0.75;
  }

  .ch-network__particle {
    display: none;
  }
}
</style>
