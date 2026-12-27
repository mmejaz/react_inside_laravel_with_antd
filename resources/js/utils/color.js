const mix = (hex, target, amount) =>
    "#" +
    [1, 3, 5]
        .map((start) => {
            const channel = parseInt(hex.slice(start, start + 2), 16);
            return Math.round(channel + (target - channel) * amount)
                .toString(16)
                .padStart(2, "0");
        })
        .join("");

// Dark to light shades around one hex colour, so a chart follows the theme.
export const shades = (hex, count) =>
    Array.from({ length: count }, (_, index) => {
        const position = count > 1 ? index / (count - 1) : 0.35;
        return position < 0.35
            ? mix(hex, 0, (0.35 - position) * 1.2)
            : mix(hex, 255, (position - 0.35) * 1.05);
    });
