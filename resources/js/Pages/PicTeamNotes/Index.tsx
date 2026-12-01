import { ConfirmButton, PageHeader, Pagination } from '@/Components/AppBits';
import { Button, Field, Input, Modal, Textarea, TBody, TD, TH, THead, TR } from '@/Components/ui';
import AppLayout from '@/Layouts/AppLayout';
import { Head, router, useForm } from '@inertiajs/react';
import { FormEvent, useState } from 'react';
import { Pencil, Plus, Trash2 } from 'lucide-react';

type NoteRow = {
    id: number;
    event_date: string;
    venue_name: string;
    member_names: string;
    remark: string | null;
};

type Paginator = {
    data: NoteRow[];
    links: { url: string | null; label: string; active: boolean }[];
    from: number | null;
    to: number | null;
    total: number;
    per_page: number;
};

type NoteFormData = {
    event_date: string;
    venue_name: string;
    member_names: string;
    remark: string;
};

const emptyNote: NoteFormData = {
    event_date: '',
    venue_name: '',
    member_names: '',
    remark: '',
};

function formatDate(value: string): string {
    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    }).format(new Date(`${value}T00:00:00`));
}

export default function PicTeamNotesIndex({ rows }: { rows: Paginator }) {
    const [modalOpen, setModalOpen] = useState(false);
    const [editingNote, setEditingNote] = useState<NoteRow | null>(null);
    const form = useForm<NoteFormData>(emptyNote);

    const openCreate = () => {
        setEditingNote(null);
        form.setData(emptyNote);
        form.clearErrors();
        setModalOpen(true);
    };

    const openEdit = (note: NoteRow) => {
        setEditingNote(note);
        form.setData({
            event_date: note.event_date,
            venue_name: note.venue_name,
            member_names: note.member_names,
            remark: note.remark ?? '',
        });
        form.clearErrors();
        setModalOpen(true);
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const options = {
            preserveScroll: true,
            onSuccess: () => setModalOpen(false),
        };

        if (editingNote) {
            form.put(route('pic-team-notes.update', editingNote.id), options);
        } else {
            form.post(route('pic-team-notes.store'), options);
        }
    };

    return (
        <AppLayout title="Catatan PIC">
            <Head title="Catatan PIC" />
            <PageHeader
                title="Catatan PIC"
                subtitle="Pendataan anggota tim secara manual. Catatan ini tidak mengubah roster resmi maupun data FJP."
            >
                <Button type="button" onClick={openCreate}>
                    <Plus className="h-4 w-4" />
                    Tambah baris
                </Button>
            </PageHeader>

            <div className="mb-3 text-sm text-muted">
                {rows.from ?? 0}–{rows.to ?? 0} dari {rows.total} catatan
            </div>

            <div className="overflow-auto rounded-xl border border-border bg-surface">
                <table className="min-w-[960px] w-full border-collapse text-sm [&_td]:border [&_td]:border-border [&_td]:px-3 [&_td]:py-3 [&_th]:border [&_th]:border-border [&_th]:bg-emerald-800 [&_th]:px-3 [&_th]:py-3 [&_th]:text-left [&_th]:font-semibold [&_th]:text-white">
                    <THead>
                        <TR>
                            <TH className="w-14">No</TH>
                            <TH className="min-w-40">Tanggal</TH>
                            <TH className="min-w-56">Nama venue</TH>
                            <TH className="min-w-64">Nama anggota tim</TH>
                            <TH className="min-w-56">Remark</TH>
                            <TH className="min-w-28">Aksi</TH>
                        </TR>
                    </THead>
                    {rows.data.length > 0 ? (
                        <TBody>
                            {rows.data.map((row, index) => (
                                <TR key={row.id} className="align-top even:bg-page/40 hover:bg-emerald-50/60">
                                    <TD className="text-xs tabular-nums text-muted">
                                        {String((rows.from ?? 1) + index).padStart(2, '0')}
                                    </TD>
                                    <TD className="whitespace-nowrap">{formatDate(row.event_date)}</TD>
                                    <TD className="font-medium text-text">{row.venue_name}</TD>
                                    <TD className="whitespace-pre-line">{row.member_names}</TD>
                                    <TD className="whitespace-pre-line text-muted">{row.remark || '—'}</TD>
                                    <TD>
                                        <div className="flex items-center gap-1">
                                            <Button
                                                type="button"
                                                variant="outline"
                                                size="sm"
                                                aria-label={`Ubah catatan ${row.venue_name}`}
                                                onClick={() => openEdit(row)}
                                            >
                                                <Pencil className="h-3.5 w-3.5" />
                                            </Button>
                                            <ConfirmButton
                                                title="Hapus Catatan PIC"
                                                description={`Hapus catatan anggota tim untuk ${row.venue_name}?`}
                                                onConfirm={() => router.delete(
                                                    route('pic-team-notes.destroy', row.id),
                                                    { preserveScroll: true },
                                                )}
                                            >
                                                <Trash2 className="h-3.5 w-3.5" />
                                            </ConfirmButton>
                                        </div>
                                    </TD>
                                </TR>
                            ))}
                        </TBody>
                    ) : (
                        <TBody>
                            <TR>
                                <TD colSpan={6} className="py-12 text-center text-muted">
                                    Belum ada catatan anggota tim. Pilih “Tambah baris” untuk mulai mendata.
                                </TD>
                            </TR>
                        </TBody>
                    )}
                </table>
            </div>
            <Pagination paginator={rows} />

            <Modal
                open={modalOpen}
                onClose={() => setModalOpen(false)}
                title={editingNote ? 'Ubah Catatan PIC' : 'Tambah Catatan PIC'}
                description="Isi satu atau beberapa nama anggota tim secara manual; gunakan baris baru untuk memisahkan nama."
                footer={
                    <>
                        <Button type="button" variant="outline" onClick={() => setModalOpen(false)}>Batal</Button>
                        <Button type="submit" form="pic-team-note-form" disabled={form.processing}>
                            {form.processing ? 'Menyimpan...' : 'Simpan baris'}
                        </Button>
                    </>
                }
            >
                <form id="pic-team-note-form" onSubmit={submit} className="grid gap-3">
                    <Field label="Tanggal" required error={form.errors.event_date}>
                        <Input
                            type="date"
                            value={form.data.event_date}
                            onChange={(event) => form.setData('event_date', event.target.value)}
                        />
                    </Field>
                    <Field label="Nama venue" required error={form.errors.venue_name}>
                        <Input
                            value={form.data.venue_name}
                            onChange={(event) => form.setData('venue_name', event.target.value)}
                        />
                    </Field>
                    <Field label="Nama anggota tim" required error={form.errors.member_names}>
                        <Textarea
                            rows={4}
                            maxLength={5000}
                            placeholder="Satu nama anggota per baris"
                            value={form.data.member_names}
                            onChange={(event) => form.setData('member_names', event.target.value)}
                        />
                    </Field>
                    <Field label="Remark" error={form.errors.remark}>
                        <Textarea
                            rows={3}
                            maxLength={2000}
                            value={form.data.remark}
                            onChange={(event) => form.setData('remark', event.target.value)}
                        />
                    </Field>
                </form>
            </Modal>
        </AppLayout>
    );
}
