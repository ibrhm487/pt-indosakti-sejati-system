import Toaster from '@/Components/Toaster';
import { Link } from '@inertiajs/react';
import { ArrowDownRight } from 'lucide-react';
import { MouseEvent, PropsWithChildren, useState } from 'react';

function BrandLogo({ compact = false }: { compact?: boolean }) {
    return (
        <Link
            href="/"
            aria-label="PT Indosakti Sejati"
            className={`inline-flex items-center bg-white transition-shadow hover:shadow-md ${
                compact ? 'rounded-xl px-3.5 py-2' : 'rounded-xl px-4 py-2.5'
            }`}
        >
            <img
                src="/images/indosakti-logo.png"
                alt="PT Indosakti Sejati"
                className={`w-auto object-contain ${
                    compact ? 'h-9 max-w-44' : 'h-10 max-w-52'
                }`}
            />
        </Link>
    );
}

const workflowSteps = [
    { number: '01', title: 'Rencanakan kegiatan', detail: 'Jadwal dan kebutuhan' },
    { number: '02', title: 'Koordinasikan tim', detail: 'PIC dan tim lapangan' },
    { number: '03', title: 'Tinjau hasil', detail: 'Laporan dan dokumentasi' },
];

const stepDelays = [
    'auth-enter-delay-2',
    'auth-enter-delay-3',
    'auth-enter-delay-4',
];

export default function Guest({
    children,
    variant = 'default',
}: PropsWithChildren<{ variant?: 'default' | 'login' }>) {
    const currentYear = new Date().getFullYear();
    const [activeStep, setActiveStep] = useState(0);

    const handleHeroPointerMove = (event: MouseEvent<HTMLElement>) => {
        const bounds = event.currentTarget.getBoundingClientRect();
        const x = ((event.clientX - bounds.left) / bounds.width) * 100;
        const y = ((event.clientY - bounds.top) / bounds.height) * 100;
        event.currentTarget.style.setProperty('--login-pointer-x', `${x}%`);
        event.currentTarget.style.setProperty('--login-pointer-y', `${y}%`);
    };

    if (variant === 'login') {
        return (
            <div className="min-h-screen bg-[#f6f7f9] text-text">
                <Toaster />

                <div className="grid min-h-screen lg:grid-cols-[1.06fr_0.94fr]">
                    <aside
                        onMouseMove={handleHeroPointerMove}
                        className="login-hero relative hidden min-h-screen flex-col overflow-hidden bg-[#151922] px-10 py-9 text-white lg:flex xl:px-16"
                    >
                        <div
                            aria-hidden="true"
                            className="login-grain pointer-events-none absolute inset-0 opacity-40"
                        />
                        <div
                            aria-hidden="true"
                            className="pointer-events-none absolute -right-52 top-1/4 h-[34rem] w-[34rem] rounded-full border border-white/[0.06]"
                        />
                        <div
                            aria-hidden="true"
                            className="absolute left-0 top-0 h-full w-1 bg-[#d91e2a]"
                        />
                        <div
                            aria-hidden="true"
                            className="absolute right-10 top-28 hidden -rotate-6 rounded-sm border-2 border-[#ef777c]/60 px-3 py-2 font-mono text-[10px] leading-4 font-semibold tracking-[0.2em] text-[#ef777c]/70 xl:block"
                        >
                            AKSES
                            <br />
                            INTERNAL
                        </div>

                        <div className="auth-enter relative z-10">
                            <BrandLogo compact />
                        </div>

                        <div className="relative z-10 my-auto max-w-xl py-14">
                            <div className="auth-enter flex items-center gap-3 font-mono text-[10px] tracking-[0.2em] text-white/45 uppercase">
                                <span className="h-2 w-2 bg-[#ef777c]" />
                                Ruang kerja operasional
                            </div>

                            <h2 className="auth-enter auth-enter-delay-1 mt-7 max-w-lg text-[2.6rem] leading-[1.1] font-medium tracking-[-0.045em] xl:text-5xl">
                                Semua kegiatan
                                <span className="mt-1 block text-[#ef777c]">
                                    tercatat dengan rapi.
                                </span>
                            </h2>

                            <p className="auth-enter auth-enter-delay-2 mt-5 max-w-md text-sm leading-6 text-white/55">
                                Dari perizinan dan penugasan tim hingga laporan
                                foto di lapangan.
                            </p>

                            <div className="auth-enter auth-enter-delay-3 mt-10 max-w-md">
                                <p className="font-mono text-[10px] tracking-[0.2em] text-white/35 uppercase">
                                    Alur kerja
                                </p>
                                <div className="mt-3 space-y-1.5 border-l border-dashed border-white/15 pl-5">
                                    {workflowSteps.map((step, index) => {
                                        const isActive = index === activeStep;

                                        return (
                                            <button
                                                key={step.number}
                                                type="button"
                                                aria-pressed={isActive}
                                                onClick={() =>
                                                    setActiveStep(index)
                                                }
                                                className={`group relative flex w-full items-baseline gap-4 text-left transition-colors duration-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#d9a441]/50 ${stepDelays[index]} ${
                                                    isActive
                                                        ? 'text-white'
                                                        : 'text-white/45 hover:text-white/75'
                                                }`}
                                            >
                                                <span
                                                    className={`absolute -left-[1.65rem] top-1.5 h-2 w-2 rounded-full border-2 border-[#151922] transition-colors ${isActive ? 'bg-[#ef777c]' : 'bg-white/25 group-hover:bg-white/50'}`}
                                                />
                                                <span className="w-6 shrink-0 font-mono text-[11px] text-[#d9a441]">
                                                    {step.number}
                                                </span>
                                                <span className="min-w-0 flex-1">
                                                    <span className="block text-sm font-medium">
                                                        {step.title}
                                                    </span>
                                                    <span
                                                        className={`block overflow-hidden text-xs transition-all duration-300 ${isActive ? 'mt-0.5 max-h-5 text-white/45 opacity-100' : 'max-h-0 opacity-0'}`}
                                                    >
                                                        {step.detail}
                                                    </span>
                                                </span>
                                            </button>
                                        );
                                    })}
                                </div>
                            </div>
                        </div>

                        <div className="relative z-10 flex items-center justify-between border-t border-white/10 pt-5 font-mono text-[10px] tracking-wide text-white/35">
                            <span>PT Indosakti Sejati</span>
                            <span>© {currentYear}</span>
                        </div>
                    </aside>

                    <main className="login-paper relative flex min-h-screen items-center justify-center px-5 py-8 sm:px-8 lg:px-12">
                        <div className="relative w-full max-w-[27rem]">
                            <div className="auth-enter mb-7 flex items-center justify-between gap-4 lg:hidden">
                                <BrandLogo compact />
                                <span className="text-right font-mono text-[10px] leading-4 tracking-[0.12em] text-slate-500 uppercase">
                                    Sistem Operasional
                                    <br />
                                    Event Sampling
                                </span>
                            </div>

                            <div className="auth-enter auth-enter-delay-1 relative rounded-xl border border-border bg-white px-6 py-8 shadow-[0_22px_60px_-48px_rgba(15,23,42,0.4)] sm:px-9 sm:py-9">
                                <div
                                    aria-hidden="true"
                                    className="absolute -top-3 left-8 h-3 w-14 rounded-t-sm bg-primary"
                                />
                                <div
                                    aria-hidden="true"
                                    className="absolute bottom-8 left-0 top-8 w-0.5 bg-primary"
                                />
                                {children}
                            </div>

                            <p className="mt-5 text-center font-mono text-[10px] tracking-[0.12em] text-slate-400 uppercase lg:text-slate-500">
                                Akses internal · PT Indosakti Sejati
                            </p>
                        </div>
                    </main>
                </div>
            </div>
        );
    }

    return (
        <div className="min-h-screen bg-[#f4f3f0] text-[#202124]">
            <Toaster />

            <div className="grid min-h-screen lg:grid-cols-[1.08fr_0.92fr]">
                <aside className="relative hidden min-h-screen flex-col overflow-hidden bg-[#202124] px-12 py-9 text-white lg:flex xl:px-16">
                    <div className="absolute left-0 top-0 h-1 w-full bg-[#d91e2a]" />

                    <div className="auth-enter relative z-10">
                        <BrandLogo />
                    </div>

                    <div className="relative z-10 my-auto max-w-xl py-16">
                        <div className="auth-enter flex items-center gap-3 text-[11px] font-semibold tracking-[0.18em] text-white/55 uppercase">
                            <span className="h-px w-8 bg-[#d9a441]" />
                            Ruang kerja operasional
                        </div>

                        <h2 className="auth-enter auth-enter-delay-1 mt-7 max-w-lg text-[2.65rem] leading-[1.13] font-medium tracking-[-0.045em] xl:text-5xl">
                            Rapi sejak rencana.
                            <span className="mt-1 block text-[#ef777c]">
                                Terukur sampai laporan.
                            </span>
                        </h2>

                        <p className="auth-enter auth-enter-delay-2 mt-5 max-w-md text-sm leading-6 text-white/60">
                            Satu alur kerja untuk menyiapkan kegiatan sampling,
                            mengoordinasikan tim, dan meninjau hasil lapangan.
                        </p>

                        <div className="mt-11 max-w-md border-t border-white/10">
                            {workflowSteps.map((step, index) => (
                                <div
                                    key={step.number}
                                    className={`auth-enter flex items-center gap-4 border-b border-white/10 py-4 ${
                                        index === 0
                                            ? 'auth-enter-delay-2'
                                            : index === 1
                                              ? 'auth-enter-delay-3'
                                              : 'auth-enter-delay-4'
                                    }`}
                                >
                                    <span className="w-8 shrink-0 font-mono text-xs text-[#e2b75e]">
                                        {step.number}
                                    </span>
                                    <div className="min-w-0 flex-1">
                                        <p className="text-sm font-medium text-white/90">
                                            {step.title}
                                        </p>
                                        <p className="mt-0.5 text-xs text-white/45">
                                            {step.detail}
                                        </p>
                                    </div>
                                    {index === workflowSteps.length - 1 && (
                                        <ArrowDownRight
                                            aria-hidden="true"
                                            className="h-4 w-4 text-white/35"
                                        />
                                    )}
                                </div>
                            ))}
                        </div>
                    </div>

                    <div className="relative z-10 flex items-center justify-between border-t border-white/10 pt-5 text-[11px] text-white/40">
                        <span>PT Indosakti Sejati</span>
                        <span>© {currentYear}</span>
                    </div>
                </aside>

                <main className="flex min-h-screen items-center justify-center px-5 py-8 sm:px-8 lg:px-12">
                    <div className="w-full max-w-[27rem]">
                        <div className="auth-enter mb-7 flex items-center justify-between gap-4 lg:hidden">
                            <BrandLogo compact />
                            <span className="text-right text-[10px] leading-4 font-medium tracking-[0.12em] text-slate-500 uppercase">
                                Sistem Operasional
                                <br />
                                Event Sampling
                            </span>
                        </div>

                        <div className="auth-enter auth-enter-delay-1 border-t-2 border-[#d91e2a] bg-white px-6 py-7 shadow-[0_18px_50px_-36px_rgba(32,33,36,0.35)] sm:px-9 sm:py-9">
                            {children}
                        </div>

                        <p className="mt-5 text-center text-[11px] text-slate-400 lg:text-slate-500">
                            Akses internal · PT Indosakti Sejati
                        </p>
                    </div>
                </main>
            </div>
        </div>
    );
}
