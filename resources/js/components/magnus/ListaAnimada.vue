<script setup lang="ts">
import { animate, type JSAnimation } from "animejs";
import { onBeforeUnmount, onMounted } from "vue";
withDefaults(defineProps<{ tag?: string }>(), { tag: "div" });
const running = new Map<Element, { animations: JSAnimation[]; done: () => void }>();
let media: MediaQueryList | undefined;
const cancel = (el: Element) => {
  const entry = running.get(el);
  if (!entry) return;
  running.delete(el);
  entry.animations.forEach((animation) => animation.revert());
  entry.done();
};
const enter = (el: Element, done: () => void) => {
  cancel(el);
  const index = Number((el as HTMLElement).dataset.index ?? 0);
  if (
    !el.getClientRects().length ||
    media?.matches ||
    window.matchMedia("(prefers-reduced-motion: reduce)").matches ||
    index >= 8
  ) {
    done();
    return;
  }
  const animations: JSAnimation[] = [];
  running.set(el, { animations, done });
  const badges = el.querySelectorAll("[data-bounce]");
  let pending = badges.length + 1;
  const complete = () => {
    if (--pending === 0) cancel(el);
  };
  badges.forEach((badge) => {
    animations.push(
      animate(badge, {
        opacity: [0, 1],
        scale: [0.7, 1],
        duration: 520,
        ease: "outBack(1.6)",
        onComplete: complete,
      }),
    );
  });
  animations.push(
    animate(el, {
      opacity: [0, 1],
      translateY: [20, 0],
      duration: 420,
      delay: Math.min(index * 35, 245),
      ease: "outQuart",
      onComplete: complete,
    }),
  );
};
const leave = (el: Element, done: () => void) => {
  cancel(el);
  if (media?.matches || Number((el as HTMLElement).dataset.index ?? 0) >= 8) {
    done();
    return;
  }
  const animations: JSAnimation[] = [];
  running.set(el, { animations, done });
  animations.push(
    animate(el, { opacity: [1, 0], duration: 150, ease: "inQuad", onComplete: () => cancel(el) }),
  );
};
const stop = () => Array.from(running.keys()).forEach(cancel);
onMounted(() => {
  media = window.matchMedia("(prefers-reduced-motion: reduce)");
  media.addEventListener("change", stop);
});
onBeforeUnmount(() => {
  stop();
  media?.removeEventListener("change", stop);
});
</script>
<template>
  <TransitionGroup
    :tag="tag"
    :css="false"
    appear
    data-motion-list
    @enter="enter"
    @leave="leave"
    @enter-cancelled="cancel"
    @leave-cancelled="cancel"
    ><slot
  /></TransitionGroup>
</template>
