import React from "react";
import { BRAND_NAME } from "../../../config/brand";
import loginPage from "../../../config/loginPage";

// Where the photo ends and where the form begins, in percent of the photo's
// area. Between the two is a band in the theme colour: narrow in the middle, wider at its ends.
const PHOTO_EDGE = "M 96.5 0 C 99 42 84.5 66 57 100";
// It starts a little under the band, or the photo would show as a thin line.
const FORM_SIDE = "M 100.5 0 C 98.5 41 83 66.5 63 100 H 101.5 V 0 Z";
const BAND = `${PHOTO_EDGE} H 63.5 C 83.5 66.5 99 41 101 0 Z`;

function Band() {
    return (
        <svg
            aria-hidden="true"
            viewBox="0 0 100 100"
            preserveAspectRatio="none"
            className="pointer-events-none absolute inset-0 size-full overflow-visible"
        >
            <defs>
                <linearGradient id="login-band" x1="0.6" y1="0" x2="0.4" y2="1">
                    <stop offset="0" className="[stop-color:var(--app-primary)]" />
                    <stop offset="0.35" className="[stop-color:color-mix(in_srgb,var(--app-primary),white_22%)]" />
                    <stop offset="0.7" className="[stop-color:var(--app-primary)]" />
                    <stop offset="1" className="[stop-color:color-mix(in_srgb,var(--app-primary),black_25%)]" />
                </linearGradient>
                <radialGradient id="login-glow" gradientUnits="userSpaceOnUse" cx="64" cy="104" r="34">
                    <stop offset="0" stopOpacity="0.55" className="[stop-color:var(--app-primary)]" />
                    <stop offset="0.45" stopOpacity="0.18" className="[stop-color:var(--app-primary)]" />
                    <stop offset="1" stopOpacity="0" className="[stop-color:var(--app-primary)]" />
                </radialGradient>
            </defs>
            <path d={FORM_SIDE} className="fill-container" />
            <path d={FORM_SIDE} fill="url(#login-glow)" />
            <path d={BAND} fill="url(#login-band)" />
        </svg>
    );
}

function Brand({ note, className = "" }) {
    const { Mark } = loginPage;
    return (
        <div className={`flex items-center gap-4 ${className}`}>
            <span className="grid size-12 flex-none place-items-center rounded-full bg-linear-to-br from-[color-mix(in_srgb,var(--app-primary),white_20%)] to-[color-mix(in_srgb,var(--app-primary),black_15%)] text-2xl text-white xl:size-14 xl:text-3xl">
                <Mark />
            </span>
            <span className="h-11 w-px bg-current opacity-40" />
            <span>
                <span className="block text-xl leading-tight font-bold xl:text-2xl">{BRAND_NAME}</span>
                <span className="block text-sm opacity-80">{note}</span>
            </span>
        </div>
    );
}

// The photo's side, from small laptops up.
function Showcase() {
    const { photo, isDark, heading, text, features } = loginPage;
    // Lighter on a dark side, so it can be read there in every theme colour.
    const accent = isDark ? "text-[color-mix(in_srgb,var(--app-primary),white_45%)]" : "text-primary";
    const colors = isDark
        ? "from-[color-mix(in_srgb,var(--app-primary),black_55%)] to-[color-mix(in_srgb,var(--app-primary),black_75%)] text-white"
        : "from-white to-[color-mix(in_srgb,var(--app-primary),white_84%)] text-neutral-900";

    return (
        <aside className={`sticky top-0 z-10 hidden h-svh bg-linear-to-br lg:block ${colors}`}>
            {photo && <img src={photo} alt="" className="absolute inset-0 size-full object-cover" />}
            <div className="absolute inset-x-0 bottom-0 h-[36%] bg-linear-to-t from-neutral-950/90 via-neutral-950/40 via-50% to-transparent" />
            <Band />
            <div className="relative flex h-full flex-col p-10 xl:p-14">
                <Brand note="Learn • Grow • Excel" />
                <div className="mt-[7svh] mb-auto max-w-[78%]">
                    <p className="text-4xl leading-tight font-light xl:text-[3.25rem]">
                        {heading.map(([first, second], line) => (
                            <span key={second} className="block">
                                {first}{" "}
                                <strong className={`font-bold ${line === 0 ? accent : ""}`}>{second}</strong>
                            </span>
                        ))}
                    </p>
                    <p className="mt-5 max-w-72 text-base leading-relaxed opacity-80 xl:max-w-88 xl:text-lg">
                        {text}
                    </p>
                </div>
                <ul className="flex w-[58%] text-white">
                    {features.map(({ Icon, label }) => (
                        <li
                            key={label}
                            className="flex flex-1 flex-col items-center gap-2 border-white/35 px-1 text-center text-xs font-medium not-first:border-l xl:text-sm"
                        >
                            <Icon className="text-xl text-[color-mix(in_srgb,var(--app-primary),white_45%)] xl:text-2xl" />
                            {label}
                        </li>
                    ))}
                </ul>
            </div>
        </aside>
    );
}

// Quiet line drawings and a wave of light behind the form.
function Backdrop() {
    const [First, Second] = loginPage.outlines;
    return (
        <div aria-hidden="true" className="pointer-events-none absolute inset-0 overflow-hidden text-muted">
            <span className="absolute inset-0 bg-radial-[closest-side] from-sidebar to-container" />
            <First
                strokeWidth={0.5}
                className="absolute top-5 -right-4 size-28 -rotate-12 opacity-25 xl:top-8 xl:right-2 xl:size-36"
            />
            {/* Only where there is room for them beside the form. */}
            <Second
                strokeWidth={0.5}
                className="absolute top-[33%] right-3 hidden size-24 rotate-6 opacity-25 min-[1400px]:block"
            />
            <svg
                viewBox="0 0 100 300"
                className="absolute top-[22%] right-0 hidden h-[46%] opacity-25 min-[1400px]:block"
            >
                <path
                    d="M100 8 C 70 22 50 40 42 70 M100 165 C 66 186 44 220 34 262"
                    strokeDasharray="5 6"
                    className="fill-none stroke-current stroke-1"
                />
            </svg>
            <svg
                viewBox="0 0 100 100"
                preserveAspectRatio="none"
                className="absolute right-0 bottom-0 h-20 w-3/4 lg:h-[17%] lg:w-2/3"
            >
                <defs>
                    <linearGradient id="login-wave" x1="0" y1="1" x2="1" y2="0.2">
                        <stop offset="0" stopOpacity="0.3" className="[stop-color:var(--app-primary)]" />
                        <stop offset="0.55" stopOpacity="0.85" className="[stop-color:var(--app-primary)]" />
                        <stop offset="1" className="[stop-color:color-mix(in_srgb,var(--app-primary),white_15%)]" />
                    </linearGradient>
                </defs>
                <path d="M0 100 C 30 66 62 52 100 38 V 100 Z" className="fill-primary/15" />
                <path d="M42 100 C 60 62 82 48 100 0 V 100 Z" fill="url(#login-wave)" />
            </svg>
        </div>
    );
}

// The frame of the login pages. Tablets and phones show the form only.
export default function AuthLayout({ children }) {
    return (
        <div className="grid min-h-svh bg-container text-ink lg:grid-cols-[56fr_44fr]">
            <Showcase />
            <main className="relative grid place-items-center overflow-hidden px-5 pt-10 pb-16 sm:px-10">
                <Backdrop />
                <div className="relative w-full max-w-105">
                    <Brand note={loginPage.portal} className="justify-center" />
                    {children}
                </div>
            </main>
        </div>
    );
}
