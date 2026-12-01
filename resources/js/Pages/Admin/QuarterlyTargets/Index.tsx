import QuarterlyTargetsEditor from '@/Components/QuarterlyTargetsEditor';
import { Button } from '@/Components/ui';
import AppLayout from '@/Layouts/AppLayout';
import { Head, router } from '@inertiajs/react';

type Brand = {
    id: number;
    name: string;
};

type Rule = {
    id: number;
    name: string;
    start_date: string;
    end_date: string;
    target_cups: number;
    target_shifts: number;
};

export default function QuarterlyTargetsIndex({
    brands,
    brandId,
    year,
    rules,
}: {
    brands: Brand[];
    brandId: number | null;
    year: number;
    rules: Rule[];
}) {
    return (
        <AppLayout title="Target Kuartal">
            <Head title="Target Kuartal" />
            <QuarterlyTargetsEditor
                title="Pengaturan Target Kuartal"
                subtitle="Atur periode kuartal secara manual berdasarkan tanggal, tahun, target shift, dan cups."
                brands={brands}
                brandId={brandId}
                year={year}
                rules={rules}
                indexRoute="admin.quarterly-targets.index"
                storeRoute="admin.quarterly-target-rules.store"
                updateRoute="admin.quarterly-target-rules.update"
                destroyRoute="admin.quarterly-target-rules.destroy"
                headerActions={
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        onClick={() => router.visit(route('fjp.quarterly-targets.index'))}
                    >
                        Halaman FJP
                    </Button>
                }
            />
        </AppLayout>
    );
}
