<?php

namespace App\Http\Controllers;

use App\Models\KitchenEquipment;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class KitchenEquipmentController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Kitchen/Equipment', [
            'equipment' => KitchenEquipment::query()
                ->with(['movements.user:id,name'])
                ->orderBy('name')
                ->get(['id', 'name', 'quantity', 'condition', 'location'])
                ->map(fn (KitchenEquipment $equipment): array => [
                    'id' => (int) $equipment->id,
                    'name' => $equipment->name,
                    'quantity' => (int) $equipment->quantity,
                    'condition' => $equipment->condition,
                    'location' => $equipment->location,
                    'movements' => $equipment->movements->sortByDesc('occurred_at')->map(fn ($movement): array => [
                        'id' => (int) $movement->id,
                        'type' => $movement->type,
                        'quantity_before' => $movement->quantity_before,
                        'quantity_after' => $movement->quantity_after,
                        'condition_before' => $movement->condition_before,
                        'condition_after' => $movement->condition_after,
                        'from_location' => $movement->from_location,
                        'to_location' => $movement->to_location,
                        'notes' => $movement->notes,
                        'occurred_at' => $movement->occurred_at?->toIso8601String(),
                        'user' => $movement->user?->name ?? 'Pengguna tidak diketahui',
                    ])->values(),
                ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['name' => trim((string) $request->input('name'))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('kitchen_equipments', 'name')],
            'quantity' => ['required', 'integer', 'min:0'],
            'condition' => ['required', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $data['location'] = trim((string) ($data['location'] ?? '')) ?: null;
        $data['notes'] = trim((string) ($data['notes'] ?? '')) ?: null;

        $equipment = DB::transaction(function () use ($data, $request): KitchenEquipment {
            $equipment = KitchenEquipment::create([
                'name' => trim($data['name']),
                'quantity' => $data['quantity'],
                'condition' => trim($data['condition']),
                'location' => $data['location'],
            ]);

            $equipment->movements()->create([
                'equipment_name' => $equipment->name,
                'user_id' => $request->user()->id,
                'type' => $equipment->quantity > 0 ? 'stock_in' : 'opening_balance',
                'quantity_before' => 0,
                'quantity_after' => $equipment->quantity,
                'condition_after' => $equipment->condition,
                'to_location' => $equipment->location,
                'notes' => $data['notes'],
                'occurred_at' => now(),
            ]);

            AuditLogger::log('CREATE_KITCHEN_EQUIPMENT', 'kitchen', $equipment, null, $data);

            return $equipment;
        });

        return back()->with('success', 'Peralatan berhasil ditambahkan.');
    }

    public function update(Request $request, KitchenEquipment $equipment): RedirectResponse
    {
        $request->merge(['name' => trim((string) $request->input('name'))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('kitchen_equipments', 'name')->ignore($equipment)],
            'quantity' => ['required', 'integer', 'min:0'],
            'condition' => ['required', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $data['location'] = trim((string) ($data['location'] ?? '')) ?: null;
        $data['notes'] = trim((string) ($data['notes'] ?? '')) ?: null;

        DB::transaction(function () use ($data, $equipment, $request): void {
            $old = $equipment->only(['name', 'quantity', 'condition', 'location']);
            $equipment->update([
                'name' => trim($data['name']),
                'quantity' => $data['quantity'],
                'condition' => trim($data['condition']),
                'location' => $data['location'],
            ]);

            $type = match (true) {
                $old['location'] !== $equipment->location => 'relocation',
                (int) $old['quantity'] < (int) $equipment->quantity => 'stock_in',
                (int) $old['quantity'] > (int) $equipment->quantity => 'stock_out',
                $old['condition'] !== $equipment->condition => 'condition_change',
                default => 'details_updated',
            };

            $equipment->movements()->create([
                'equipment_name' => $equipment->name,
                'user_id' => $request->user()->id,
                'type' => $type,
                'quantity_before' => $old['quantity'],
                'quantity_after' => $equipment->quantity,
                'condition_before' => $old['condition'],
                'condition_after' => $equipment->condition,
                'from_location' => $old['location'],
                'to_location' => $equipment->location,
                'notes' => $data['notes'],
                'occurred_at' => now(),
            ]);

            AuditLogger::log('UPDATE_KITCHEN_EQUIPMENT', 'kitchen', $equipment, $old, $data);
        });

        return back()->with('success', 'Data peralatan berhasil diperbarui.');
    }

    public function destroy(Request $request, KitchenEquipment $equipment): RedirectResponse
    {
        DB::transaction(function () use ($equipment, $request): void {
            $old = $equipment->only(['name', 'quantity', 'condition', 'location']);

            $equipment->movements()->create([
                'equipment_name' => $equipment->name,
                'user_id' => $request->user()->id,
                'type' => 'removed',
                'quantity_before' => $equipment->quantity,
                'condition_before' => $equipment->condition,
                'from_location' => $equipment->location,
                'notes' => 'Peralatan dihapus dari daftar inventaris.',
                'occurred_at' => now(),
            ]);

            AuditLogger::log('DELETE_KITCHEN_EQUIPMENT', 'kitchen', $equipment, $old, null);
            $equipment->delete();
        });

        return back()->with('success', 'Peralatan berhasil dihapus.');
    }
}
