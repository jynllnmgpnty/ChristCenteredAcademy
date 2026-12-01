<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\ClassSchedule;
use App\Models\SchoolYear;
use App\Services\AuditLogger;
use Database\Seeders\ClassroomSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RoomController extends Controller
{
    public const GRADE_LEVELS = [
        'Kindergarten',
        'Kinder',
        'Grade 1',
        'Grade 2',
        'Grade 3',
        'Grade 4',
        'Grade 5',
        'Grade 6',
    ];

    /**
     * Display the Room & Venue Management directory.
     */
    public function index(Request $request)
    {
        if (Classroom::count() === 0) {
            (new ClassroomSeeder())->run();
        }

        $search = trim((string) $request->query('search', ''));
        $modeFilter = $request->query('mode', ''); // '', 'exclusive', 'shared'
        $statusFilter = $request->query('status', '');

        $query = Classroom::query()
            ->orderByDesc('is_shared')
            ->orderBy('room_number');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('room_number', 'like', "%{$search}%")
                  ->orWhere('building', 'like', "%{$search}%")
                  ->orWhere('grade_level', 'like', "%{$search}%")
                  ->orWhere('notes', 'like', "%{$search}%");
            });
        }

        if ($modeFilter === 'shared') {
            $query->where('is_shared', true);
        } elseif ($modeFilter === 'exclusive') {
            $query->where('is_shared', false);
        }

        if ($statusFilter !== '') {
            $query->where('status', $statusFilter);
        }

        $rooms = $query->get();

        // Count schedule slots per room in the active school year
        $activeSy = SchoolYear::where('is_current', true)->first() ?? SchoolYear::orderByDesc('start_date')->first();
        $slotCountsByRoom = [];
        if ($activeSy) {
            $slotCountsByRoom = ClassSchedule::whereHas('subjectAssignment', fn ($q) => $q->where('school_year_id', $activeSy->id))
                ->whereNotNull('room')
                ->select(DB::raw('LOWER(room) as room_key'), DB::raw('COUNT(*) as total'))
                ->groupBy(DB::raw('LOWER(room)'))
                ->pluck('total', 'room_key')
                ->toArray();
        }

        $allRooms = Classroom::all();
        $kpis = [
            'total'       => $allRooms->count(),
            'exclusive'   => $allRooms->where('is_shared', false)->count(),
            'shared'      => $allRooms->where('is_shared', true)->count(),
            'active_used' => array_sum($slotCountsByRoom),
        ];

        return view('admin.rooms.index', [
            'rooms'            => $rooms,
            'slotCountsByRoom' => $slotCountsByRoom,
            'activeSy'         => $activeSy,
            'kpis'             => $kpis,
            'search'           => $search,
            'modeFilter'       => $modeFilter,
            'statusFilter'     => $statusFilter,
            'gradeLevels'      => ['Kinder', 'Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5', 'Grade 6'],
        ]);
    }

    /**
     * Store a newly created room or shared venue.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'room_number' => ['required', 'string', 'max:80', 'unique:classrooms,room_number'],
            'building'    => ['required', 'string', 'max:120'],
            'is_shared'   => ['required', 'boolean'],
            'grade_level' => ['nullable', 'string', 'max:50'],
            'capacity'    => ['required', 'integer', 'min:5', 'max:500'],
            'status'      => ['required', 'in:active,maintenance,planned_expansion'],
            'notes'       => ['nullable', 'string', 'max:500'],
        ]);

        $isShared = (bool) $validated['is_shared'];

        $room = Classroom::create([
            'room_number' => trim($validated['room_number']),
            'building'    => trim($validated['building']),
            'is_shared'   => $isShared,
            'grade_level' => $isShared ? null : ($validated['grade_level'] ?: null),
            'capacity'    => (int) $validated['capacity'],
            'status'      => $validated['status'],
            'notes'       => $validated['notes'] ?? null,
        ]);

        $modeLabel = $room->is_shared ? 'Shared Venue (For Everyone — No Conflict)' : 'Exclusive Classroom (1 Class Only)';

        AuditLogger::log(
            'ROOM_CREATE',
            "Created {$room->room_number} ({$modeLabel}) in Room Management.",
            ['room_id' => $room->id, 'is_shared' => $room->is_shared]
        );

        return redirect()->route('admin.rooms.index')
            ->with('success', "Room/Venue '{$room->room_number}' created as {$modeLabel}.");
    }

    /**
     * Update an existing room or shared venue.
     */
    public function update(Request $request, Classroom $room)
    {
        $validated = $request->validate([
            'room_number' => ['required', 'string', 'max:80', 'unique:classrooms,room_number,' . $room->id],
            'building'    => ['required', 'string', 'max:120'],
            'is_shared'   => ['required', 'boolean'],
            'grade_level' => ['nullable', 'string', 'max:50'],
            'capacity'    => ['required', 'integer', 'min:5', 'max:500'],
            'status'      => ['required', 'in:active,maintenance,planned_expansion'],
            'notes'       => ['nullable', 'string', 'max:500'],
        ]);

        $oldName = $room->room_number;
        $newName = trim($validated['room_number']);
        $isShared = (bool) $validated['is_shared'];

        $room->update([
            'room_number' => $newName,
            'building'    => trim($validated['building']),
            'is_shared'   => $isShared,
            'grade_level' => $isShared ? null : ($validated['grade_level'] ?: null),
            'capacity'    => (int) $validated['capacity'],
            'status'      => $validated['status'],
            'notes'       => $validated['notes'] ?? null,
        ]);

        if ($oldName !== $newName) {
            ClassSchedule::where('room', $oldName)->update(['room' => $newName]);
        }

        $modeLabel = $room->is_shared ? 'Shared Venue (For Everyone — No Conflict)' : 'Exclusive Classroom (1 Class Only)';

        AuditLogger::log(
            'ROOM_UPDATE',
            "Updated {$room->room_number} ({$modeLabel}) in Room Management.",
            ['room_id' => $room->id, 'is_shared' => $room->is_shared]
        );

        return redirect()->route('admin.rooms.index')
            ->with('success', "Room/Venue '{$room->room_number}' updated ({$modeLabel}).");
    }

    /**
     * Quick toggle between Exclusive Classroom (1 Class Only) and Shared Venue (For Everyone).
     */
    public function toggleShared(Classroom $room)
    {
        $room->update([
            'is_shared'   => !$room->is_shared,
            'grade_level' => !$room->is_shared ? null : $room->grade_level,
        ]);

        $modeLabel = $room->is_shared
            ? 'For Everyone / Shared Venue (Multi-Class Allowed — No Room Conflict)'
            : 'Exclusive Classroom (1 Class at a Time — Conflict Checked)';

        AuditLogger::log(
            'ROOM_TOGGLE_SHARED',
            "Toggled '{$room->room_number}' scheduling mode to {$modeLabel}.",
            ['room_id' => $room->id, 'is_shared' => $room->is_shared]
        );

        return back()->with('success', "'{$room->room_number}' is now set to: {$modeLabel}.");
    }

    /**
     * Delete a room or venue.
     */
    public function destroy(Classroom $room)
    {
        $name = $room->room_number;
        $room->delete();

        AuditLogger::log(
            'ROOM_DELETE',
            "Deleted room/venue '{$name}' from Room Management.",
            ['room_number' => $name]
        );

        return redirect()->route('admin.rooms.index')
            ->with('success', "Room/Venue '{$name}' removed.");
    }
}

