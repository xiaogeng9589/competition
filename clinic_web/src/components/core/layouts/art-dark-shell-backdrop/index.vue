<!-- 明暗双模式全画布动态极光毛玻璃背景（Gemini 思考模式风格） -->
<template>
  <div
    class="art-dark-shell-backdrop"
    :class="isDark ? 'is-dark' : 'is-light'"
    aria-hidden="true"
  >
    <div class="aurora-base" />

    <div class="aurora-orbs-layer">
      <span class="aurora-orb aurora-orb--top-blue" />
      <span class="aurora-orb aurora-orb--top-violet" />
      <span class="aurora-orb aurora-orb--top-cyan" />
      <span class="aurora-orb aurora-orb--side-blue" />
      <span class="aurora-orb aurora-orb--center-ribbon" />
      <span class="aurora-orb aurora-orb--center-glow" />
      <span class="aurora-orb aurora-orb--bottom-orchid" />
      <span class="aurora-orb aurora-orb--bottom-aqua" />
      <span class="aurora-shimmer-wave" />
    </div>

    <div class="aurora-glass-veil" />
    <div class="aurora-glass-grain" />
    <div class="aurora-glass-sheen" />
  </div>
</template>

<script setup lang="ts">
  defineOptions({ name: 'ArtDarkShellBackdrop' })

  withDefaults(
    defineProps<{
      isDark?: boolean
    }>(),
    {
      isDark: true
    }
  )
</script>

<style lang="scss" scoped>
  .art-dark-shell-backdrop {
    position: fixed;
    inset: 0;
    z-index: 0;
    overflow: hidden;
    pointer-events: none;
    user-select: none;
    contain: strict;
  }

  .aurora-base {
    position: absolute;
    inset: 0;
    transition: background 0.35s ease;
  }

  .aurora-orbs-layer {
    position: absolute;
    inset: 0;
    transform: translateZ(0);
  }

  .aurora-orb {
    position: absolute;
    display: block;
    border-radius: 50%;
    will-change: transform, opacity;
  }

  /* ==================== 暗黑模式：纯正黑曜石银灰微光毛玻璃（零蓝偏、通透高级） ==================== */
  .art-dark-shell-backdrop.is-dark {
    .aurora-base {
      background:
        radial-gradient(88% 62% at 14% 0%, rgb(244 244 245 / 18%) 0%, transparent 56%),
        radial-gradient(82% 60% at 88% 4%, rgb(212 212 216 / 15%) 0%, transparent 54%),
        radial-gradient(64% 72% at 4% 80%, rgb(161 161 170 / 14%) 0%, transparent 56%),
        linear-gradient(145deg, #09090b 0%, #111114 50%, #0b0b0d 100%);
    }

    .aurora-orbs-layer {
      filter: blur(30px) saturate(0%);
    }

    .aurora-orb {
      mix-blend-mode: screen;
    }

    .aurora-orb--top-blue {
      background: radial-gradient(
        ellipse at center,
        rgb(244 244 245 / 26%) 0%,
        rgb(161 161 170 / 12%) 48%,
        transparent 74%
      );
    }

    .aurora-orb--top-violet {
      background: radial-gradient(
        ellipse at center,
        rgb(212 212 216 / 22%) 0%,
        rgb(113 113 122 / 10%) 48%,
        transparent 74%
      );
    }

    .aurora-orb--top-cyan {
      background: radial-gradient(
        ellipse at center,
        rgb(228 228 231 / 20%) 0%,
        rgb(113 113 122 / 9%) 48%,
        transparent 74%
      );
    }

    .aurora-orb--side-blue {
      background: radial-gradient(
        ellipse at center,
        rgb(180 180 188 / 20%) 0%,
        rgb(113 113 122 / 9%) 48%,
        transparent 74%
      );
    }

    /* 主画布银灰丝绸光带：透射到烟熏磨砂玻璃背后的柔和层次 */
    .aurora-orb--center-ribbon {
      background: radial-gradient(
        ellipse at center,
        rgb(228 228 231 / 16%) 0%,
        rgb(161 161 170 / 8%) 48%,
        transparent 74%
      );
    }

    .aurora-orb--center-glow {
      background: radial-gradient(
        ellipse at center,
        rgb(212 212 216 / 14%) 0%,
        rgb(113 113 122 / 7%) 48%,
        transparent 74%
      );
    }

    .aurora-orb--bottom-orchid {
      background: radial-gradient(
        ellipse at center,
        rgb(161 161 170 / 16%) 0%,
        rgb(82 82 91 / 7%) 48%,
        transparent 74%
      );
    }

    .aurora-orb--bottom-aqua {
      background: radial-gradient(
        ellipse at center,
        rgb(180 180 188 / 15%) 0%,
        rgb(82 82 91 / 7%) 50%,
        transparent 75%
      );
    }

    .aurora-shimmer-wave {
      background: linear-gradient(
        112deg,
        transparent 28%,
        rgb(255 255 255 / 9%) 44%,
        rgb(212 212 216 / 12%) 51%,
        rgb(255 255 255 / 8%) 58%,
        transparent 72%
      );
      opacity: 0.48;
    }

    .aurora-glass-veil {
      background: linear-gradient(
        140deg,
        rgb(9 9 11 / 16%) 0%,
        rgb(7 7 9 / 22%) 50%,
        rgb(9 9 11 / 18%) 100%
      );
      backdrop-filter: blur(22px);
    }

    .aurora-glass-grain {
      mix-blend-mode: overlay;
      opacity: 0.035;
    }

    .aurora-glass-sheen {
      background:
        linear-gradient(180deg, rgb(255 255 255 / 7%) 0%, rgb(255 255 255 / 0%) 14%),
        linear-gradient(90deg, rgb(255 255 255 / 4%) 0%, rgb(255 255 255 / 0%) 10%);
      box-shadow: inset 0 1px 0 rgb(255 255 255 / 11%);
    }
  }

  /* ==================== 日间模式：Gemini 晴空冰晶毛玻璃 ==================== */
  .art-dark-shell-backdrop.is-light {
    .aurora-base {
      background:
        radial-gradient(90% 65% at 14% 0%, rgb(147 197 253 / 46%) 0%, transparent 58%),
        radial-gradient(85% 65% at 88% 4%, rgb(196 181 253 / 42%) 0%, transparent 56%),
        radial-gradient(65% 80% at 0% 78%, rgb(125 211 252 / 40%) 0%, transparent 58%),
        linear-gradient(145deg, #eaf2fc 0%, #dfebfa 50%, #ebeef9 100%);
    }

    .aurora-orbs-layer {
      filter: blur(24px) saturate(148%);
    }

    .aurora-orb {
      mix-blend-mode: normal;
    }

    .aurora-orb--top-blue {
      background: radial-gradient(
        ellipse at center,
        rgb(59 130 246 / 62%) 0%,
        rgb(147 197 253 / 34%) 48%,
        transparent 74%
      );
    }

    .aurora-orb--top-violet {
      background: radial-gradient(
        ellipse at center,
        rgb(139 92 246 / 52%) 0%,
        rgb(196 181 253 / 28%) 48%,
        transparent 74%
      );
    }

    .aurora-orb--top-cyan {
      background: radial-gradient(
        ellipse at center,
        rgb(14 165 233 / 52%) 0%,
        rgb(103 232 249 / 28%) 48%,
        transparent 74%
      );
    }

    .aurora-orb--side-blue {
      background: radial-gradient(
        ellipse at center,
        rgb(96 165 250 / 58%) 0%,
        rgb(147 197 253 / 30%) 48%,
        transparent 74%
      );
    }

    /* 主画布晴空柔光带：透射到白色磨砂玻璃背后的 Gemini 浅蓝紫光晕 */
    .aurora-orb--center-ribbon {
      background: radial-gradient(
        ellipse at center,
        rgb(96 165 250 / 44%) 0%,
        rgb(167 139 250 / 28%) 48%,
        transparent 74%
      );
    }

    .aurora-orb--center-glow {
      background: radial-gradient(
        ellipse at center,
        rgb(56 189 248 / 38%) 0%,
        rgb(192 132 252 / 24%) 48%,
        transparent 74%
      );
    }

    .aurora-orb--bottom-orchid {
      background: radial-gradient(
        ellipse at center,
        rgb(168 85 247 / 46%) 0%,
        rgb(216 180 254 / 24%) 48%,
        transparent 74%
      );
    }

    .aurora-orb--bottom-aqua {
      background: radial-gradient(
        ellipse at center,
        rgb(14 165 233 / 48%) 0%,
        rgb(129 140 248 / 26%) 50%,
        transparent 75%
      );
    }

    .aurora-shimmer-wave {
      background: linear-gradient(
        112deg,
        transparent 28%,
        rgb(255 255 255 / 54%) 44%,
        rgb(129 140 248 / 24%) 51%,
        rgb(56 189 248 / 26%) 58%,
        transparent 72%
      );
      opacity: 0.9;
    }

    .aurora-glass-veil {
      background: linear-gradient(
        140deg,
        rgb(255 255 255 / 34%) 0%,
        rgb(241 247 255 / 24%) 50%,
        rgb(248 250 255 / 36%) 100%
      );
      backdrop-filter: blur(22px) saturate(150%);
    }

    .aurora-glass-grain {
      mix-blend-mode: soft-light;
      opacity: 0.048;
    }

    .aurora-glass-sheen {
      background:
        linear-gradient(180deg, rgb(255 255 255 / 64%) 0%, rgb(255 255 255 / 0%) 14%),
        linear-gradient(90deg, rgb(255 255 255 / 44%) 0%, rgb(255 255 255 / 0%) 10%);
      box-shadow: inset 0 1px 0 rgb(255 255 255 / 78%);
    }
  }

  /* ==================== 公共光带几何与漂移动画 ==================== */
  .aurora-orb--top-blue {
    top: -85px;
    left: 2vw;
    width: 44vw;
    height: 220px;
    animation: gemini-drift-top-blue 14s ease-in-out infinite alternate;
  }

  .aurora-orb--top-violet {
    top: -90px;
    right: 2vw;
    width: 42vw;
    height: 230px;
    animation: gemini-drift-top-violet 18s ease-in-out infinite alternate;
  }

  .aurora-orb--top-cyan {
    top: -45px;
    left: -30px;
    width: 300px;
    height: 210px;
    animation: gemini-drift-top-cyan 12s ease-in-out infinite alternate;
  }

  .aurora-orb--side-blue {
    top: 18vh;
    left: -78px;
    width: 240px;
    height: 44vh;
    animation: gemini-drift-side-blue 16s ease-in-out infinite alternate;
  }

  .aurora-orb--center-ribbon {
    top: 24vh;
    left: 16vw;
    width: 48vw;
    height: 42vh;
    animation: gemini-drift-center-ribbon 21s ease-in-out infinite alternate;
  }

  .aurora-orb--center-glow {
    right: 10vw;
    bottom: 18vh;
    width: 44vw;
    height: 40vh;
    animation: gemini-drift-center-glow 24s ease-in-out infinite alternate;
  }

  .aurora-orb--bottom-orchid {
    bottom: -95px;
    left: -40px;
    width: 34vw;
    height: 250px;
    animation: gemini-drift-bottom-orchid 20s ease-in-out infinite alternate;
  }

  .aurora-orb--bottom-aqua {
    right: -60px;
    bottom: -95px;
    width: 38vw;
    height: 260px;
    animation: gemini-drift-bottom-aqua 19s ease-in-out infinite alternate;
  }

  .aurora-shimmer-wave {
    position: absolute;
    inset: -12% -35%;
    animation: gemini-thinking-sweep 11s ease-in-out infinite;
    will-change: transform, opacity;
  }

  .aurora-glass-veil {
    position: absolute;
    inset: 0;
  }

  .aurora-glass-grain {
    position: absolute;
    inset: 0;
    background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 180 180' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.82' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='1'/%3E%3C/svg%3E");
    background-repeat: repeat;
    background-size: 180px 180px;
  }

  .aurora-glass-sheen {
    position: absolute;
    inset: 0;
  }

  @keyframes gemini-drift-top-blue {
    0% {
      opacity: 0.78;
      transform: translate3d(-4vw, -8px, 0) scale(1, 0.94) rotate(-3deg);
    }

    50% {
      opacity: 0.96;
      transform: translate3d(24vw, 14px, 0) scale(1.12, 1.06) rotate(4deg);
    }

    100% {
      opacity: 0.82;
      transform: translate3d(44vw, -6px, 0) scale(0.96, 1.08) rotate(-2deg);
    }
  }

  @keyframes gemini-drift-top-violet {
    0% {
      opacity: 0.74;
      transform: translate3d(4vw, -6px, 0) scale(1.02) rotate(3deg);
    }

    50% {
      opacity: 0.94;
      transform: translate3d(-22vw, 18px, 0) scale(1.14, 0.96) rotate(-5deg);
    }

    100% {
      opacity: 0.78;
      transform: translate3d(-40vw, -4px, 0) scale(0.96, 1.1) rotate(2deg);
    }
  }

  @keyframes gemini-drift-top-cyan {
    0% {
      opacity: 0.65;
      transform: translate3d(-10px, -6px, 0) scale(0.94);
    }

    50% {
      opacity: 0.92;
      transform: translate3d(28vw, 18px, 0) scale(1.16);
    }

    100% {
      opacity: 0.72;
      transform: translate3d(20px, 24vh, 0) scale(1.04);
    }
  }

  @keyframes gemini-drift-side-blue {
    0% {
      opacity: 0.72;
      transform: translate3d(-10px, -14vh, 0) scale(0.96, 1.04);
    }

    50% {
      opacity: 0.94;
      transform: translate3d(26px, 14vh, 0) scale(1.1, 1.14);
    }

    100% {
      opacity: 0.74;
      transform: translate3d(-6px, 34vh, 0) scale(1.02, 0.94);
    }
  }

  @keyframes gemini-drift-center-ribbon {
    0% {
      opacity: 0.56;
      transform: translate3d(-8vw, -6vh, 0) scale(0.96, 1.04) rotate(-8deg);
    }

    50% {
      opacity: 0.84;
      transform: translate3d(16vw, 8vh, 0) scale(1.14, 0.96) rotate(6deg);
    }

    100% {
      opacity: 0.62;
      transform: translate3d(-4vw, 14vh, 0) scale(1.04, 1.1) rotate(-4deg);
    }
  }

  @keyframes gemini-drift-center-glow {
    0% {
      opacity: 0.52;
      transform: translate3d(6vw, 8vh, 0) scale(1.04) rotate(6deg);
    }

    50% {
      opacity: 0.8;
      transform: translate3d(-18vw, -10vh, 0) scale(1.16, 0.94) rotate(-8deg);
    }

    100% {
      opacity: 0.58;
      transform: translate3d(4vw, -16vh, 0) scale(0.96, 1.08) rotate(3deg);
    }
  }

  @keyframes gemini-drift-bottom-orchid {
    0% {
      opacity: 0.66;
      transform: translate3d(-12px, 12px, 0) scale(0.96) rotate(0deg);
    }

    50% {
      opacity: 0.88;
      transform: translate3d(14vw, -22vh, 0) scale(1.14) rotate(8deg);
    }

    100% {
      opacity: 0.72;
      transform: translate3d(32vw, 8px, 0) scale(1.02) rotate(-5deg);
    }
  }

  @keyframes gemini-drift-bottom-aqua {
    0% {
      opacity: 0.64;
      transform: translate3d(12px, 12px, 0) scale(1);
    }

    50% {
      opacity: 0.86;
      transform: translate3d(-18vw, -24px, 0) scale(1.14);
    }

    100% {
      opacity: 0.7;
      transform: translate3d(4px, -28vh, 0) scale(0.96);
    }
  }

  @keyframes gemini-thinking-sweep {
    0% {
      opacity: 0.35;
      transform: translate3d(-34%, 0, 0) scaleX(0.96);
    }

    50% {
      opacity: 0.88;
      transform: translate3d(28%, 0, 0) scaleX(1.08);
    }

    100% {
      opacity: 0.35;
      transform: translate3d(-34%, 0, 0) scaleX(0.96);
    }
  }

  @media (prefers-reduced-motion: reduce) {
    .aurora-orb,
    .aurora-shimmer-wave {
      animation: none;
    }
  }
</style>
