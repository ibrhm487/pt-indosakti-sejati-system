import { ConfirmButton } from '@/Components/AppBits';
import { Button } from '@/Components/ui';
import { router, useForm } from '@inertiajs/react';
import { Pencil, Trash2 } from 'lucide-react';
import { ChangeEvent } from 'react';

type ReplaceRoute = 'document-reports.documents.replace' | 'activity-reports.documents.replace';
type DeleteRoute = 'document-reports.documents.destroy' | 'activity-reports.documents.destroy';

export default function ReportMediaReplace({
    routeName,
    deleteRouteName,
    reportId,
    documentId,
    category,
}: {
    routeName: ReplaceRoute;
    deleteRouteName: DeleteRoute;
    reportId: number;
    documentId: number;
    category: 'photo' | 'video';
}) {
    const form = useForm<{ file: File | null }>({ file: null });

    const replace = (event: ChangeEvent<HTMLInputElement>) => {
        const input = event.currentTarget;
        const file = input.files?.[0];
        if (!file) return;

        form.transform(() => ({ file }));
        form.put(route(routeName, [reportId, documentId]), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                input.value = '';
            },
        });
    };

    return (
        <div className="flex flex-wrap gap-2 p-2">
            <label className="inline-flex cursor-pointer">
                <input
                    type="file"
                    accept={category === 'photo' ? 'image/jpeg,image/png,image/webp' : 'video/mp4,video/quicktime,video/webm'}
                    className="sr-only"
                    disabled={form.processing}
                    onChange={replace}
                />
                <Button type="button" variant="outline" disabled={form.processing} asChild>
                    <span><Pencil className="h-3.5 w-3.5" /> {form.processing ? 'Mengganti...' : 'Ganti file'}</span>
                </Button>
            </label>
            {category === 'photo' && (
                <ConfirmButton
                    onConfirm={() => router.delete(route(deleteRouteName, [reportId, documentId]), { preserveScroll: true })}
                    title="Hapus foto?"
                    description="Foto ini akan dihapus dari laporan dan tidak dapat dipulihkan."
                    confirmLabel="Hapus foto"
                    variant="destructive"
                    size="sm"
                >
                    <Trash2 className="h-3.5 w-3.5" />
                    Hapus foto
                </ConfirmButton>
            )}
            {form.errors.file && <p className="mt-1 text-xs text-danger">{form.errors.file}</p>}
        </div>
    );
}
