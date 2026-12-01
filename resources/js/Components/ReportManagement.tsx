import { Button, Field, Input, Select } from '@/Components/ui';
import { useForm } from '@inertiajs/react';
import { Pencil, Plus, Save, Trash2, Upload } from 'lucide-react';
import { ChangeEvent, FormEvent, useRef, useState } from 'react';

type ReportMember = { id: number; name: string; position: 'TL' | 'SPG' | 'CREW' };
type EditableReportMember = { name: string; position: string };
type ReportKind = 'document' | 'activity';

export default function ReportManagement({
    kind,
    reportId,
    venueName,
    members,
}: {
    kind: ReportKind;
    reportId: number;
    venueName: string;
    members: ReportMember[];
}) {
    const [editing, setEditing] = useState(false);
    const photosInput = useRef<HTMLInputElement | null>(null);
    const routePrefix = kind === 'document' ? 'document-reports' : 'activity-reports';
    const editForm = useForm<{ venue_name: string; members: EditableReportMember[] }>({
        venue_name: venueName,
        members: members.map(({ name, position }) => ({ name, position })),
    });
    const photosForm = useForm<{ photos: File[] }>({ photos: [] });

    const updateMember = (index: number, field: 'name' | 'position', value: string) => {
        editForm.setData('members', editForm.data.members.map((member, memberIndex) =>
            memberIndex === index ? { ...member, [field]: value } : member,
        ));
    };

    const saveDetails = (event: FormEvent) => {
        event.preventDefault();
        editForm.put(route(`${routePrefix}.update`, reportId), {
            preserveScroll: true,
            onSuccess: () => setEditing(false),
        });
    };

    const addPhotos = (event: FormEvent) => {
        event.preventDefault();
        photosForm.post(route(`${routePrefix}.photos.store`, reportId), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                photosForm.reset();
                if (photosInput.current) {
                    photosInput.current.value = '';
                }
            },
        });
    };

    const selectPhotos = (event: ChangeEvent<HTMLInputElement>) => {
        photosForm.setData('photos', Array.from(event.target.files ?? []));
    };

    return (
        <div className="space-y-3 rounded-xl border border-border bg-page/40 p-3">
            <div className="flex flex-wrap gap-2">
                <Button type="button" size="sm" variant="outline" onClick={() => setEditing(!editing)}>
                    <Pencil className="h-4 w-4" />
                    {editing ? 'Tutup edit' : 'Edit laporan'}
                </Button>
                <form onSubmit={addPhotos} className="flex flex-wrap items-center gap-2">
                    <input
                        ref={photosInput}
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        multiple
                        onChange={selectPhotos}
                        className="block max-w-full text-xs text-muted file:me-2 file:rounded-md file:border-0 file:bg-surface file:px-3 file:py-2 file:text-xs file:font-medium file:text-text"
                    />
                    <Button type="submit" size="sm" variant="outline" disabled={photosForm.processing || photosForm.data.photos.length === 0}>
                        <Upload className="h-4 w-4" />
                        {photosForm.processing ? 'Mengunggah...' : `Tambah foto${photosForm.data.photos.length ? ` (${photosForm.data.photos.length})` : ''}`}
                    </Button>
                </form>
            </div>
            {photosForm.errors.photos && <p className="text-xs text-danger">{photosForm.errors.photos}</p>}
            {photosForm.errors['photos.0'] && <p className="text-xs text-danger">{photosForm.errors['photos.0']}</p>}

            {editing && (
                <form onSubmit={saveDetails} className="space-y-3 border-t border-border pt-3">
                    <Field label="Nama venue" required error={editForm.errors.venue_name}>
                        <Input
                            required
                            maxLength={255}
                            value={editForm.data.venue_name}
                            onChange={(event) => editForm.setData('venue_name', event.target.value)}
                        />
                    </Field>
                    <div className="space-y-2">
                        <div className="flex items-center justify-between gap-2">
                            <p className="text-sm font-medium text-text">Anggota tim</p>
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                onClick={() => editForm.setData('members', [...editForm.data.members, { name: '', position: '' }])}
                            >
                                <Plus className="h-4 w-4" />
                                Tambah anggota
                            </Button>
                        </div>
                        {editForm.errors.members && <p className="text-xs text-danger">{editForm.errors.members}</p>}
                        {editForm.data.members.map((member, index) => (
                            <div key={index} className="grid gap-2 rounded-lg border border-border bg-surface p-3 sm:grid-cols-[1fr_150px_auto]">
                                <Field label={`Nama anggota ${index + 1}`} required error={editForm.errors[`members.${index}.name`]}>
                                    <Input
                                        required
                                        maxLength={255}
                                        value={member.name}
                                        onChange={(event) => updateMember(index, 'name', event.target.value)}
                                        placeholder="Nama anggota"
                                    />
                                </Field>
                                <Field label="Jabatan" required error={editForm.errors[`members.${index}.position`]}>
                                    <Select
                                        required
                                        value={member.position}
                                        onChange={(event) => updateMember(index, 'position', event.target.value)}
                                    >
                                        <option value="">Pilih jabatan</option>
                                        <option value="TL">TL</option>
                                        <option value="SPG">SPG</option>
                                        <option value="CREW">CREW</option>
                                    </Select>
                                </Field>
                                <div className="flex items-end">
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="outline"
                                        aria-label={`Hapus anggota ${index + 1}`}
                                        disabled={editForm.data.members.length <= 1}
                                        onClick={() => editForm.setData('members', editForm.data.members.filter((_, memberIndex) => memberIndex !== index))}
                                    >
                                        <Trash2 className="h-4 w-4" />
                                    </Button>
                                </div>
                            </div>
                        ))}
                    </div>
                    <Button type="submit" size="sm" disabled={editForm.processing}>
                        <Save className="h-4 w-4" />
                        {editForm.processing ? 'Menyimpan...' : 'Simpan perubahan'}
                    </Button>
                </form>
            )}
        </div>
    );
}
