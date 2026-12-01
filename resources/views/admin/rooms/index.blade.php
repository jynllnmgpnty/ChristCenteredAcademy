@extends('layouts.dashboard')

@section('title', 'Room & Venue Management - Admin')
@section('page_title', 'Room & Venue Management')

@section('content')
<div style="display: flex; flex-direction: column; gap: 18px;">

    {{-- Top Hero Banner --}}
    <div class="admin-hero-banner">
        <div class="admin-hero-copy">
            <div style="display: inline-flex; align-items: center; gap: 8px; background: rgba(255, 222, 27, 0.15); border: 1px solid rgba(255, 222, 27, 0.35); padding: 4px 12px; border-radius: 999px; margin-bottom: 10px; width: fit-content;">
                <span style="width: 8px; height: 8px; border-radius: 50%; background: #ffde1b; display: inline-block; box-shadow: 0 0 8px #ffde1b;"></span>
                <span style="color: #ffde1b; font-size: 0.74rem; font-weight: 800; letter-spacing: 0.05em; text-transform: uppercase;">Curriculum &amp; Schedule Facilities</span>
            </div>
            <h1 class="admin-hero-title">Room &amp; Venue Management</h1>
            <p class="admin-hero-subtitle">
                Manage campus classrooms and shared open venues (<strong>Canteen, Ground Floor, Covered Court</strong>). Choose whether a room is <strong>For Everyone (Shared — No Schedule Conflict)</strong> or an <strong>Exclusive Classroom (1 Class at a Time)</strong>.
            </p>
        </div>
        <div class="admin-hero-actions">
            <a href="{{ route('admin.curriculum.index') }}" class="btn btn-hero-glass btn-sm">
                <i data-lucide="layers" style="color: #ffde1b;"></i> <span>Unified Curriculum</span>
            </a>
            <a href="{{ route('admin.schedules.index') }}" class="btn btn-hero-glass btn-sm">
                <i data-lucide="calendar-clock" style="color: #ffde1b;"></i> <span>Class Schedule</span>
            </a>
            <button type="button" onclick="openRoomModal('addRoomModal')" class="btn btn-hero-gold btn-sm">
                <i data-lucide="plus-circle"></i> <span>+ Add Room / Venue</span>
            </button>
        </div>
    </div>

    {{-- Validation Errors Banner --}}
    @if($errors->any())
        <div class="alert-error" style="flex-direction: column; align-items: flex-start; gap: 6px;">
            <div style="display: flex; align-items: center; gap: 8px; font-weight: 800;">
                <i data-lucide="alert-triangle" style="width: 18px; height: 18px;"></i>
                <span>Please resolve the following validation issue:</span>
            </div>
            <ul style="margin: 0; padding-left: 22px; font-size: 0.86rem;">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- KPI Summary Strip --}}
    <div class="grid-responsive-4" style="gap: 14px;">
        <div class="card" style="margin: 0; padding: 16px 18px; border-left: 4px solid #07095a; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <div style="font-size: 0.73rem; font-weight: 700; text-transform: uppercase; color: #64748b; letter-spacing: 0.04em;">Total Rooms &amp; Venues</div>
                <div style="font-size: 1.55rem; font-weight: 800; color: #07095a; line-height: 1.2; margin-top: 4px;">{{ $kpis['total'] }}</div>
                <div style="font-size: 0.74rem; color: #64748b; margin-top: 2px;">Registered campus spaces</div>
            </div>
            <div style="width: 42px; height: 42px; border-radius: 12px; background: rgba(7, 9, 90, 0.08); color: #07095a; display: flex; align-items: center; justify-content: center;">
                <i data-lucide="building-2" style="width: 20px; height: 20px;"></i>
            </div>
        </div>

        <div class="card" style="margin: 0; padding: 16px 18px; border-left: 4px solid #d97706; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <div style="font-size: 0.73rem; font-weight: 700; text-transform: uppercase; color: #b45309; letter-spacing: 0.04em;">Exclusive Classrooms</div>
                <div style="font-size: 1.55rem; font-weight: 800; color: #92400e; line-height: 1.2; margin-top: 4px;">{{ $kpis['exclusive'] }}</div>
                <div style="font-size: 0.74rem; color: #64748b; margin-top: 2px;">1 class at a time (conflict checked)</div>
            </div>
            <div style="width: 42px; height: 42px; border-radius: 12px; background: #fef3c7; color: #d97706; display: flex; align-items: center; justify-content: center;">
                <i data-lucide="lock" style="width: 20px; height: 20px;"></i>
            </div>
        </div>

        <div class="card" style="margin: 0; padding: 16px 18px; border-left: 4px solid #16a34a; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <div style="font-size: 0.73rem; font-weight: 700; text-transform: uppercase; color: #15803d; letter-spacing: 0.04em;">For Everyone (Shared)</div>
                <div style="font-size: 1.55rem; font-weight: 800; color: #15803d; line-height: 1.2; margin-top: 4px;">{{ $kpis['shared'] }}</div>
                <div style="font-size: 0.74rem; color: #16a34a; font-weight: 600; margin-top: 2px;">Multi-class allowed (no conflict)</div>
            </div>
            <div style="width: 42px; height: 42px; border-radius: 12px; background: #f0fdf4; color: #16a34a; display: flex; align-items: center; justify-content: center;">
                <i data-lucide="users" style="width: 20px; height: 20px;"></i>
            </div>
        </div>

        <div class="card" style="margin: 0; padding: 16px 18px; border-left: 4px solid #2563eb; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <div style="font-size: 0.73rem; font-weight: 700; text-transform: uppercase; color: #64748b; letter-spacing: 0.04em;">Active Schedule Slots</div>
                <div style="font-size: 1.55rem; font-weight: 800; color: #1e40af; line-height: 1.2; margin-top: 4px;">{{ $kpis['active_used'] }}</div>
                <div style="font-size: 0.74rem; color: #64748b; margin-top: 2px;">SY {{ $activeSy?->name ?? 'Current' }}</div>
            </div>
            <div style="width: 42px; height: 42px; border-radius: 12px; background: #eff6ff; color: #2563eb; display: flex; align-items: center; justify-content: center;">
                <i data-lucide="calendar-check" style="width: 20px; height: 20px;"></i>
            </div>
        </div>
    </div>

    {{-- Filter Tabs & Search Bar --}}
    <div class="card" style="margin: 0; padding: 14px 18px;">
        <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap;">
            {{-- Mode Filter Pills --}}
            <div style="display: flex; gap: 6px; flex-wrap: wrap; align-items: center;">
                <a href="{{ route('admin.rooms.index', array_filter(['search' => $search, 'status' => $statusFilter])) }}"
                   style="text-decoration: none; padding: 7px 14px; border-radius: 999px; font-size: 0.79rem; font-weight: 800; display: inline-flex; align-items: center; gap: 6px; transition: all 0.15s; {{ $modeFilter === '' ? 'background: #07095a; color: #ffffff; box-shadow: 0 3px 10px rgba(7,9,90,0.18);' : 'background: #f1f5f9; color: #334155;' }}">
                    <span>All Spaces</span>
                    <span style="padding: 1px 7px; border-radius: 999px; font-size: 0.7rem; background: {{ $modeFilter === '' ? 'rgba(255,222,27,0.22)' : '#e2e8f0' }}; color: {{ $modeFilter === '' ? '#ffde1b' : '#475569' }};">{{ $kpis['total'] }}</span>
                </a>

                <a href="{{ route('admin.rooms.index', array_filter(['mode' => 'shared', 'search' => $search, 'status' => $statusFilter])) }}"
                   style="text-decoration: none; padding: 7px 14px; border-radius: 999px; font-size: 0.79rem; font-weight: 800; display: inline-flex; align-items: center; gap: 6px; transition: all 0.15s; {{ $modeFilter === 'shared' ? 'background: #15803d; color: #ffffff; box-shadow: 0 3px 10px rgba(21,128,61,0.2);' : 'background: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0;' }}">
                    <i data-lucide="globe" style="width: 13px; height: 13px;"></i>
                    <span>For Everyone / Shared</span>
                    <span style="padding: 1px 7px; border-radius: 999px; font-size: 0.7rem; background: {{ $modeFilter === 'shared' ? 'rgba(255,255,255,0.22)' : '#dcfce7' }}; color: {{ $modeFilter === 'shared' ? '#ffffff' : '#166534' }};">{{ $kpis['shared'] }}</span>
                </a>

                <a href="{{ route('admin.rooms.index', array_filter(['mode' => 'exclusive', 'search' => $search, 'status' => $statusFilter])) }}"
                   style="text-decoration: none; padding: 7px 14px; border-radius: 999px; font-size: 0.79rem; font-weight: 800; display: inline-flex; align-items: center; gap: 6px; transition: all 0.15s; {{ $modeFilter === 'exclusive' ? 'background: #b45309; color: #ffffff; box-shadow: 0 3px 10px rgba(180,83,9,0.2);' : 'background: #fffbeb; color: #b45309; border: 1px solid #fde68a;' }}">
                    <i data-lucide="lock" style="width: 13px; height: 13px;"></i>
                    <span>Exclusive Classrooms</span>
                    <span style="padding: 1px 7px; border-radius: 999px; font-size: 0.7rem; background: {{ $modeFilter === 'exclusive' ? 'rgba(255,255,255,0.22)' : '#fef3c7' }}; color: {{ $modeFilter === 'exclusive' ? '#ffffff' : '#92400e' }};">{{ $kpis['exclusive'] }}</span>
                </a>
            </div>

            {{-- Search Form --}}
            <form method="GET" action="{{ route('admin.rooms.index') }}" style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
                @if($modeFilter !== '')
                    <input type="hidden" name="mode" value="{{ $modeFilter }}">
                @endif
                <div class="admin-search-input-wrap" style="min-width: 240px;">
                    <i data-lucide="search" class="search-icon" style="width: 15px; height: 15px;"></i>
                    <input type="text" id="roomSearchInput" name="search" value="{{ $search }}" placeholder="Search room, Canteen, Ground Floor..." class="admin-search-input" data-auto-search="true">
                </div>
                <button type="submit" class="btn btn-navy btn-sm" style="padding: 8px 14px;">
                    <i data-lucide="filter" style="width: 14px; height: 14px;"></i> Filter
                </button>
                @if($search !== '' || $modeFilter !== '' || $statusFilter !== '')
                    <a href="{{ route('admin.rooms.index') }}" class="btn btn-outline btn-sm" style="padding: 8px 12px; text-decoration: none;">
                        Reset
                    </a>
                @endif
            </form>
        </div>
    </div>

    {{-- Rooms & Venues Directory Table --}}
    <div class="card" style="margin: 0; padding: 0; overflow: hidden;">
        <div style="padding: 14px 18px; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
            <div>
                <h3 style="margin: 0; font-size: 0.96rem; font-weight: 800; color: #07095a;">Campus Rooms &amp; Shared Venues Directory</h3>
                <p style="margin: 2px 0 0; font-size: 0.76rem; color: #64748b;">
                    Click the badge under <strong>Scheduling Access Mode</strong> to instantly switch any space between <em>For Everyone (Shared)</em> and <em>Exclusive Classroom</em>.
                </p>
            </div>
            <span style="font-size: 0.76rem; font-weight: 700; color: #475569; background: #f1f5f9; padding: 4px 10px; border-radius: 999px;">
                Showing {{ $rooms->count() }} space(s)
            </span>
        </div>

        <div class="table-responsive">
            <table class="data-table" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                        <th style="padding: 12px 16px; text-align: left; font-size: 0.72rem; font-weight: 800; color: #475569; text-transform: uppercase; letter-spacing: 0.04em;">Room / Venue Name</th>
                        <th style="padding: 12px 14px; text-align: left; font-size: 0.72rem; font-weight: 800; color: #475569; text-transform: uppercase; letter-spacing: 0.04em;">Building / Location</th>
                        <th style="padding: 12px 14px; text-align: left; font-size: 0.72rem; font-weight: 800; color: #475569; text-transform: uppercase; letter-spacing: 0.04em;">Scheduling Access Mode (Click to Toggle)</th>
                        <th style="padding: 12px 14px; text-align: left; font-size: 0.72rem; font-weight: 800; color: #475569; text-transform: uppercase; letter-spacing: 0.04em;">Designated Grade</th>
                        <th style="padding: 12px 14px; text-align: center; font-size: 0.72rem; font-weight: 800; color: #475569; text-transform: uppercase; letter-spacing: 0.04em;">Capacity</th>
                        <th style="padding: 12px 14px; text-align: center; font-size: 0.72rem; font-weight: 800; color: #475569; text-transform: uppercase; letter-spacing: 0.04em;">Scheduled Slots</th>
                        <th style="padding: 12px 14px; text-align: center; font-size: 0.72rem; font-weight: 800; color: #475569; text-transform: uppercase; letter-spacing: 0.04em;">Status</th>
                        <th style="padding: 12px 16px; text-align: right; font-size: 0.72rem; font-weight: 800; color: #475569; text-transform: uppercase; letter-spacing: 0.04em;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rooms as $room)
                        @php
                            $slotCount = $slotCountsByRoom[strtolower($room->room_number)] ?? 0;
                        @endphp
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 14px 16px;">
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <div style="width: 36px; height: 36px; border-radius: 10px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; background: {{ $room->is_shared ? '#dcfce7' : '#e0e7ff' }}; color: {{ $room->is_shared ? '#15803d' : '#07095a' }};">
                                        <i data-lucide="{{ $room->is_shared ? 'users' : 'door-open' }}" style="width: 17px; height: 17px;"></i>
                                    </div>
                                    <div>
                                        <div style="font-weight: 800; color: #07095a; font-size: 0.88rem;">{{ $room->room_number }}</div>
                                        @if($room->notes)
                                            <div style="font-size: 0.74rem; color: #64748b; max-width: 260px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="{{ $room->notes }}">
                                                {{ $room->notes }}
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            <td style="padding: 14px; font-size: 0.82rem; font-weight: 600; color: #334155;">
                                {{ $room->building }}
                            </td>

                            <td style="padding: 14px;">
                                <form method="POST" action="{{ route('admin.rooms.toggle-shared', $room) }}" style="margin: 0; display: inline;">
                                    @csrf
                                    @if($room->is_shared)
                                        <button type="submit"
                                                title="Click to switch to Exclusive Classroom (1 Class Only)"
                                                style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 999px; background: #f0fdf4; border: 1.5px solid #86efac; color: #15803d; font-size: 0.76rem; font-weight: 800; cursor: pointer;">
                                            <i data-lucide="globe" style="width: 13px; height: 13px;"></i>
                                            <span>For Everyone (Shared — No Conflict)</span>
                                        </button>
                                    @else
                                        <button type="submit"
                                                title="Click to switch to For Everyone / Shared Venue (Allow Multiple Classes)"
                                                style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 999px; background: #fffbeb; border: 1.5px solid #fcd34d; color: #b45309; font-size: 0.76rem; font-weight: 800; cursor: pointer;">
                                            <i data-lucide="lock" style="width: 13px; height: 13px;"></i>
                                            <span>Exclusive (1 Class Only)</span>
                                        </button>
                                    @endif
                                </form>
                            </td>

                            <td style="padding: 14px;">
                                @if($room->is_shared)
                                    <span style="display: inline-block; padding: 4px 10px; border-radius: 8px; background: #dcfce7; color: #166534; font-size: 0.74rem; font-weight: 700;">
                                        All Grades (Multi-Class)
                                    </span>
                                @elseif($room->grade_level)
                                    <span style="display: inline-block; padding: 4px 10px; border-radius: 8px; background: #f1f5f9; color: #07095a; font-size: 0.74rem; font-weight: 700;">
                                        {{ $room->grade_level }}
                                    </span>
                                @else
                                    <span style="font-size: 0.75rem; color: #94a3b8; font-weight: 600;">Any Grade (1 at a time)</span>
                                @endif
                            </td>

                            <td style="padding: 14px; text-align: center; font-weight: 800; color: #334155; font-size: 0.84rem;">
                                {{ $room->capacity }}
                            </td>

                            <td style="padding: 14px; text-align: center;">
                                <span style="display: inline-flex; align-items: center; justify-content: center; min-width: 28px; padding: 3px 9px; border-radius: 999px; font-size: 0.75rem; font-weight: 800; background: {{ $slotCount > 0 ? '#eff6ff' : '#f1f5f9' }}; color: {{ $slotCount > 0 ? '#1d4ed8' : '#94a3b8' }}; border: 1px solid {{ $slotCount > 0 ? '#bfdbfe' : '#e2e8f0' }};">
                                    {{ $slotCount }}
                                </span>
                            </td>

                            <td style="padding: 14px; text-align: center;">
                                @if($room->status === 'active')
                                    <span style="display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 0.72rem; font-weight: 800; background: #dcfce7; color: #15803d;">
                                        Active
                                    </span>
                                @elseif($room->status === 'maintenance')
                                    <span style="display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 0.72rem; font-weight: 800; background: #fef3c7; color: #b45309;">
                                        Maintenance
                                    </span>
                                @else
                                    <span style="display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 0.72rem; font-weight: 800; background: #dbeafe; color: #1d4ed8;">
                                        Planned
                                    </span>
                                @endif
                            </td>

                            <td style="padding: 14px 16px; text-align: right;">
                                <div style="display: inline-flex; align-items: center; gap: 6px;">
                                    <button type="button"
                                            onclick='openEditRoomModal(@json($room))'
                                            class="btn btn-outline btn-sm"
                                            style="padding: 6px 10px; font-size: 0.74rem; font-weight: 700;">
                                        <i data-lucide="pencil" style="width: 13px; height: 13px;"></i> Edit
                                    </button>
                                    <form method="POST"
                                          action="{{ route('admin.rooms.destroy', $room) }}"
                                          style="margin: 0; display: inline;"
                                          onsubmit="return confirm('Remove {{ addslashes($room->room_number) }} from Room Management?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="btn btn-outline btn-sm"
                                                style="padding: 6px 10px; font-size: 0.74rem; font-weight: 700; color: #dc2626; border-color: #fecaca;">
                                            <i data-lucide="trash-2" style="width: 13px; height: 13px;"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="padding: 40px 20px; text-align: center; color: #64748b;">
                                <div style="font-weight: 800; color: #07095a; font-size: 0.95rem; margin-bottom: 4px;">No rooms or venues found</div>
                                <div style="font-size: 0.8rem;">Click <strong>+ Add Room / Venue</strong> above to add a classroom or shared venue like Canteen or Ground Floor.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- =====================================================================
     MODAL 1: ADD ROOM / SHARED VENUE
     ===================================================================== --}}
<div id="addRoomModal" style="display: none; position: fixed; inset: 0; background: rgba(7, 9, 90, 0.55); z-index: 1200; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #ffffff; width: min(560px, 100%); max-height: 92vh; overflow-y: auto; border-radius: 16px; box-shadow: 0 24px 48px rgba(0,0,0,0.25); border: 1px solid #e2e8f0;">
        <div style="background: linear-gradient(135deg, #07095a, #0e2c7b); color: #ffffff; padding: 16px 20px; display: flex; justify-content: space-between; align-items: center; border-radius: 16px 16px 0 0;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <i data-lucide="plus-circle" style="width: 18px; height: 18px; color: #ffde1b;"></i>
                <div>
                    <h3 style="margin: 0; font-size: 1rem; font-weight: 800; color: #ffffff;">Add Room or Shared Venue</h3>
                    <p style="margin: 2px 0 0; font-size: 0.74rem; color: rgba(255,255,255,0.8);">Register an exclusive classroom or a shared multi-class space</p>
                </div>
            </div>
            <button type="button" onclick="closeRoomModal('addRoomModal')" style="background: rgba(255,255,255,0.15); border: none; color: #ffffff; width: 32px; height: 32px; border-radius: 8px; font-size: 1.1rem; cursor: pointer;">&times;</button>
        </div>

        <form method="POST" action="{{ route('admin.rooms.store') }}" style="padding: 18px 20px; display: flex; flex-direction: column; gap: 14px;">
            @csrf

            <div class="form-grid" style="gap: 12px;">
                <div>
                    <label style="display: block; font-size: 0.76rem; font-weight: 700; color: #334155; margin-bottom: 4px;">Room / Venue Name *</label>
                    <input type="text" name="room_number" required placeholder="e.g. Room 105, Canteen, Ground Floor" class="admin-search-input" style="padding-left: 12px; width: 100%;">
                </div>
                <div>
                    <label style="display: block; font-size: 0.76rem; font-weight: 700; color: #334155; margin-bottom: 4px;">Building / Floor *</label>
                    <input type="text" name="building" required value="Main Academic Building" class="admin-search-input" style="padding-left: 12px; width: 100%;">
                </div>
            </div>

            <div>
                <label style="display: block; font-size: 0.76rem; font-weight: 700; color: #334155; margin-bottom: 6px;">Scheduling Access Mode (Is it for everyone?) *</label>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <label style="display: flex; align-items: flex-start; gap: 8px; padding: 12px; border-radius: 12px; border: 1.5px solid #fcd34d; background: #fffbeb; cursor: pointer;">
                        <input type="radio" name="is_shared" value="0" checked onchange="toggleAddGradeSelect(false)" style="margin-top: 3px;">
                        <div>
                            <div style="font-size: 0.8rem; font-weight: 800; color: #92400e;">Exclusive Classroom</div>
                            <div style="font-size: 0.72rem; color: #78350f; margin-top: 2px;">1 class at a time. Blocks room double-booking.</div>
                        </div>
                    </label>

                    <label style="display: flex; align-items: flex-start; gap: 8px; padding: 12px; border-radius: 12px; border: 1.5px solid #86efac; background: #f0fdf4; cursor: pointer;">
                        <input type="radio" name="is_shared" value="1" onchange="toggleAddGradeSelect(true)" style="margin-top: 3px;">
                        <div>
                            <div style="font-size: 0.8rem; font-weight: 800; color: #166534;">For Everyone (Shared)</div>
                            <div style="font-size: 0.72rem; color: #15803d; margin-top: 2px;">Multiple classes allowed at the same time (e.g. Canteen, Ground Floor).</div>
                        </div>
                    </label>
                </div>
            </div>

            <div class="grid-responsive-3" style="gap: 10px;">
                <div id="addGradeLevelWrap">
                    <label style="display: block; font-size: 0.76rem; font-weight: 700; color: #334155; margin-bottom: 4px;">Designated Grade</label>
                    <select name="grade_level" id="addGradeLevelSelect" class="admin-select-pill" style="width: 100%;">
                        <option value="">Any / Flexible</option>
                        @foreach($gradeLevels as $gl)
                            <option value="{{ $gl }}">{{ $gl }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label style="display: block; font-size: 0.76rem; font-weight: 700; color: #334155; margin-bottom: 4px;">Capacity *</label>
                    <input type="number" name="capacity" required value="30" min="5" max="500" class="admin-search-input" style="padding-left: 12px; width: 100%;">
                </div>
                <div>
                    <label style="display: block; font-size: 0.76rem; font-weight: 700; color: #334155; margin-bottom: 4px;">Status *</label>
                    <select name="status" class="admin-select-pill" style="width: 100%;">
                        <option value="active">Active</option>
                        <option value="maintenance">Maintenance</option>
                        <option value="planned_expansion">Planned</option>
                    </select>
                </div>
            </div>

            <div>
                <label style="display: block; font-size: 0.76rem; font-weight: 700; color: #334155; margin-bottom: 4px;">Notes / Description (Optional)</label>
                <input type="text" name="notes" placeholder="Optional description about this classroom or shared venue..." class="admin-search-input" style="padding-left: 12px; width: 100%;">
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px; padding-top: 8px; border-top: 1px solid #f1f5f9;">
                <button type="button" onclick="closeRoomModal('addRoomModal')" class="btn btn-outline btn-sm" style="padding: 9px 16px; font-weight: 700;">Cancel</button>
                <button type="submit" class="btn btn-gold btn-sm" style="padding: 9px 20px; font-weight: 800;">
                    <i data-lucide="check" style="width: 15px; height: 15px;"></i> Save Room / Venue
                </button>
            </div>
        </form>
    </div>
</div>

{{-- =====================================================================
     MODAL 2: EDIT ROOM / SHARED VENUE
     ===================================================================== --}}
<div id="editRoomModal" style="display: none; position: fixed; inset: 0; background: rgba(7, 9, 90, 0.55); z-index: 1200; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #ffffff; width: min(560px, 100%); max-height: 92vh; overflow-y: auto; border-radius: 16px; box-shadow: 0 24px 48px rgba(0,0,0,0.25); border: 1px solid #e2e8f0;">
        <div style="background: linear-gradient(135deg, #07095a, #0e2c7b); color: #ffffff; padding: 16px 20px; display: flex; justify-content: space-between; align-items: center; border-radius: 16px 16px 0 0;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <i data-lucide="pencil" style="width: 18px; height: 18px; color: #ffde1b;"></i>
                <div>
                    <h3 style="margin: 0; font-size: 1rem; font-weight: 800; color: #ffffff;">Edit Room or Shared Venue</h3>
                    <p style="margin: 2px 0 0; font-size: 0.74rem; color: rgba(255,255,255,0.8);">Update room details or switch between Exclusive and Shared mode</p>
                </div>
            </div>
            <button type="button" onclick="closeRoomModal('editRoomModal')" style="background: rgba(255,255,255,0.15); border: none; color: #ffffff; width: 32px; height: 32px; border-radius: 8px; font-size: 1.1rem; cursor: pointer;">&times;</button>
        </div>

        <form id="editRoomForm" method="POST" action="" style="padding: 18px 20px; display: flex; flex-direction: column; gap: 14px;">
            @csrf
            @method('PUT')

            <div class="form-grid" style="gap: 12px;">
                <div>
                    <label style="display: block; font-size: 0.76rem; font-weight: 700; color: #334155; margin-bottom: 4px;">Room / Venue Name *</label>
                    <input type="text" name="room_number" id="editRoomNumber" required class="admin-search-input" style="padding-left: 12px; width: 100%;">
                </div>
                <div>
                    <label style="display: block; font-size: 0.76rem; font-weight: 700; color: #334155; margin-bottom: 4px;">Building / Floor *</label>
                    <input type="text" name="building" id="editRoomBuilding" required class="admin-search-input" style="padding-left: 12px; width: 100%;">
                </div>
            </div>

            <div>
                <label style="display: block; font-size: 0.76rem; font-weight: 700; color: #334155; margin-bottom: 6px;">Scheduling Access Mode (Is it for everyone?) *</label>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <label style="display: flex; align-items: flex-start; gap: 8px; padding: 12px; border-radius: 12px; border: 1.5px solid #fcd34d; background: #fffbeb; cursor: pointer;">
                        <input type="radio" name="is_shared" id="editSharedNo" value="0" onchange="toggleEditGradeSelect(false)" style="margin-top: 3px;">
                        <div>
                            <div style="font-size: 0.8rem; font-weight: 800; color: #92400e;">Exclusive Classroom</div>
                            <div style="font-size: 0.72rem; color: #78350f; margin-top: 2px;">1 class at a time. Blocks room double-booking.</div>
                        </div>
                    </label>

                    <label style="display: flex; align-items: flex-start; gap: 8px; padding: 12px; border-radius: 12px; border: 1.5px solid #86efac; background: #f0fdf4; cursor: pointer;">
                        <input type="radio" name="is_shared" id="editSharedYes" value="1" onchange="toggleEditGradeSelect(true)" style="margin-top: 3px;">
                        <div>
                            <div style="font-size: 0.8rem; font-weight: 800; color: #166534;">For Everyone (Shared)</div>
                            <div style="font-size: 0.72rem; color: #15803d; margin-top: 2px;">Multiple classes allowed at the same time without conflict.</div>
                        </div>
                    </label>
                </div>
            </div>

            <div class="grid-responsive-3" style="gap: 10px;">
                <div id="editGradeLevelWrap">
                    <label style="display: block; font-size: 0.76rem; font-weight: 700; color: #334155; margin-bottom: 4px;">Designated Grade</label>
                    <select name="grade_level" id="editRoomGrade" class="admin-select-pill" style="width: 100%;">
                        <option value="">Any / Flexible</option>
                        @foreach($gradeLevels as $gl)
                            <option value="{{ $gl }}">{{ $gl }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label style="display: block; font-size: 0.76rem; font-weight: 700; color: #334155; margin-bottom: 4px;">Capacity *</label>
                    <input type="number" name="capacity" id="editRoomCapacity" required min="5" max="500" class="admin-search-input" style="padding-left: 12px; width: 100%;">
                </div>
                <div>
                    <label style="display: block; font-size: 0.76rem; font-weight: 700; color: #334155; margin-bottom: 4px;">Status *</label>
                    <select name="status" id="editRoomStatus" class="admin-select-pill" style="width: 100%;">
                        <option value="active">Active</option>
                        <option value="maintenance">Maintenance</option>
                        <option value="planned_expansion">Planned</option>
                    </select>
                </div>
            </div>

            <div>
                <label style="display: block; font-size: 0.76rem; font-weight: 700; color: #334155; margin-bottom: 4px;">Notes / Description (Optional)</label>
                <input type="text" name="notes" id="editRoomNotes" class="admin-search-input" style="padding-left: 12px; width: 100%;">
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px; padding-top: 8px; border-top: 1px solid #f1f5f9;">
                <button type="button" onclick="closeRoomModal('editRoomModal')" class="btn btn-outline btn-sm" style="padding: 9px 16px; font-weight: 700;">Cancel</button>
                <button type="submit" class="btn btn-navy btn-sm" style="padding: 9px 20px; font-weight: 800;">
                    <i data-lucide="check" style="width: 15px; height: 15px; color: #ffde1b;"></i> Update Room / Venue
                </button>
            </div>
        </form>
    </div>
</div>

<script @nonce>
function openRoomModal(id) {
    var el = document.getElementById(id);
    if (el) el.style.display = 'flex';
}

function closeRoomModal(id) {
    var el = document.getElementById(id);
    if (el) el.style.display = 'none';
}

function toggleAddGradeSelect(isShared) {
    var wrap = document.getElementById('addGradeLevelWrap');
    var select = document.getElementById('addGradeLevelSelect');
    if (!wrap || !select) return;
    if (isShared) {
        wrap.style.opacity = '0.45';
        wrap.style.pointerEvents = 'none';
        select.value = '';
    } else {
        wrap.style.opacity = '1';
        wrap.style.pointerEvents = 'auto';
    }
}

function toggleEditGradeSelect(isShared) {
    var wrap = document.getElementById('editGradeLevelWrap');
    var select = document.getElementById('editRoomGrade');
    if (!wrap || !select) return;
    if (isShared) {
        wrap.style.opacity = '0.45';
        wrap.style.pointerEvents = 'none';
        select.value = '';
    } else {
        wrap.style.opacity = '1';
        wrap.style.pointerEvents = 'auto';
    }
}

function openEditRoomModal(room) {
    var form = document.getElementById('editRoomForm');
    form.action = "{{ url('admin/rooms') }}/" + room.id;
    document.getElementById('editRoomNumber').value = room.room_number || '';
    document.getElementById('editRoomBuilding').value = room.building || '';
    document.getElementById('editRoomGrade').value = room.grade_level || '';
    document.getElementById('editRoomCapacity').value = room.capacity || 30;
    document.getElementById('editRoomStatus').value = room.status || 'active';
    document.getElementById('editRoomNotes').value = room.notes || '';

    if (room.is_shared) {
        document.getElementById('editSharedYes').checked = true;
        toggleEditGradeSelect(true);
    } else {
        document.getElementById('editSharedNo').checked = true;
        toggleEditGradeSelect(false);
    }

    openRoomModal('editRoomModal');
}

// Live instant client-side table filter for rooms directory
document.addEventListener('DOMContentLoaded', function() {
    var roomInput = document.getElementById('roomSearchInput');
    if (!roomInput) return;
    var rows = document.querySelectorAll('.data-table tbody tr');

    roomInput.addEventListener('input', function() {
        var q = this.value.trim().toLowerCase();
        rows.forEach(function(r) {
            if (r.cells && r.cells.length <= 1) return;
            var txt = r.textContent.toLowerCase();
            r.style.display = txt.indexOf(q) !== -1 ? '' : 'none';
        });
    });
});
</script>
@endsection
