{{-- Shown while this portal is paused or in maintenance (CheckPortalMaintenance). Looks like the login page. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">
        {{-- Opens the portal by itself once it is back. --}}
        <meta http-equiv="refresh" content="60">

        <title>{{ $name }} - {{ $isPaused ? 'Closed' : 'Under maintenance' }}</title>

        {{-- Light or dark, as chosen in the theme settings (themeSlice.js). --}}
        <script>
            try {
                const { mode } = JSON.parse(localStorage.getItem("themeSettings")) ?? {};
                const dark = mode === "dark" || (mode === "system" && matchMedia("(prefers-color-scheme: dark)").matches);
                document.documentElement.dataset.theme = dark ? "dark" : "light";
            } catch {}
        </script>
        @vite('resources/css/app.css')
    </head>
    <body class="grid min-h-screen grid-rows-[auto_1fr] bg-white font-sans text-neutral-900 md:grid-cols-[minmax(0,1.15fr)_minmax(400px,1fr)] md:grid-rows-[auto] dark:bg-neutral-900 dark:text-neutral-100">
        <div aria-hidden="true" class="relative grid h-52 place-items-center overflow-hidden bg-linear-to-br from-[#dc143c] to-[#7d0b22] md:sticky md:top-0 md:h-screen">
            <span class="absolute size-72 rounded-full border border-white/20 md:size-96"></span>
            <span class="absolute size-120 rounded-full border border-white/15 md:size-160"></span>
            <span class="absolute size-168 rounded-full border border-white/10 md:size-224"></span>
            <span class="grid size-24 place-items-center rounded-full bg-white/15 text-white ring-8 ring-white/10 md:size-36">
                <svg viewBox="64 64 896 896" fill="currentColor" class="size-12 md:size-18"><path d="M834.1 469.2A347.49 347.49 0 00751.2 354l-29.1-26.7a8.09 8.09 0 00-13 3.3l-13 37.3c-8.1 23.4-23 47.3-44.1 70.8-1.4 1.5-3 1.9-4.1 2-1.1.1-2.8-.1-4.3-1.5-1.4-1.2-2.1-3-2-4.8 3.7-60.2-14.3-128.1-53.7-202C555.3 171 510 123.1 453.4 89.7l-41.3-24.3c-5.4-3.2-12.3 1-12 7.3l2.2 48c1.5 32.8-2.3 61.8-11.3 85.9-11 29.5-26.8 56.9-47 81.5a295.64 295.64 0 01-47.5 46.1 352.6 352.6 0 00-100.3 121.5A347.75 347.75 0 00160 610c0 47.2 9.3 92.9 27.7 136a349.4 349.4 0 0075.5 110.9c32.4 32 70 57.2 111.9 74.7C418.5 949.8 464.5 959 512 959s93.5-9.2 136.9-27.3A348.6 348.6 0 00760.8 857c32.4-32 57.8-69.4 75.5-110.9a344.2 344.2 0 0027.7-136c0-48.8-10-96.2-29.9-140.9z" /></svg>
            </span>
        </div>

        <main class="flex flex-col px-6 pt-8 pb-8 md:justify-center md:px-10 md:py-12">
            <div class="mx-auto w-full max-w-md">
                <p class="text-lg font-semibold">{{ $name }}</p>

                <p class="mt-6 inline-flex items-center gap-2.5 rounded-full bg-[#dc143c]/10 px-3.5 py-1.5 text-sm font-semibold text-[#b81032] md:mt-10 dark:bg-[#dc143c]/20 dark:text-rose-300">
                    <span class="size-2 rounded-full bg-current motion-safe:animate-pulse"></span>
                    {{ $isPaused ? 'Closed' : 'Under maintenance' }}
                </p>

                <h1 class="mt-5 font-serif text-4xl leading-tight md:text-5xl">{{ $isPaused ? 'This portal is closed' : 'We’ll be back soon' }}</h1>
                <p class="mt-5 text-base leading-relaxed wrap-break-word whitespace-pre-line text-neutral-600 dark:text-neutral-400">{{ $message }}</p>

                <div class="mt-8 flex flex-wrap items-center gap-x-5 gap-y-3 border-t border-neutral-200 pt-6 dark:border-neutral-700">
                    <a href="" class="rounded-md bg-[#dc143c] px-5 py-2.5 font-semibold text-white transition-colors hover:bg-[#b81032] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#dc143c]">Try again</a>
                    <p class="text-sm text-neutral-500 dark:text-neutral-400">This page checks again every minute.</p>
                </div>
            </div>
        </main>
    </body>
</html>
