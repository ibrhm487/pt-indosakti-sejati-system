import { ConfirmButton, FilterCard, PageHeader, Pagination } from '@/Components/AppBits';
import { Button, Field, Input, Modal, Select, Textarea, TBody, TD, TH, THead, TR } from '@/Components/ui';
import AppLayout from '@/Layouts/AppLayout';
import { Head, router, useForm } from '@inertiajs/react';
import { FormEvent, useEffect, useState } from 'react';
import { Pencil, Plus, Trash2 } from 'lucide-react';

type TeamMember = {
    id: number;
    personnel_id: number;
    position: string;
    name: string;
    phone: string | null;
};

type ScheduleRow = {
    id: number;
    event_name: string;
    brand: string | null;
    brand_id: number | null;
    event_date: string;
    start_time: string;
    end_time: string;
    venue: string;
    location: string | null;
    team_number: number;
    team_label: string;
    pic: string | null;
    pic_id: number | null;
    remark: string | null;
    team_members: TeamMember[];
    team_assignment_status: string;
};

type Paginator = {
    data: ScheduleRow[];
    links: { url: string | null; label: string; active: boolean }[];
    from: number | null;
    to: number | null;
    total: number;
    per_page: number;
};

type ScheduleFormData = {
    event_name: string;
    brand_id: string;
    event_date: string;
    start_time: string;
    end_time: string;
    venue: string;
    location: string;
    team_number: string;
    pic_id: string;
};

type Props = {
    rows: Paginator;
    filters: {
        search: string;
        brand_id: number | null;
        date_from: string;
        date_to: string;
        per_page: number;
    };
    totalCount: number;
    brands: { id: number; name: string }[];
    pics: { id: number; name: string }[];
    teamPersonnel: { id: number; user_id: number; name: string; role: string; phone: string | null }[];
    canManage: boolean;
    canAssignMembers: boolean;
    canMonitor: boolean;
};

const emptySchedule: ScheduleFormData = {
    event_name: '',
    brand_id: '',
    event_date: '',
    start_time: '',
    end_time: '',
    venue: '',
    location: '',
    team_number: '1',
    pic_id: '',
};

function formatDate(value: string): string {
    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    }).format(new Date(`${value}T00:00:00`));
}

function RemarkEditor({ row, editable }: { row: ScheduleRow; editable: boolean }) {
    const [remark, setRemark] = useState(row.remark ?? '');
    const [feedback, setFeedback] = useState('');

    useEffect(() => {
        setRemark(row.remark ?? '');
    }, [row.remark]);

    const save = () => {
        if (!editable || remark === (row.remark ?? '')) {
            return;
        }

        router.patch(route('team-schedules.remark', row.id), { remark }, {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => setFeedback('Tersimpan'),
            onError: () => setFeedback('Gagal menyimpan remark.'),
        });
    };

    return (
        <div className="min-w-48 space-y-1">
            {editable ? (
                <Textarea
                    value={remark}
                    maxLength={1000}
                    rows={2}
                    placeholder="Catatan untuk event ini..."
                    aria-label={`Remark ${row.event_name}`}
                    onChange={(event) => setRemark(event.target.value)}
                    onBlur={save}
                />
            ) : (
                <span className="text-xs text-muted">{remark || '—'}</span>
            )}
            {feedback && (
                <span className={feedback === 'Tersimpan' ? 'text-[11px] text-success' : 'text-[11px] text-danger'}>
                    {feedback}
                </span>
            )}
        </div>
    );
}

export default function TeamSchedulesIndex({
    rows,
    filters,
    totalCount,
    brands,
    pics,
    teamPersonnel,
    canManage,
    canAssignMembers,
    canMonitor,
}: Props) {
    const [search, setSearch] = useState(filters.search);
    const [brandId, setBrandId] = useState(filters.brand_id ? String(filters.brand_id) : '');
    const [dateFrom, setDateFrom] = useState(filters.date_from);
    const [dateTo, setDateTo] = useState(filters.date_to);
    const [scheduleModalOpen, setScheduleModalOpen] = useState(false);
    const [editingSchedule, setEditingSchedule] = useState<ScheduleRow | null>(null);
    const [memberSchedule, setMemberSchedule] = useState<ScheduleRow | null>(null);
    const scheduleForm = useForm<ScheduleFormData>(emptySchedule);
    const memberForm = useForm({
        team_leader_personnel_id: '',
        spg_personnel_id: '',
    });
    const canShowMembers = canAssignMembers || canMonitor;

    useEffect(() => {
        setSearch(filters.search);
        setBrandId(filters.brand_id ? String(filters.brand_id) : '');
        setDateFrom(filters.date_from);
        setDateTo(filters.date_to);
    }, [filters]);

    const applyFilters = (event: FormEvent) => {
        event.preventDefault();
        router.get(route('team-schedules.index'), {
            search,
            brand_id: brandId || undefined,
            date_from: dateFrom || undefined,
            date_to: dateTo || undefined,
            per_page: filters.per_page,
        }, { preserveScroll: true, preserveState: true });
    };

    const openCreateSchedule = () => {
        setEditingSchedule(null);
        scheduleForm.setData(emptySchedule);
        scheduleForm.clearErrors();
        setScheduleModalOpen(true);
    };

    const openEditSchedule = (row: ScheduleRow) => {
        setEditingSchedule(row);
        scheduleForm.setData({
            event_name: row.event_name,
            brand_id: row.brand_id ? String(row.brand_id) : '',
            event_date: row.event_date,
            start_time: row.start_time,
            end_time: row.end_time,
            venue: row.venue,
            location: row.location ?? '',
            team_number: String(row.team_number),
            pic_id: row.pic_id ? String(row.pic_id) : '',
        });
        scheduleForm.clearErrors();
        setScheduleModalOpen(true);
    };

    const submitSchedule = (event: FormEvent) => {
        event.preventDefault();
        const options = {
            preserveScroll: true,
            onSuccess: () => setScheduleModalOpen(false),
        };

        if (editingSchedule) {
            scheduleForm.put(route('team-schedules.update', editingSchedule.id), options);
        } else {
            scheduleForm.post(route('team-schedules.store'), options);
        }
    };

    const openMemberModal = (row: ScheduleRow) => {
        const teamLeader = row.team_members.find((member) => member.position === 'Team Leader');
        const spg = row.team_members.find((member) => member.position === 'SPG');
        setMemberSchedule(row);
        memberForm.setData({
            team_leader_personnel_id: teamLeader ? String(teamLeader.personnel_id) : '',
            spg_personnel_id: spg ? String(spg.personnel_id) : '',
        });
        memberForm.clearErrors();
    };

    const submitMembers = (event: FormEvent) => {
        event.preventDefault();
        if (!memberSchedule) {
            return;
        }

        memberForm.put(route('team-schedules.members.update', memberSchedule.id), {
            preserveScroll: true,
            onSuccess: () => setMemberSchedule(null),
        });
    };

    return (
        <AppLayout title="Pembagian Tim">
            <Head title="Pembagian Tim Event" />
            <PageHeader
                title="Pembagian Tim"
                subtitle="Jadwal event ini dicatat terpisah dari FJP. Urutan sekolah dan data FJP tetap dikelola di halaman FJP."
            >
                {canManage && (
                    <Button type="button" onClick={openCreateSchedule}>
                        <Plus className="h-4 w-4" />
                        Tambah jadwal event
                    </Button>
                )}
            </PageHeader>

            <FilterCard className="mb-4">
                <form onSubmit={applyFilters} className="grid gap-3 md:grid-cols-2 xl:grid-cols-5">
                    <Input
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                        placeholder="Cari nama event atau lokasi..."
                        aria-label="Cari nama event atau lokasi"
                    />
                    <Select value={brandId} onChange={(event) => setBrandId(event.target.value)} aria-label="Filter brand">
                        <option value="">Semua brand</option>
                        {brands.map((brand) => <option key={brand.id} value={brand.id}>{brand.name}</option>)}
                    </Select>
                    <Input type="date" value={dateFrom} onChange={(event) => setDateFrom(event.target.value)} aria-label="Tanggal mulai" />
                    <Input type="date" value={dateTo} onChange={(event) => setDateTo(event.target.value)} aria-label="Tanggal sampai" />
                    <div className="flex items-center gap-2">
                        <Button type="submit" variant="primary">Terapkan</Button>
                        <Button type="button" variant="outline" onClick={() => router.get(route('team-schedules.index'))}>
                            Reset
                        </Button>
                    </div>
                </form>
            </FilterCard>

            <div className="mb-3 text-sm text-muted">
                {rows.from ?? 0}–{rows.to ?? 0} dari {totalCount} jadwal event
                {canMonitor && <span className="ml-2 rounded-full bg-page px-2 py-1 text-xs">Pemantauan</span>}
            </div>

            <div className="overflow-auto rounded-xl border border-border bg-surface">
                <table className="min-w-[1360px] w-full border-collapse text-sm [&_td]:border [&_td]:border-border [&_td]:px-3 [&_td]:py-3 [&_th]:border [&_th]:border-border [&_th]:bg-emerald-800 [&_th]:px-3 [&_th]:py-3 [&_th]:text-left [&_th]:font-semibold [&_th]:text-white">
                    <THead>
                        <TR>
                            <TH className="w-14">No</TH>
                            <TH className="min-w-40">Tanggal &amp; Jam</TH>
                            <TH className="min-w-64">Event / Lokasi</TH>
                            <TH className="min-w-32">Brand</TH>
                            <TH className="min-w-32">Kelompok Tim</TH>
                            {canShowMembers && <TH className="min-w-60">Anggota Tim</TH>}
                            <TH className="min-w-44">PIC</TH>
                            {canAssignMembers && <TH className="min-w-52">Catatan PIC</TH>}
                            <TH className="min-w-48">Status Pembagian</TH>
                            {(canManage || canAssignMembers) && <TH className="min-w-28">Aksi</TH>}
                        </TR>
                    </THead>
                    {rows.data.length > 0 ? (
                        <TBody>
                            {rows.data.map((row, index) => (
                                <TR key={row.id} className="align-top even:bg-page/40 hover:bg-emerald-50/60">
                                    <TD className="text-xs tabular-nums text-muted">
                                        {String((rows.from ?? 1) + index).padStart(2, '0')}
                                    </TD>
                                    <TD className="whitespace-nowrap">
                                        <div className="font-medium text-text">{formatDate(row.event_date)}</div>
                                        <div className="mt-1 font-mono text-xs text-muted">{row.start_time}–{row.end_time}</div>
                                    </TD>
                                    <TD>
                                        <div className="font-semibold text-text">{row.event_name}</div>
                                        <div className="mt-1 text-xs text-muted">{row.venue}</div>
                                        {row.location && <div className="mt-1 text-xs text-muted">{row.location}</div>}
                                    </TD>
                                    <TD>{row.brand ?? '—'}</TD>
                                    <TD className="font-semibold text-text">{row.team_label}</TD>
                                    {canShowMembers && (
                                        <TD>
                                            {row.team_members.length ? (
                                                <div className="space-y-2">
                                                    {row.team_members.map((member) => (
                                                        <div key={member.id} className="flex items-center justify-between gap-2">
                                                            <div>
                                                                <div className="font-medium text-text">{member.name}</div>
                                                                <div className="text-xs text-muted">
                                                                    {member.position}{member.phone ? ` · ${member.phone}` : ''}
                                                                </div>
                                                            </div>
                                                            {canAssignMembers && (
                                                                <div className="flex shrink-0 items-center gap-1">
                                                                    <Button
                                                                        type="button"
                                                                        variant="outline"
                                                                        size="sm"
                                                                        aria-label={`Ubah pembagian anggota ${member.name}`}
                                                                        onClick={() => openMemberModal(row)}
                                                                    >
                                                                        <Pencil className="h-3.5 w-3.5" />
                                                                    </Button>
                                                                    <ConfirmButton
                                                                        title="Hapus Personel"
                                                                        description={`Hapus ${member.name} dari ${row.team_label}?`}
                                                                        onConfirm={() => router.delete(
                                                                            route('team-schedules.members.destroy', {
                                                                                teamSchedule: row.id,
                                                                                member: member.id,
                                                                            }),
                                                                            { preserveScroll: true },
                                                                        )}
                                                                    >
                                                                        <Trash2 className="h-3.5 w-3.5" />
                                                                    </ConfirmButton>
                                                                </div>
                                                            )}
                                                        </div>
                                                    ))}
                                                </div>
                                            ) : (
                                                <span className="text-xs text-muted">Belum dibagikan PIC</span>
                                            )}
                                        </TD>
                                    )}
                                    <TD>{row.pic ?? '—'}</TD>
                                    {canAssignMembers && (
                                        <TD>
                                            <RemarkEditor row={row} editable />
                                        </TD>
                                    )}
                                    <TD>
                                        <span className="inline-flex rounded-full bg-page px-2.5 py-1 text-xs font-medium text-muted">
                                            {row.team_assignment_status}
                                        </span>
                                    </TD>
                                    {(canManage || canAssignMembers) && (
                                        <TD>
                                            <div className="flex flex-wrap gap-1">
                                                {canManage && (
                                                    <>
                                                        <Button type="button" variant="outline" size="sm" aria-label={`Ubah ${row.event_name}`} onClick={() => openEditSchedule(row)}>
                                                            <Pencil className="h-3.5 w-3.5" />
                                                        </Button>
                                                        <ConfirmButton
                                                            title="Hapus Jadwal"
                                                            description={`Hapus ${row.team_label} untuk ${row.event_name}?`}
                                                            onConfirm={() => router.delete(route('team-schedules.destroy', row.id), { preserveScroll: true })}
                                                        >
                                                            <Trash2 className="h-3.5 w-3.5" />
                                                        </ConfirmButton>
                                                    </>
                                                )}
                                                {canAssignMembers && (
                                                    <Button type="button" size="sm" onClick={() => openMemberModal(row)}>
                                                        {row.team_members.length ? 'Ubah anggota' : 'Bagikan anggota'}
                                                    </Button>
                                                )}
                                            </div>
                                        </TD>
                                    )}
                                </TR>
                            ))}
                        </TBody>
                    ) : (
                        <TBody>
                            <TR>
                                <TD colSpan={7 + Number(canShowMembers) + Number(canAssignMembers) + Number(canManage || canAssignMembers)} className="py-12 text-center text-muted">
                                    Belum ada jadwal event mandiri yang sesuai.
                                </TD>
                            </TR>
                        </TBody>
                    )}
                </table>
            </div>
            <Pagination paginator={rows} />

            <Modal
                open={scheduleModalOpen}
                onClose={() => setScheduleModalOpen(false)}
                title={editingSchedule ? 'Ubah Jadwal Event' : 'Tambah Jadwal Event'}
                description="Data ini berdiri sendiri dan tidak membuat atau mengubah baris FJP."
                size="xl"
                footer={
                    <>
                        <Button type="button" variant="outline" onClick={() => setScheduleModalOpen(false)}>Batal</Button>
                        <Button type="submit" form="team-schedule-form" disabled={scheduleForm.processing}>
                            {scheduleForm.processing ? 'Menyimpan...' : 'Simpan jadwal'}
                        </Button>
                    </>
                }
            >
                <form id="team-schedule-form" onSubmit={submitSchedule} className="grid gap-x-4 md:grid-cols-2">
                    <Field label="Nama event" required error={scheduleForm.errors.event_name}>
                        <Input value={scheduleForm.data.event_name} onChange={(event) => scheduleForm.setData('event_name', event.target.value)} />
                    </Field>
                    <Field label="Brand">
                        <Select value={scheduleForm.data.brand_id} onChange={(event) => scheduleForm.setData('brand_id', event.target.value)}>
                            <option value="">Tanpa brand</option>
                            {brands.map((brand) => <option key={brand.id} value={brand.id}>{brand.name}</option>)}
                        </Select>
                    </Field>
                    <Field label="Tanggal" required error={scheduleForm.errors.event_date}>
                        <Input type="date" value={scheduleForm.data.event_date} onChange={(event) => scheduleForm.setData('event_date', event.target.value)} />
                    </Field>
                    <div className="grid grid-cols-2 gap-3">
                        <Field label="Jam mulai" required error={scheduleForm.errors.start_time}>
                            <Input type="time" value={scheduleForm.data.start_time} onChange={(event) => scheduleForm.setData('start_time', event.target.value)} />
                        </Field>
                        <Field label="Jam selesai" required error={scheduleForm.errors.end_time}>
                            <Input type="time" value={scheduleForm.data.end_time} onChange={(event) => scheduleForm.setData('end_time', event.target.value)} />
                        </Field>
                    </div>
                    <Field label="Lokasi / venue" required error={scheduleForm.errors.venue}>
                        <Input value={scheduleForm.data.venue} onChange={(event) => scheduleForm.setData('venue', event.target.value)} />
                    </Field>
                    <Field label="Alamat / keterangan lokasi" error={scheduleForm.errors.location}>
                        <Input value={scheduleForm.data.location} onChange={(event) => scheduleForm.setData('location', event.target.value)} />
                    </Field>
                    <Field label="Nomor kelompok tim" required error={scheduleForm.errors.team_number}>
                        <Input type="number" min={1} max={99} value={scheduleForm.data.team_number} onChange={(event) => scheduleForm.setData('team_number', event.target.value)} />
                    </Field>
                    <Field label="PIC penanggung jawab" error={scheduleForm.errors.pic_id}>
                        <Select value={scheduleForm.data.pic_id} onChange={(event) => scheduleForm.setData('pic_id', event.target.value)}>
                            <option value="">Belum ditentukan</option>
                            {pics.map((pic) => <option key={pic.id} value={pic.id}>{pic.name}</option>)}
                        </Select>
                    </Field>
                </form>
            </Modal>

            <Modal
                open={memberSchedule !== null}
                onClose={() => setMemberSchedule(null)}
                title="Pembagian Anggota Tim"
                description={memberSchedule ? `${memberSchedule.event_name} · Tim ${memberSchedule.team_number} · ${formatDate(memberSchedule.event_date)}` : undefined}
                footer={
                    <>
                        <Button type="button" variant="outline" onClick={() => setMemberSchedule(null)}>Batal</Button>
                        <Button type="submit" form="team-schedule-members-form" disabled={memberForm.processing}>
                            {memberForm.processing ? 'Menyimpan...' : 'Simpan anggota'}
                        </Button>
                    </>
                }
            >
                <form id="team-schedule-members-form" onSubmit={submitMembers}>
                    <Field label="Team Leader" required error={memberForm.errors.team_leader_personnel_id}>
                        <Select value={memberForm.data.team_leader_personnel_id} onChange={(event) => memberForm.setData('team_leader_personnel_id', event.target.value)}>
                            <option value="">Pilih Team Leader</option>
                            {teamPersonnel.filter((person) => person.role.trim().toLowerCase() === 'team leader').map((person) => (
                                <option key={person.id} value={person.id}>{person.name}{person.phone ? ` · ${person.phone}` : ''}</option>
                            ))}
                        </Select>
                    </Field>
                    <Field label="SPG" required error={memberForm.errors.spg_personnel_id}>
                        <Select value={memberForm.data.spg_personnel_id} onChange={(event) => memberForm.setData('spg_personnel_id', event.target.value)}>
                            <option value="">Pilih SPG</option>
                            {teamPersonnel.filter((person) => person.role.trim().toLowerCase() === 'spg').map((person) => (
                                <option key={person.id} value={person.id}>{person.name}{person.phone ? ` · ${person.phone}` : ''}</option>
                            ))}
                        </Select>
                    </Field>
                    {teamPersonnel.length === 0 && (
                        <p role="alert" className="rounded-lg border border-warning/40 bg-warning/10 p-3 text-sm text-warning">
                            Belum ada personel Tim aktif yang terhubung ke akun pengguna.
                        </p>
                    )}
                </form>
            </Modal>
        </AppLayout>
    );
}
