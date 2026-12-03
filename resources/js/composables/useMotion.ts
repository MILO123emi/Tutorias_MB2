import { animate, type JSAnimation } from "animejs";
import { nextTick, onBeforeUnmount, onMounted, type Ref } from "vue";

export function useMotion(root: Ref<HTMLElement | undefined>) {
  const animations = new Set<JSAnimation>();
  let media: MediaQueryList | undefined;
  let generation = 0;
  let disposed = false;
  const stop = () => {
    generation++;
    animations.forEach((animation) => animation.revert());
    animations.clear();
  };
  const enter = async () => {
    stop();
    const current = generation;
    await nextTick();
    if (disposed || current !== generation || !root.value || media?.matches) return;
    const targets = Array.from(root.value.querySelectorAll<HTMLElement>("[data-enter]"))
      .filter((el) => !el.closest("[data-motion-list]") && el.getClientRects().length)
      .slice(0, 8);
    targets.forEach((el, index) => {
      const animation = animate(el, {
        opacity: [0, 1],
        translateY: [20, 0],
        duration: 420,
        delay: Math.min(index * 35, 245),
        ease: "outQuart",
        onComplete: (self) => {
          self.revert();
          animations.delete(self);
        },
      });
      animations.add(animation);
    });
    Array.from(root.value.querySelectorAll<HTMLElement>("[data-bounce]"))
      .filter((el) => !el.closest("[data-motion-list]") && el.getClientRects().length)
      .slice(0, 8)
      .forEach((el) => {
        const animation = animate(el, {
          opacity: [0, 1],
          scale: [0.7, 1],
          duration: 520,
          ease: "outBack(1.6)",
          onComplete: (self) => {
            self.revert();
            animations.delete(self);
          },
        });
        animations.add(animation);
      });
    root.value.querySelectorAll<HTMLElement>("[data-float]").forEach((el) => {
      animations.add(
        animate(el, {
          translateY: [0, -6],
          duration: 2200,
          alternate: true,
          loop: true,
          ease: "inOutSine",
        }),
      );
    });
  };
  onMounted(() => {
    media = window.matchMedia("(prefers-reduced-motion: reduce)");
    media.addEventListener("change", enter);
    void enter();
  });
  onBeforeUnmount(() => {
    disposed = true;
    stop();
    media?.removeEventListener("change", enter);
  });
  return { enter, stop };
}
