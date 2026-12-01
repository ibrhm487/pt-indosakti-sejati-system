import QuarterlyTargetsEditor from '@/Components/QuarterlyTargetsEditor';
import AppLayout from '@/Layouts/AppLayout';
import { Head } from '@inertiajs/react';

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

export default function FjpQuarterlyTargets({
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
                title="Target Kuartal"
                subtitle="Ruang kerja permitter — kelola aturan periode kuartal berdasarkan tanggal manual."
                brands={brands}
                brandId={brandId}
                year={year}
                rules={rules}
                indexRoute="fjp.quarterly-targets.index"
                storeRoute="fjp.quarterly-target-rules.store"
                updateRoute="fjp.quarterly-target-rules.update"
                destroyRoute="fjp.quarterly-target-rules.destroy"
            />
        </AppLayout>
    );
}
