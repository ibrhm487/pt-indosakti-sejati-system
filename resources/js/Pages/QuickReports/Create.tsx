import { PageHeader } from '@/Components/AppBits';
import QuickReportForm, {
    EMPTY_QUICK_REPORT_FORM,
    QuickReportFormData,
} from '@/Components/QuickReportForm';
import { Button, Card, CardContent, CardHeader, CardTitle } from '@/Components/ui';
import AppLayout from '@/Layouts/AppLayout';
import { formatCurrency, formatDate, formatNumber } from '@/lib/utils';
import { Head, Link, useForm } from '@inertiajs/react';
import { ClipboardList, FileText } from 'lucide-react';
import { FormEvent } from 'react';

export default function QuickReportsCreate() {
    const form = useForm<QuickReportFormData>({
        ...EMPTY_QUICK_REPORT_FORM,
        entry_mode: 'manual',
    });
    const { post, processing } = form;
    const selectedEvent = {
        event_name: form.data.manual_event_name,
        event_date: form.data.activity_date,
        brand: form.data.manual_brand,
        venue: form.data.manual_venue,
        city: form.data.manual_city,
    };
    const boothTotal = [
        form.data.booth_package_1,
        form.data.booth_package_2,
        form.data.booth_package_3,
    ].reduce((sum, value) => sum + (Number(value) || 0), 0);
    const storeTotal = [
        form.data.store_package_1,
        form.data.store_package_2,
        form.data.store_package_3,
    ].reduce((sum, value) => sum + (Number(value) || 0), 0);

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post(route('quick-reports.store'), { forceFormData: true });
    };

    return (
        <AppLayout title="Buat Quick Report">
            <Head title="Buat Quick Report" />
            <PageHeader
                title="Buat Quick Report"
                subtitle="Kirim catatan singkat kegiatan lapangan"
            >
                <Link href={route('quick-reports.history')}>
                    <Button variant="outline">Riwayat Quick Report</Button>
                </Link>
            </PageHeader>

            <div className="grid gap-6 lg:grid-cols-3">
                <form onSubmit={submit} className="lg:col-span-2">
                    <Card className="p-5 sm:p-6">
                        <QuickReportForm
                            form={form}
                        />
                    </Card>

                    <div className="mt-4 flex items-center gap-2">
                        <Button
                            type="submit"
                            variant="primary"
                            disabled={processing}
                        >
                            {processing ? 'Mengirim…' : 'Kirim Quick Report'}
                        </Button>
                        <Link href={route('quick-reports.index')}>
                            <Button type="button" variant="outline">
                                Batal
                            </Button>
                        </Link>
                    </div>
                </form>

                <aside className="space-y-4">
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2">
                                <ClipboardList className="h-4 w-4 text-muted" /> Ringkasan Laporan
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-3 text-sm">
                            <div>
                                <p className="text-xs uppercase tracking-wide text-muted">
                                    Event
                                </p>
                                <p className="mt-0.5 font-medium text-text">
                                    {selectedEvent.event_name || 'Belum diisi'}
                                </p>
                                {selectedEvent?.event_date && (
                                    <p className="text-xs text-muted">
                                        {formatDate(selectedEvent.event_date)}
                                        {selectedEvent.brand ? ` · ${selectedEvent.brand}` : ''}
                                    </p>
                                )}
                                {selectedEvent?.venue && (
                                    <p className="text-xs text-muted">
                                        {selectedEvent.venue}
                                        {selectedEvent.city ? `, ${selectedEvent.city}` : ''}
                                    </p>
                                )}
                            </div>
                            <div className="grid grid-cols-2 gap-3">
                                <div>
                                    <p className="text-xs uppercase tracking-wide text-muted">
                                        Sampling
                                    </p>
                                    <p className="mt-0.5 font-medium text-text">
                                        {formatNumber(form.data.sampling_actual || 0)} /{' '}
                                        {formatNumber(form.data.sampling_target || 0)}
                                    </p>
                                </div>
                                <div>
                                    <p className="text-xs uppercase tracking-wide text-muted">
                                        Selling
                                    </p>
                                    <p className="mt-0.5 font-medium text-text">
                                        {formatCurrency(form.data.selling_actual || 0)}
                                    </p>
                                    <p className="text-xs text-muted">
                                        Target {formatCurrency(form.data.selling_target || 0)}
                                    </p>
                                </div>
                            </div>
                            <div className="grid grid-cols-2 gap-3">
                                <div>
                                    <p className="text-xs uppercase tracking-wide text-muted">
                                        Booth
                                    </p>
                                    <p className="mt-0.5 font-medium text-text">
                                        {formatNumber(boothTotal)} pcs
                                    </p>
                                </div>
                                <div>
                                    <p className="text-xs uppercase tracking-wide text-muted">
                                        Toko
                                    </p>
                                    <p className="mt-0.5 font-medium text-text">
                                        {formatNumber(storeTotal)} pcs
                                    </p>
                                </div>
                            </div>
                            <div>
                                <p className="text-xs uppercase tracking-wide text-muted">
                                    Learning
                                </p>
                                <p className="mt-0.5 whitespace-pre-wrap text-text">
                                    {form.data.learning || 'Belum diisi'}
                                </p>
                            </div>
                            <div className="flex items-center gap-2 rounded-lg bg-page px-3 py-2 text-xs text-muted">
                                <FileText className="h-3.5 w-3.5" />
                                {form.data.learning.length}/3000 karakter ·{' '}
                                Dokumentasi foto dan video diunggah melalui Laporan Activity.
                            </div>
                        </CardContent>
                    </Card>
                </aside>
            </div>
        </AppLayout>
    );
}
