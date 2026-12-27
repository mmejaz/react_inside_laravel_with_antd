import React from "react";
import { Button, ColorPicker, Drawer, Slider, Switch } from "antd";
import {
    BgColorsOutlined,
    CheckOutlined,
    DesktopOutlined,
    LayoutOutlined,
    MoonOutlined,
    SettingOutlined,
    SkinOutlined,
    SunOutlined,
    UndoOutlined,
} from "@ant-design/icons";
import { useSelector } from "react-redux";
import { DEFAULT_SETTINGS, LIMITS, PRESETS, findPreset } from "../config/themes";
import useChangeTheme from "../hooks/useChangeTheme";
import useDrawerUrl from "../hooks/useDrawerUrl";
import { applyPreset, resetTheme, updateTheme } from "../store/slices/themeSlice";
import TopbarButton from "./topbar/TopbarButton";

const MODES = [
    { value: "light", label: "Light", icon: <SunOutlined /> },
    { value: "dark", label: "Dark", icon: <MoonOutlined /> },
    { value: "system", label: "System", icon: <DesktopOutlined /> },
];

const COLORS = [
    { value: "#dc143c", label: "Crimson" },
    { value: "#1677ff", label: "Blue" },
    { value: "#722ed1", label: "Purple" },
    { value: "#13a8a8", label: "Teal" },
    { value: "#389e0d", label: "Green" },
    { value: "#d4570f", label: "Orange" },
    { value: "#c41d7f", label: "Magenta" },
    { value: "#2f54eb", label: "Indigo" },
    { value: "#d48806", label: "Gold" },
    { value: "#595959", label: "Gray" },
];

function Tile({ children }) {
    return (
        <span className="grid size-9 flex-none place-items-center rounded-app bg-primary/10 text-primary dark:text-ink">
            {children}
        </span>
    );
}

function Section({ icon, title, subtitle, children }) {
    return (
        <section className="rounded-app border border-divider p-4">
            <header className="mb-4 flex items-center gap-3">
                <Tile>{icon}</Tile>
                <div className="min-w-0">
                    <h3 className="font-semibold">{title}</h3>
                    <p className="text-xs text-muted">{subtitle}</p>
                </div>
            </header>
            {children}
        </section>
    );
}

// One of several choices, of which one is taken.
function Choice({ active, className = "", ...button }) {
    return (
        <button
            type="button"
            aria-pressed={active}
            className={`cursor-pointer rounded-app border text-ink transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary ${
                active
                    ? "border-primary bg-primary/10 font-semibold ring-1 ring-primary"
                    : "border-divider bg-container hover:border-primary/50"
            } ${className}`}
            {...button}
        />
    );
}

// The app in small: a sidebar, some lines and a button. The inline styles are the
// preset's own look; the classes would give the current theme's.
function PresetCard({ preset: { label, colorPrimary, borderRadius }, active, onSelect }) {
    const color = { background: colorPrimary };

    return (
        <Choice active={active} onClick={onSelect} className="p-2 text-left">
            <span aria-hidden="true" className="flex h-16 overflow-hidden rounded-app border border-divider">
                <span className="relative flex w-1/4 flex-col gap-1.5 p-1.5">
                    <span className="absolute inset-0 opacity-15" style={color} />
                    <span className="size-2.5 rounded-full" style={color} />
                    <span className="h-1 rounded-full" style={color} />
                    <span className="h-1 rounded-full bg-ink/15" />
                    <span className="h-1 rounded-full bg-ink/15" />
                </span>
                <span className="flex flex-1 flex-col gap-1.5 p-2">
                    <span className="h-1 w-3/4 rounded-full bg-ink/15" />
                    <span className="h-1 w-1/2 rounded-full bg-ink/15" />
                    <span className="mt-auto h-4 w-10 self-end" style={{ ...color, borderRadius: borderRadius / 2 }} />
                </span>
            </span>
            <span className="mt-2 flex items-center justify-between px-0.5">
                {label}
                {active && <CheckOutlined className="text-primary dark:text-ink" />}
            </span>
        </Choice>
    );
}

function ColorChoice({ color: { value, label }, active, onSelect }) {
    return (
        <button
            type="button"
            title={label}
            aria-label={label}
            aria-pressed={active}
            onClick={onSelect}
            // The color on offer, not the current one.
            style={{ background: value }}
            className={`grid size-8 cursor-pointer place-items-center rounded-full text-white ring-offset-2 ring-offset-container transition-transform hover:scale-110 focus-visible:ring-2 focus-visible:ring-ink ${
                active ? "ring-2 ring-primary" : ""
            }`}
        >
            {active && <CheckOutlined />}
        </button>
    );
}

function SizeSlider({ label, ...slider }) {
    return (
        <div>
            <div className="flex items-center justify-between">
                <span>{label}</span>
                <span className="rounded-app bg-primary/10 px-2 py-0.5 text-xs font-semibold text-primary dark:text-ink">
                    {slider.value}px
                </span>
            </div>
            <Slider {...slider} ariaLabelForHandle={label} tooltip={{ open: false }} />
        </div>
    );
}

export default function ThemeSettings() {
    const { drawer, open, close } = useDrawerUrl("theme");
    const change = useChangeTheme();
    const settings = useSelector((state) => state.themeSlice);

    const set = (key) => (value) => change(updateTheme({ [key]: value }));
    const isDefault = Object.entries(DEFAULT_SETTINGS).every(([key, value]) => settings[key] === value);

    return (
        <>
            <TopbarButton label="Theme settings" icon={<SettingOutlined />} onClick={() => open("theme")} />
            <Drawer
                title="Theme Settings"
                open={drawer === "theme"}
                onClose={close}
                size={440}
                classNames={{ wrapper: "max-w-full", body: "p-0" }}
                footer={
                    <div className="flex justify-between gap-2">
                        <Button icon={<UndoOutlined />} disabled={isDefault} onClick={() => change(resetTheme())}>
                            Reset
                        </Button>
                        <Button type="primary" onClick={close}>
                            Done
                        </Button>
                    </div>
                }
            >
                <div className="flex items-center gap-4 bg-linear-to-br from-primary/20 to-primary/5 px-6 py-5">
                    <span className="grid size-12 flex-none place-items-center rounded-app bg-primary text-xl text-white">
                        <SkinOutlined />
                    </span>
                    <div>
                        <div className="text-lg font-bold">{findPreset(settings.preset).label}</div>
                        <div className="text-muted">Changes show at once and stay in this browser.</div>
                    </div>
                </div>
                <div className="flex flex-col gap-4 p-4 sm:p-6">
                    <Section icon={<SunOutlined />} title="Appearance" subtitle="Light, dark or as your computer is set">
                        <div className="grid grid-cols-3 gap-2">
                            {MODES.map(({ value, label, icon }) => (
                                <Choice
                                    key={value}
                                    active={settings.mode === value}
                                    onClick={() => set("mode")(value)}
                                    className="flex flex-col items-center gap-1.5 py-3"
                                >
                                    <span className="text-lg">{icon}</span>
                                    {label}
                                </Choice>
                            ))}
                        </div>
                    </Section>
                    <Section icon={<SkinOutlined />} title="Theme" subtitle="A ready look to start from">
                        <div className="grid grid-cols-2 gap-3">
                            {PRESETS.map((preset) => (
                                <PresetCard
                                    key={preset.key}
                                    preset={preset}
                                    active={preset.key === settings.preset}
                                    onSelect={() => change(applyPreset(preset.key))}
                                />
                            ))}
                        </div>
                    </Section>
                    <Section icon={<BgColorsOutlined />} title="Primary color" subtitle="Buttons, links and the sidebar">
                        <div className="mb-4 grid grid-cols-5 justify-items-center gap-3">
                            {COLORS.map((color) => (
                                <ColorChoice
                                    key={color.value}
                                    color={color}
                                    active={color.value === settings.colorPrimary.toLowerCase()}
                                    onSelect={() => set("colorPrimary")(color.value)}
                                />
                            ))}
                        </div>
                        <div className="flex items-center justify-between border-t border-divider pt-4">
                            <span>Your own color</span>
                            <ColorPicker
                                showText
                                disabledAlpha
                                value={settings.colorPrimary}
                                onChangeComplete={(color) => set("colorPrimary")(color.toHexString())}
                            />
                        </div>
                    </Section>
                    <Section icon={<LayoutOutlined />} title="Layout" subtitle="Corners, text size and spacing">
                        <div className="flex flex-col gap-3">
                            <SizeSlider
                                label="Corner radius"
                                {...LIMITS.borderRadius}
                                value={settings.borderRadius}
                                onChange={set("borderRadius")}
                            />
                            <SizeSlider
                                label="Font size"
                                {...LIMITS.fontSize}
                                value={settings.fontSize}
                                onChange={set("fontSize")}
                            />
                            <div className="flex items-center justify-between gap-4 border-t border-divider pt-4">
                                <div>
                                    <div id="compact-label">Compact layout</div>
                                    <div className="text-xs text-muted">Less space, more on the screen</div>
                                </div>
                                <Switch
                                    aria-labelledby="compact-label"
                                    checked={settings.compact}
                                    onChange={set("compact")}
                                />
                            </div>
                        </div>
                    </Section>
                </div>
            </Drawer>
        </>
    );
}
