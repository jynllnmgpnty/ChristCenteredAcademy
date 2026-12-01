<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Services\Analytics\RoomExpansionService;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

class RoomExpansionAnalyticsController extends Controller
{
    protected RoomExpansionService $expansionService;

    public function __construct(RoomExpansionService $expansionService)
    {
        $this->expansionService = $expansionService;
    }

    /**
     * Display the full Descriptive, Predictive & Prescriptive Room Expansion Dashboard.
     */
    public function index(Request $request)
    {
        $selectedScenario = $request->query('scenario', RoomExpansionService::SCENARIO_BASELINE);
        $scenarios = RoomExpansionService::getAvailableScenarios();
        $scenarioConfig = $scenarios[$selectedScenario] ?? $scenarios[RoomExpansionService::SCENARIO_BASELINE];

        $defaultGrowth = (float) ($scenarioConfig['default_growth'] ?? 0.00);
        $defaultCap    = (int) ($scenarioConfig['default_capacity'] ?? 30);

        $growthRate    = $request->has('growth_rate') ? (float) $request->query('growth_rate') : $defaultGrowth;
        $capacity      = $request->has('capacity') ? (int) $request->query('capacity') : $defaultCap;
        $schoolYearId  = $request->query('school_year_id') ? (int) $request->query('school_year_id') : null;

        $availableSchoolYears = \App\Models\SchoolYear::orderByDesc('is_current')->orderByDesc('start_date')->get();
        $selectedSchoolYear = $schoolYearId 
            ? $availableSchoolYears->firstWhere('id', $schoolYearId)
            : $availableSchoolYears->firstWhere('is_current', true);

        $analytics = $this->expansionService->getFullAnalytics($growthRate, $capacity, 0, $schoolYearId, $selectedScenario);

        return view('admin.analytics.room_expansion', compact(
            'analytics',
            'growthRate',
            'capacity',
            'schoolYearId',
            'availableSchoolYears',
            'selectedSchoolYear',
            'selectedScenario',
            'scenarios'
        ));
    }

    /**
     * AJAX endpoint for real-time What-If scenario simulations.
     */
    public function simulate(Request $request)
    {
        $request->validate([
            'scenario'         => ['nullable', 'string', 'in:baseline,deped_compliance,intake_surge,custom'],
            'growth_rate'      => ['required_without:scenario', 'nullable', 'numeric', 'min:-0.50', 'max:0.50'],
            'capacity'         => ['required_without:scenario', 'nullable', 'integer', 'min:10', 'max:50'],
            'additional_rooms' => ['nullable', 'integer', 'min:0', 'max:20'],
        ]);

        $scenario   = $request->input('scenario');
        $scenarios  = RoomExpansionService::getAvailableScenarios();

        if ($scenario && isset($scenarios[$scenario])) {
            $growthRate = $request->has('growth_rate') ? (float) $request->input('growth_rate') : (float) $scenarios[$scenario]['default_growth'];
            $capacity   = $request->has('capacity') ? (int) $request->input('capacity') : (int) $scenarios[$scenario]['default_capacity'];
        } else {
            $growthRate = (float) $request->input('growth_rate', 0.08);
            $capacity   = (int) $request->input('capacity', 30);
        }

        $additional = (int) $request->input('additional_rooms', 0);
        $schoolYearId = $request->input('school_year_id') ? (int) $request->input('school_year_id') : null;

        $analytics = $this->expansionService->getFullAnalytics($growthRate, $capacity, $additional, $schoolYearId, $scenario);

        return response()->json([
            'success'   => true,
            'scenario'  => $scenario ?? 'custom',
            'analytics' => $analytics,
        ]);
    }

    /**
     * Store a newly registered campus classroom.
     */
    public function storeRoom(Request $request)
    {
        $validated = $request->validate([
            'room_number' => ['required', 'string', 'max:50', 'unique:classrooms,room_number'],
            'building'    => ['required', 'string', 'max:100'],
            'grade_level' => ['nullable', 'string', 'in:Kinder,Grade 1,Grade 2,Grade 3,Grade 4,Grade 5,Grade 6'],
            'capacity'    => ['required', 'integer', 'min:10', 'max:80'],
            'status'      => ['required', 'in:active,maintenance,planned_expansion'],
            'notes'       => ['nullable', 'string', 'max:500'],
        ]);

        $room = Classroom::create($validated);

        AuditLogger::log(
            'CLASSROOM_CREATE',
            "Added new campus classroom: {$room->room_number} ({$room->building}) with capacity {$room->capacity}.",
            ['room_id' => $room->id, 'room_number' => $room->room_number]
        );

        if ($request->wantsJson() || $request->ajax()) {
            $growthRate = (float) $request->input('growth_rate', 0.08);
            $capacity   = (int) $request->input('simulator_capacity', 30);
            $analytics  = $this->expansionService->getFullAnalytics($growthRate, $capacity);

            return response()->json([
                'success'   => true,
                'message'   => "Classroom {$room->room_number} added successfully.",
                'room'      => $room,
                'analytics' => $analytics,
            ]);
        }

        return back()->with('success', "Classroom {$room->room_number} added successfully.");
    }

    /**
     * Update an existing classroom record.
     */
    public function updateRoom(Request $request, Classroom $classroom)
    {
        $validated = $request->validate([
            'room_number' => ['required', 'string', 'max:50', 'unique:classrooms,room_number,' . $classroom->id],
            'building'    => ['required', 'string', 'max:100'],
            'grade_level' => ['nullable', 'string', 'in:Kinder,Grade 1,Grade 2,Grade 3,Grade 4,Grade 5,Grade 6'],
            'capacity'    => ['required', 'integer', 'min:10', 'max:80'],
            'status'      => ['required', 'in:active,maintenance,planned_expansion'],
            'notes'       => ['nullable', 'string', 'max:500'],
        ]);

        $classroom->update($validated);

        AuditLogger::log(
            'CLASSROOM_UPDATE',
            "Updated campus classroom: {$classroom->room_number} (Capacity: {$classroom->capacity}, Status: {$classroom->status}).",
            ['room_id' => $classroom->id]
        );

        if ($request->wantsJson() || $request->ajax()) {
            $growthRate = (float) $request->input('growth_rate', 0.08);
            $capacity   = (int) $request->input('simulator_capacity', 30);
            $analytics  = $this->expansionService->getFullAnalytics($growthRate, $capacity);

            return response()->json([
                'success'   => true,
                'message'   => "Classroom {$classroom->room_number} updated successfully.",
                'room'      => $classroom->fresh(),
                'analytics' => $analytics,
            ]);
        }

        return back()->with('success', "Classroom {$classroom->room_number} updated successfully.");
    }

    /**
     * Delete a classroom record.
     */
    public function destroyRoom(Classroom $classroom)
    {
        $roomNum = $classroom->room_number;
        $classroom->delete();

        AuditLogger::log(
            'CLASSROOM_DELETE',
            "Deleted campus classroom: {$roomNum}.",
            ['room_number' => $roomNum]
        );

        if (request()->wantsJson() || request()->ajax()) {
            $growthRate = (float) request()->input('growth_rate', 0.08);
            $capacity   = (int) request()->input('simulator_capacity', 30);
            $analytics  = $this->expansionService->getFullAnalytics($growthRate, $capacity);

            return response()->json([
                'success'   => true,
                'message'   => "Classroom {$roomNum} removed successfully.",
                'analytics' => $analytics,
            ]);
        }

        return back()->with('success', "Classroom {$roomNum} removed successfully.");
    }

    /**
     * Printable Executive Proposal for School Leadership and Board of Trustees.
     */
    public function exportProposal(Request $request)
    {
        $defaultGrowth = (float) config('analytics.room_expansion.default_growth_rate', 0.08);
        $defaultCap    = (int) config('analytics.room_expansion.standard_room_capacity', 30);
        $growthRate    = (float) $request->query('growth_rate', $defaultGrowth);
        $capacity      = (int) $request->query('capacity', $defaultCap);
        $schoolYearId  = $request->query('school_year_id') ? (int) $request->query('school_year_id') : null;

        $analytics = $this->expansionService->getFullAnalytics($growthRate, $capacity, 0, $schoolYearId);
        $cms       = \App\Models\CmsContent::getPage('general');

        return view('admin.analytics.room_expansion_proposal', compact('analytics', 'growthRate', 'capacity', 'cms'));
    }
}
