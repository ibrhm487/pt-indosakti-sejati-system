import { Button, Field, Input } from '@/Components/ui';
import GuestLayout from '@/Layouts/GuestLayout';
import { Head, Link, useForm } from '@inertiajs/react';
import {
    ArrowRight,
    Check,
    ChefHat,
    ClipboardList,
    Eye,
    EyeOff,
    FileText,
    LoaderCircle,
    LockKeyhole,
    Mail,
    Package,
    Settings,
    ShieldCheck,
    Users,
} from 'lucide-react';
import { FormEventHandler, useState } from 'react';

type RoleOption = { id: number; slug: string; name: string };

const roleIcons: Record<string, typeof ShieldCheck> = {
    system_admin: Settings,
    permitter: ClipboardList,
    pic: Users,
    team: Users,
    warehouse: Package,
    kitchen: ChefHat,
    admin_event: FileText,
};

export default function Login({
    status,
    canResetPassword,
    showRoleSelection = false,
    roles = [],
    pendingEmail = null,
}: {
    status?: string;
    canResetPassword: boolean;
    showRoleSelection?: boolean;
    roles?: RoleOption[];
    pendingEmail?: string | null;
}) {
    const [showPassword, setShowPassword] = useState(false);

    const credentials = useForm({
        email: '',
        password: '',
        remember: false as boolean,
    });

    const roleSelection = useForm({
        role_id: '',
    });

    const isProcessing = credentials.processing || roleSelection.processing;

    const submitLogin: FormEventHandler = (e) => {
        e.preventDefault();
        credentials.post(route('login'), {
            onFinish: () => {
                credentials.reset('password');
                setShowPassword(false);
            },
        });
    };

    const submitRole: FormEventHandler = (e) => {
        e.preventDefault();
        roleSelection.post(route('login.role'));
    };

    return (
        <GuestLayout variant="login">
            <Head title="Masuk" />

            {isProcessing && (
                <div
                    role="status"
                    aria-live="polite"
                    className="auth-overlay-enter fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/40 px-5 backdrop-blur-[2px]"
                >
                    <div className="login-alert relative w-full max-w-sm overflow-hidden rounded-xl bg-white px-5 py-5 shadow-xl shadow-slate-950/15">
                        <div
                            aria-hidden="true"
                            className="auth-loading-line absolute inset-x-0 top-0 h-0.5 overflow-hidden bg-[#f4dadd]"
                        />
                        <div className="flex items-center gap-4">
                            <img
                                src="/images/indosakti-logo.png"
                                alt="PT Indosakti Sejati"
                                className="h-9 w-auto max-w-40 object-contain"
                            />
                            <div className="min-w-0 flex-1 border-l border-slate-200 pl-4">
                                <p className="text-sm font-semibold text-slate-900">
                                    {roleSelection.processing
                                        ? 'Menyiapkan ruang kerja'
                                        : 'Memverifikasi akun'}
                                </p>
                                <p className="mt-0.5 text-xs text-slate-500">
                                    Mohon tunggu sebentar
                                </p>
                            </div>
                            <LoaderCircle
                                aria-hidden="true"
                                className="h-5 w-5 shrink-0 text-primary motion-safe:animate-spin"
                            />
                        </div>
                    </div>
                </div>
            )}

            <div className="space-y-3">
                <div className="auth-enter flex items-center gap-2.5 font-mono text-[10px] tracking-[0.18em] text-primary uppercase">
                    <span className="h-2 w-2 bg-primary" />
                    Akses operasional
                </div>
                <div>
                    <h1 className="text-[1.7rem] leading-tight font-semibold tracking-[-0.035em] text-text">
                        {showRoleSelection ? 'Pilih peran' : 'Selamat datang kembali'}
                    </h1>
                    <p className="mt-2 text-[13px] leading-5 text-muted">
                        {showRoleSelection
                            ? `Akun ${pendingEmail ?? 'Anda'} memiliki beberapa peran. Pilih peran untuk melanjutkan.`
                            : 'Masuk untuk mengelola kegiatan dan tim lapangan.'}
                    </p>
                </div>
            </div>

            <div className="my-6 h-px bg-gradient-to-r from-border via-border/60 to-transparent" />

            {status && (
                <div
                    role="status"
                    className="login-alert border-l-2 border-success bg-success/5 px-3.5 py-2.5 text-sm font-medium text-success"
                >
                    {status}
                </div>
            )}

            {!showRoleSelection && roleSelection.errors.role_id && (
                <div
                    role="alert"
                    className="login-alert border-l-2 border-danger bg-danger/5 px-3.5 py-2.5 text-sm font-medium text-danger"
                >
                    {roleSelection.errors.role_id}
                </div>
            )}

            {showRoleSelection ? (
                <form
                    onSubmit={submitRole}
                    className="auth-enter auth-enter-delay-2 space-y-4"
                >
                    <Field label="Peran" error={roleSelection.errors.role_id}>
                        <div
                            role="radiogroup"
                            aria-label="Pilih peran"
                            className="grid gap-2.5"
                        >
                            {roles.map((role) => {
                                const isSelected =
                                    String(roleSelection.data.role_id) ===
                                    String(role.id);
                                const Icon = roleIcons[role.slug] ?? ShieldCheck;

                                return (
                                    <button
                                        key={role.id}
                                        type="button"
                                        role="radio"
                                        aria-checked={isSelected}
                                        onClick={() =>
                                            roleSelection.setData(
                                                'role_id',
                                                String(role.id),
                                            )
                                        }
                                        className={`group flex w-full items-center gap-3 rounded-lg border px-4 py-3 text-left transition-all duration-200 hover:-translate-y-px focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/30 ${
                                            isSelected
                                                ? 'border-primary bg-primary/5 shadow-[3px_3px_0_rgba(217,30,42,0.16)]'
                                                : 'border-border bg-surface hover:border-primary/40 hover:shadow-[3px_3px_0_rgba(15,23,42,0.06)]'
                                        }`}
                                    >
                                        <span
                                            className={`flex h-9 w-9 shrink-0 items-center justify-center rounded-lg transition-colors duration-200 ${
                                                isSelected
                                                    ? 'bg-primary text-white'
                                                    : 'bg-page text-muted group-hover:bg-primary/10 group-hover:text-primary'
                                            }`}
                                        >
                                            <Icon aria-hidden="true" className="h-4 w-4" />
                                        </span>
                                        <span className="min-w-0 flex-1 text-sm font-medium text-text">
                                            {role.name}
                                        </span>
                                        <span
                                            className={`flex h-5 w-5 shrink-0 items-center justify-center rounded-full border transition-all duration-200 ${
                                                isSelected
                                                    ? 'border-primary bg-primary text-white'
                                                    : 'border-border text-transparent'
                                            }`}
                                        >
                                            <Check aria-hidden="true" className="h-3 w-3" />
                                        </span>
                                    </button>
                                );
                            })}
                        </div>
                    </Field>

                    <Button
                        type="submit"
                        variant="primary"
                        className="group relative h-11 w-full overflow-hidden rounded-lg shadow-[3px_3px_0_rgba(217,30,42,0.22)] transition-all hover:-translate-y-px hover:shadow-[5px_5px_0_rgba(217,30,42,0.22)] active:translate-y-0 active:shadow-[2px_2px_0_rgba(217,30,42,0.22)]"
                        disabled={
                            roleSelection.processing ||
                            !roleSelection.data.role_id
                        }
                    >
                        <span className="relative z-10 inline-flex items-center gap-2">
                            {roleSelection.processing ? (
                                <>
                                    <LoaderCircle
                                        aria-hidden="true"
                                        className="h-4 w-4 animate-spin"
                                    />
                                    Memproses…
                                </>
                            ) : (
                                <>
                                    Pilih & Masuk
                                    <ArrowRight
                                        aria-hidden="true"
                                        className="h-4 w-4 transition-transform duration-200 group-hover:translate-x-0.5"
                                    />
                                </>
                            )}
                        </span>
                    </Button>

                    <p className="text-center text-xs text-muted">
                        Peran yang dipilih menentukan menu dan data yang
                        ditampilkan.
                    </p>
                </form>
            ) : (
                <form
                    onSubmit={submitLogin}
                    className="auth-enter auth-enter-delay-2 space-y-4"
                    aria-busy={credentials.processing}
                >
                    <Field label="Email" error={credentials.errors.email}>
                        <div className="group relative">
                            <Mail
                                aria-hidden="true"
                                className="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-muted transition-colors duration-200 group-focus-within:text-primary"
                            />
                            <Input
                                type="email"
                                name="email"
                                value={credentials.data.email}
                                autoComplete="username"
                                autoFocus
                                placeholder="nama@perusahaan.com"
                                className="h-11 rounded-lg pl-10"
                                onChange={(e) =>
                                    credentials.setData('email', e.target.value)
                                }
                            />
                        </div>
                    </Field>

                    <Field label="Password" error={credentials.errors.password}>
                        <div className="group relative">
                            <LockKeyhole
                                aria-hidden="true"
                                className="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-muted transition-colors duration-200 group-focus-within:text-primary"
                            />
                            <Input
                                type={showPassword ? 'text' : 'password'}
                                name="password"
                                value={credentials.data.password}
                                autoComplete="current-password"
                                placeholder="Masukkan password"
                                className="h-11 rounded-lg pr-11 pl-10"
                                onChange={(e) =>
                                    credentials.setData('password', e.target.value)
                                }
                            />
                            <button
                                type="button"
                                aria-label={
                                    showPassword
                                        ? 'Sembunyikan password'
                                        : 'Tampilkan password'
                                }
                                aria-pressed={showPassword}
                                onClick={() =>
                                    setShowPassword((current) => !current)
                                }
                                className="absolute right-2 top-1/2 flex h-8 w-8 -translate-y-1/2 items-center justify-center rounded-md text-muted transition-colors hover:bg-page hover:text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/30"
                            >
                                {showPassword ? (
                                    <EyeOff aria-hidden="true" className="h-4 w-4" />
                                ) : (
                                    <Eye aria-hidden="true" className="h-4 w-4" />
                                )}
                            </button>
                        </div>
                    </Field>

                    <div className="flex items-center justify-between gap-3">
                        <label className="group inline-flex cursor-pointer items-center gap-2.5 text-sm text-text">
                            <input
                                type="checkbox"
                                name="remember"
                                checked={credentials.data.remember}
                                onChange={(e) =>
                                    credentials.setData(
                                        'remember',
                                        e.target.checked || false,
                                    )
                                }
                                className="peer sr-only"
                            />
                            <span
                                aria-hidden="true"
                                className="flex h-[18px] w-[18px] items-center justify-center rounded-[5px] border border-border bg-surface text-transparent transition-all duration-200 peer-checked:border-primary peer-checked:bg-primary peer-checked:text-white peer-checked:shadow-[2px_2px_0_rgba(217,30,42,0.25)] peer-focus-visible:ring-2 peer-focus-visible:ring-primary/30 group-hover:border-primary/50"
                            >
                                <Check aria-hidden="true" className="h-3 w-3" />
                            </span>
                            Ingat saya
                        </label>
                        {canResetPassword && (
                            <Link
                                href={route('password.request')}
                                className="relative text-sm font-medium text-primary transition-colors hover:text-primary-hover after:absolute after:bottom-0 after:left-0 after:h-px after:w-0 after:bg-primary after:transition-all after:duration-200 hover:after:w-full"
                            >
                                Lupa password?
                            </Link>
                        )}
                    </div>

                    <Button
                        type="submit"
                        variant="primary"
                        className="group relative h-11 w-full overflow-hidden rounded-lg shadow-[3px_3px_0_rgba(217,30,42,0.22)] transition-all hover:-translate-y-px hover:shadow-[5px_5px_0_rgba(217,30,42,0.22)] active:translate-y-0 active:shadow-[2px_2px_0_rgba(217,30,42,0.22)]"
                        disabled={credentials.processing}
                    >
                        <span className="relative z-10 inline-flex items-center gap-2">
                            {credentials.processing ? (
                                <>
                                    <LoaderCircle
                                        aria-hidden="true"
                                        className="h-4 w-4 animate-spin"
                                    />
                                    Memproses…
                                </>
                            ) : (
                                <>
                                    Masuk
                                    <ArrowRight
                                        aria-hidden="true"
                                        className="h-4 w-4 transition-transform duration-200 group-hover:translate-x-0.5"
                                    />
                                </>
                            )}
                        </span>
                    </Button>
                </form>
            )}

            <div className="mt-6 border-l-2 border-primary pl-3.5">
                <p className="font-mono text-[10px] tracking-[0.18em] text-primary uppercase">
                    Catatan akses
                </p>
                <p className="mt-1.5 flex items-start gap-2 text-xs leading-5 text-muted">
                    <ShieldCheck
                        aria-hidden="true"
                        className="mt-0.5 h-3.5 w-3.5 shrink-0 text-primary"
                    />
                    <span>
                        Akses dikelola administrator. Hubungi admin jika Anda
                        belum memiliki akun.
                    </span>
                </p>
            </div>
        </GuestLayout>
    );
}
