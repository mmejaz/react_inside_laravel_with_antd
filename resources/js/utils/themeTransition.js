import { flushSync } from "react-dom";

const DURATION = 500;

// Reveals the dark theme as a circle growing out of the top right corner, and
// shrinks it back there when returning to light. `update` applies the theme.
export function animateThemeChange(update, toDark) {
    const reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    if (!document.startViewTransition || reducedMotion) {
        update();
        return;
    }

    const radius = Math.hypot(window.innerWidth, window.innerHeight);
    const circles = ["circle(0px at 100% 0)", `circle(${radius}px at 100% 0)`];

    // The opacity and blend mode replace the browser's default cross-fade.
    const animate = (page, keyframes) =>
        document.documentElement.animate(
            { opacity: [1, 1], mixBlendMode: ["normal", "normal"], ...keyframes },
            {
                duration: DURATION,
                easing: "ease-in",
                fill: "forwards",
                pseudoElement: `::view-transition-${page}(root)`,
            }
        );

    let animations = [];
    const transition = document.startViewTransition(() => flushSync(update));
    transition.ready
        .then(() => {
            // The dark page is always the one on top, being clipped.
            const [dark, light] = toDark ? ["new", "old"] : ["old", "new"];
            animations = [
                animate(light, { zIndex: [0, 0] }),
                animate(dark, {
                    zIndex: [1, 1],
                    clipPath: toDark ? circles : [...circles].reverse(),
                }),
            ];
        })
        // Rejects when a newer change interrupts it; the theme is still applied.
        .catch(() => {});
    // A filled animation would otherwise carry over into the next transition.
    transition.finished.finally(() => animations.forEach((animation) => animation.cancel()));
}
