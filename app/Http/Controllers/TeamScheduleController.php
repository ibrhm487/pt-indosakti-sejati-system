<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\EventTeamMember;
use App\Models\Personnel;
use App\Models\TeamSchedule;
use App\Models\TeamScheduleMember;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TeamScheduleController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $canManage = $user->hasPermission('team_schedules.manage');
        $canAssignMembers = $user->hasPermission('team_schedules.assign_members');
        $canMonitor = $user->hasRole('admin_event') || $user->hasFullAccess();
        $canViewMembers = $canAssignMembers || $canMonitor || $user->hasFullAccess();
        $canViewRemark = $canAssignMembers || $user->hasFullAccess();

        abort_unless($canManage || $canAssignMembers || $canMonitor, 403);

        $query = TeamSchedule::query()
            ->with([
                'brand:id,name',
                'pic:id,name',
                'members.personnel:id,user_id,name,role,phone',
                'members.personnel.user:id,name,phone',
            ]);

        if ($search = $request->string('search')->toString()) {
            $query->where(function (Builder $query) use ($search): void {
                $query->where('event_name', 'like', "%{$search}%")
                    ->orWhere('venue', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%");
            });
        }

        $brandId = $request->integer('brand_id') ?: null;
        if ($brandId !== null) {
            $query->where('brand_id', $brandId);
        }

        if ($dateFrom = $request->string('date_from')->toString()) {
            $query->whereDate('event_date', '>=', $dateFrom);
        }

        if ($dateTo = $request->string('date_to')->toString()) {
            $query->whereDate('event_date', '<=', $dateTo);
        }

        $rows = $query
            ->orderBy('event_date')
            ->orderBy('start_time')
            ->orderBy('event_name')
            ->orderBy('team_number')
            ->paginate(match ($request->integer('per_page', 25)) {
                50 => 50,
                100 => 100,
                default => 25,
            })
            ->withQueryString()
            ->through(fn (TeamSchedule $schedule): array => $this->scheduleRow(
                $schedule,
                $canViewMembers,
                $canViewRemark,
            ));

        $teamPersonnel = $canAssignMembers
            ? Personnel::query()
                ->where('is_active', true)
                ->whereHas('user', fn (Builder $query) => $query
                    ->where('is_active', true)
                    ->whereHas('roles', fn (Builder $roles) => $roles->where('slug', 'team')))
                ->with('user:id,name,phone')
                ->orderBy('name')
                ->get(['id', 'user_id', 'name', 'role', 'phone'])
                ->map(fn (Personnel $personnel): array => [
                    'id' => (int) $personnel->id,
                    'user_id' => (int) $personnel->user_id,
                    'name' => $personnel->name,
                    'role' => $personnel->role,
                    'phone' => $personnel->phone ?? $personnel->user?->phone,
                ])
                ->values()
            : collect();

        return Inertia::render('TeamSchedules/Index', [
            'rows' => $rows,
            'filters' => [
                'search' => $request->string('search')->toString(),
                'brand_id' => $brandId,
                'date_from' => $request->string('date_from')->toString(),
                'date_to' => $request->string('date_to')->toString(),
                'per_page' => $rows->perPage(),
            ],
            'totalCount' => $rows->total(),
            'brands' => Brand::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'pics' => User::query()
                ->where('is_active', true)
                ->whereHas('roles', fn (Builder $query) => $query->where('slug', 'pic'))
                ->orderBy('name')
                ->get(['id', 'name']),
            'teamPersonnel' => $teamPersonnel,
            'canManage' => $canManage || $user->hasFullAccess(),
            'canAssignMembers' => $canAssignMembers || $user->hasFullAccess(),
            'canMonitor' => $canMonitor,
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->hasPermission('team_schedules.manage') || $request->user()->hasFullAccess(), 403);

        $data = $this->validatedSchedule($request);
        $this->ensureTeamNumberIsUnique($data);

        TeamSchedule::create([
            ...$data,
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Jadwal tim berhasil ditambahkan.');
    }

    public function update(Request $request, TeamSchedule $teamSchedule)
    {
        abort_unless($request->user()->hasPermission('team_schedules.manage') || $request->user()->hasFullAccess(), 403);

        $data = $this->validatedSchedule($request);
        $this->ensureTeamNumberIsUnique($data, $teamSchedule->id);

        foreach ($teamSchedule->members()->with('personnel')->get() as $member) {
            if ($member->personnel && $this->hasScheduleConflict(
                $member->personnel,
                $data['event_date'],
                $data['start_time'],
                $data['end_time'],
                $teamSchedule->id,
            )) {
                throw ValidationException::withMessages([
                    'event_date' => "{$member->personnel->name} sudah memiliki jadwal yang bentrok pada waktu tersebut.",
                ]);
            }
        }

        $teamSchedule->update($data);

        return back()->with('success', 'Jadwal tim berhasil diperbarui.');
    }

    public function destroy(Request $request, TeamSchedule $teamSchedule)
    {
        abort_unless($request->user()->hasPermission('team_schedules.manage') || $request->user()->hasFullAccess(), 403);

        $teamSchedule->delete();

        return back()->with('success', 'Jadwal tim berhasil dihapus.');
    }

    public function updateMembers(Request $request, TeamSchedule $teamSchedule)
    {
        abort_unless($request->user()->hasPermission('team_schedules.assign_members') || $request->user()->hasFullAccess(), 403);

        $data = $request->validate([
            'team_leader_personnel_id' => ['required', 'integer', 'different:spg_personnel_id', 'exists:personnel,id'],
            'spg_personnel_id' => ['required', 'integer', 'exists:personnel,id'],
        ]);

        DB::transaction(function () use ($data, $request, $teamSchedule): void {
            $lockedSchedule = TeamSchedule::query()
                ->lockForUpdate()
                ->findOrFail($teamSchedule->id);
            $personnel = Personnel::query()
                ->whereIn('id', [
                    $data['team_leader_personnel_id'],
                    $data['spg_personnel_id'],
                ])
                ->with('user.roles')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $teamLeader = $personnel->get((int) $data['team_leader_personnel_id']);
            $spg = $personnel->get((int) $data['spg_personnel_id']);

            $this->validateTeamPersonnel($teamLeader, 'Team Leader', 'team_leader_personnel_id');
            $this->validateTeamPersonnel($spg, 'SPG', 'spg_personnel_id');

            foreach ([
                $teamLeader,
                $spg,
            ] as $member) {
                if ($this->hasScheduleConflict(
                    $member,
                    $lockedSchedule->event_date->toDateString(),
                    substr((string) $lockedSchedule->start_time, 0, 5),
                    substr((string) $lockedSchedule->end_time, 0, 5),
                    $lockedSchedule->id,
                )) {
                    $field = $member->id === $teamLeader->id
                        ? 'team_leader_personnel_id'
                        : 'spg_personnel_id';

                    throw ValidationException::withMessages([
                        $field => "{$member->name} sudah memiliki jadwal yang bentrok pada waktu tersebut.",
                    ]);
                }
            }

            $lockedSchedule->members()->delete();
            $lockedSchedule->members()->createMany([
                [
                    'personnel_id' => $teamLeader->id,
                    'position' => 'Team Leader',
                    'assigned_by' => $request->user()->id,
                ],
                [
                    'personnel_id' => $spg->id,
                    'position' => 'SPG',
                    'assigned_by' => $request->user()->id,
                ],
            ]);
        });

        return back()->with('success', 'Anggota Tim Leader dan SPG berhasil disimpan.');
    }

    public function removeMember(Request $request, TeamSchedule $teamSchedule, TeamScheduleMember $member)
    {
        abort_unless($request->user()->hasPermission('team_schedules.assign_members') || $request->user()->hasFullAccess(), 403);
        abort_unless($member->team_schedule_id === $teamSchedule->id, 404);

        $member->delete();

        return back()->with('success', 'Anggota tim berhasil dihapus.');
    }

    public function updateRemark(Request $request, TeamSchedule $teamSchedule)
    {
        abort_unless($request->user()->hasPermission('team_schedules.assign_members') || $request->user()->hasFullAccess(), 403);

        $data = $request->validate([
            'remark' => ['nullable', 'string', 'max:1000'],
        ]);

        $teamSchedule->update($data);

        return back()->with('success', 'Remark berhasil diperbarui.');
    }

    /** @return array<string, mixed> */
    private function validatedSchedule(Request $request): array
    {
        $data = $request->validate([
            'event_name' => ['required', 'string', 'max:255'],
            'brand_id' => ['nullable', 'integer', Rule::exists('brands', 'id')->where('is_active', true)],
            'event_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'venue' => ['required', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:2000'],
            'team_number' => ['required', 'integer', 'min:1', 'max:99'],
            'pic_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        if (! empty($data['pic_id']) && ! User::query()
            ->whereKey($data['pic_id'])
            ->where('is_active', true)
            ->whereHas('roles', fn (Builder $query) => $query->where('slug', 'pic'))
            ->exists()) {
            throw ValidationException::withMessages([
                'pic_id' => 'Pilih PIC yang aktif.',
            ]);
        }

        return $data;
    }

    /** @param  array<string, mixed>  $data */
    private function ensureTeamNumberIsUnique(array $data, ?int $ignoreId = null): void
    {
        $query = TeamSchedule::query()
            ->whereDate('event_date', $data['event_date'])
            ->where('event_name', $data['event_name'])
            ->where('team_number', $data['team_number']);

        if ($ignoreId !== null) {
            $query->where('id', '!=', $ignoreId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'team_number' => 'Nomor tim tersebut sudah dipakai untuk event dan tanggal ini.',
            ]);
        }
    }

    private function validateTeamPersonnel(?Personnel $personnel, string $expectedRole, string $field): void
    {
        if (
            ! $personnel
            || ! $personnel->is_active
            || ! $personnel->user
            || ! $personnel->user->is_active
            || ! $personnel->user->hasRole('team')
            || mb_strtolower(trim($personnel->role)) !== mb_strtolower($expectedRole)
        ) {
            throw ValidationException::withMessages([
                $field => "Pilih personel aktif dengan jabatan {$expectedRole} yang terhubung ke akun Tim aktif.",
            ]);
        }
    }

    private function hasScheduleConflict(
        Personnel $personnel,
        string $eventDate,
        string $startTime,
        string $endTime,
        int $exceptScheduleId,
    ): bool {
        $otherStandaloneSchedule = TeamScheduleMember::query()
            ->where('personnel_id', $personnel->id)
            ->where('team_schedule_id', '!=', $exceptScheduleId)
            ->whereHas('schedule', function (Builder $query) use ($eventDate, $startTime, $endTime): void {
                $query->whereDate('event_date', $eventDate)
                    ->where('start_time', '<', $endTime)
                    ->where('end_time', '>', $startTime);
            })
            ->exists();

        if ($otherStandaloneSchedule) {
            return true;
        }

        $eventAssignments = EventTeamMember::query()
            ->where('personnel_id', $personnel->id)
            ->with('event:id,event_date,start_time,end_time,status')
            ->whereHas('event', fn (Builder $query) => $query->where('status', '!=', 'cancelled'))
            ->where(function (Builder $query) use ($eventDate): void {
                $query->whereDate('schedule_date', $eventDate)
                    ->orWhereHas('event', fn (Builder $eventQuery) => $eventQuery
                        ->whereDate('event_date', $eventDate));
            })
            ->get();

        foreach ($eventAssignments as $assignment) {
            $event = $assignment->event;
            if (! $event) {
                continue;
            }

            $assignedDate = $assignment->schedule_date?->toDateString()
                ?? $event->event_date?->toDateString();
            if ($assignedDate !== $eventDate) {
                continue;
            }

            $assignedStart = $assignment->start_time ?? $event->start_time;
            $assignedEnd = $assignment->end_time ?? $event->end_time;
            if ($assignedStart === null || $assignedEnd === null) {
                return true;
            }

            if (
                substr((string) $assignedStart, 0, 5) < $endTime
                && substr((string) $assignedEnd, 0, 5) > $startTime
            ) {
                return true;
            }
        }

        return false;
    }

    /** @return array<string, mixed> */
    private function scheduleRow(
        TeamSchedule $schedule,
        bool $canViewMembers,
        bool $canViewRemark,
    ): array {
        $positions = $schedule->members->pluck('position');
        $hasLeader = $positions->contains('Team Leader');
        $hasSpg = $positions->contains('SPG');

        return [
            'id' => (int) $schedule->id,
            'event_name' => $schedule->event_name,
            'brand' => $schedule->brand?->name,
            'brand_id' => $schedule->brand_id === null ? null : (int) $schedule->brand_id,
            'event_date' => $schedule->event_date->toDateString(),
            'start_time' => substr((string) $schedule->start_time, 0, 5),
            'end_time' => substr((string) $schedule->end_time, 0, 5),
            'venue' => $schedule->venue,
            'location' => $schedule->location,
            'team_number' => $schedule->team_number,
            'team_label' => 'Tim '.$schedule->team_number,
            'pic' => $schedule->pic?->name,
            'pic_id' => $schedule->pic_id === null ? null : (int) $schedule->pic_id,
            'remark' => $canViewRemark ? $schedule->remark : null,
            'team_members' => $canViewMembers
                ? $schedule->members
                    ->sortBy(fn (TeamScheduleMember $member): int => $member->position === 'Team Leader' ? 0 : 1)
                    ->map(fn (TeamScheduleMember $member): array => [
                        'id' => (int) $member->id,
                        'personnel_id' => (int) $member->personnel_id,
                        'position' => $member->position,
                        'name' => $member->personnel->name,
                        'phone' => $member->personnel->phone ?? $member->personnel->user?->phone,
                    ])
                    ->values()
                : [],
            'team_assignment_status' => $hasLeader && $hasSpg
                ? 'Jadwal siap dilaksanakan'
                : ($positions->isNotEmpty()
                    ? 'Anggota sedang ditugaskan'
                    : 'Menunggu pembagian anggota oleh PIC'),
        ];
    }
}
