@extends('layouts.dashboard')

@section('title', 'Announcements - Admin')
@section('page_title', 'Campus Announcements')

@section('content')
<div style="display: flex; flex-direction: column; gap: 24px;">

    {{-- Brand Hero Banner --}}
    <div class="admin-hero-banner">
        <div style="position: relative; z-index: 2; max-width: 750px;">
            <div style="display: inline-flex; align-items: center; gap: 8px; background: rgba(255, 222, 27, 0.15); border: 1px solid rgba(255, 222, 27, 0.4); padding: 4px 14px; border-radius: 999px; margin-bottom: 12px;">
                <i data-lucide="megaphone" style="width: 14px; height: 14px; color: #ffde1b;"></i>
                <span style="color: #ffde1b; font-size: 0.76rem; font-weight: 800; letter-spacing: 0.05em; text-transform: uppercase;">Campus Communications • Broadcast Hub</span>
            </div>
            <h1 style="color: #ffffff; font-size: clamp(1.4rem, 2.5vw, 1.9rem); font-weight: 900; margin: 0 0 8px 0; letter-spacing: -0.02em;">
                Campus Announcements
            </h1>
            <p style="color: rgba(255, 255, 255, 0.85); font-size: 0.92rem; margin: 0; line-height: 1.5;">
                Publish urgent school alerts, administrative notices, academic schedules, and institutional memorandums to students, parents, and faculty.
            </p>
        </div>

        <div class="admin-hero-actions">
            <a href="{{ route('admin.announcements.create') }}" class="btn btn-hero-gold">
                <i data-lucide="plus-circle"></i> <span>Post Announcement</span>
            </a>
        </div>
    </div>

    {{-- Announcements Table Card --}}
    <div style="background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04); overflow: hidden;">
        <div style="padding: 18px 24px; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
            <div>
                <h3 style="margin: 0; color: #07095a; font-size: 1.15rem; font-weight: 800;">Published Bulletins</h3>
                <p style="margin: 3px 0 0 0; color: #64748b; font-size: 0.82rem;">Active broadcasts distributed across portals</p>
            </div>
            <span style="background: #f8fafc; border: 1px solid #e2e8f0; color: #07095a; font-weight: 800; font-size: 0.78rem; padding: 4px 12px; border-radius: 20px;">
                {{ $announcements->total() }} Bulletin{{ $announcements->total() == 1 ? '' : 's' }}
            </span>
        </div>

        @if($announcements->count() > 0)
            <div class="dashboard-table-wrap" style="border: none; border-radius: 0;">
                <div class="desktop-table-view">
                    <table style="width: 100%; border-collapse: separate; border-spacing: 0;">
                        <thead>
                            <tr>
                                <th style="padding: 14px 18px; width: 140px;">Date Posted</th>
                                <th style="padding: 14px 18px; width: 42%;">Title & Context</th>
                                <th style="padding: 14px 18px; width: 140px;">Target Audience</th>
                                <th style="padding: 14px 18px; text-align: center; width: 120px;">Status</th>
                                <th style="padding: 14px 18px; text-align: right; width: 130px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($announcements as $announcement)
                            <tr style="border-bottom: 1px solid #f1f5f9; transition: background 0.15s;">
                                <td style="padding: 14px 18px; vertical-align: middle;">
                                    <div style="font-weight: 800; color: #07095a; font-size: 0.86rem;">
                                        {{ $announcement->published_at ? $announcement->published_at->format('M d, Y') : 'Draft Date' }}
                                    </div>
                                    <div style="font-size: 0.74rem; color: #64748b; margin-top: 2px;">
                                        {{ $announcement->created_at->format('g:i A') }}
                                    </div>
                                </td>

                                <td style="padding: 14px 18px; vertical-align: middle;">
                                    <div style="font-weight: 800; color: #07095a; font-size: 0.95rem; line-height: 1.4;">
                                        {{ $announcement->title }}
                                    </div>
                                    <div style="font-size: 0.76rem; color: #64748b; margin-top: 3px;">
                                        Author: <strong style="color: #07095a;">{{ $announcement->author->name ?? 'Administrator' }}</strong>
                                    </div>
                                </td>

                                <td style="padding: 14px 18px; vertical-align: middle;">
                                    <span style="display: inline-flex; align-items: center; gap: 4px; background: #f0f4ff; border: 1px solid #c7d7fe; color: #143a91; font-weight: 800; font-size: 0.74rem; padding: 3px 10px; border-radius: 999px; text-transform: uppercase;">
                                        <i data-lucide="users" style="width: 12px; height: 12px;"></i>
                                        {{ $announcement->target_audience }}
                                    </span>
                                </td>

                                <td style="padding: 14px 18px; vertical-align: middle; text-align: center;">
                                    @if($announcement->is_published)
                                        <span style="display: inline-flex; align-items: center; gap: 4px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #047857; font-weight: 800; font-size: 0.74rem; padding: 4px 10px; border-radius: 999px; text-transform: uppercase;">
                                            <i data-lucide="check" style="width: 12px; height: 12px;"></i> Published
                                        </span>
                                    @else
                                        <span style="display: inline-flex; align-items: center; gap: 4px; background: #f1f5f9; border: 1px solid #e2e8f0; color: #64748b; font-weight: 800; font-size: 0.74rem; padding: 4px 10px; border-radius: 999px; text-transform: uppercase;">
                                            Draft
                                        </span>
                                    @endif
                                </td>

                                <td style="padding: 14px 18px; vertical-align: middle; text-align: right;">
                                    <div style="display: flex; gap: 6px; justify-content: flex-end; align-items: center;">
                                        <a href="{{ route('admin.announcements.edit', $announcement) }}" style="background: #f0f4ff; border: 1px solid #c7d7fe; color: #143a91; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 4px; padding: 6px 12px; border-radius: 8px; font-size: 0.78rem;" title="Edit Notice">
                                            <i data-lucide="edit-3" style="width: 13px; height: 13px;"></i> Edit
                                        </a>
                                        <form action="{{ route('admin.announcements.destroy', $announcement) }}" method="POST" style="margin: 0; display: inline;" onsubmit="return confirm('Are you sure you want to delete this announcement?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" style="background: #fff1f2; border: 1px solid #fecdd3; color: #cf0707; font-weight: 700; padding: 6px 10px; border-radius: 8px; font-size: 0.78rem; cursor: pointer; display: inline-flex; align-items: center; gap: 4px;" title="Delete Bulletin">
                                                <i data-lucide="trash-2" style="width: 13px; height: 13px;"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Cards View --}}
                <div class="mobile-cards-view" style="padding: 16px;">
                    @foreach($announcements as $announcement)
                    <div class="portal-card-record" style="margin-bottom: 12px; border-left: 3px solid {{ $announcement->is_published ? '#047857' : '#94a3b8' }};">
                        <div class="portal-card-header" style="display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; margin-bottom: 8px;">
                            <div style="min-width: 0; flex: 1;">
                                <div style="font-weight: 800; color: #07095a; font-size: 1rem; line-height: 1.35; word-break: break-word;">
                                    {{ $announcement->title }}
                                </div>
                            </div>
                            <div style="flex-shrink: 0;">
                                @if($announcement->is_published)
                                    <span style="display: inline-flex; align-items: center; gap: 3px; background: #ecfdf5; border: 1px solid #a7f3d0; color: #047857; font-weight: 800; font-size: 0.72rem; padding: 3px 8px; border-radius: 999px; text-transform: uppercase;">
                                        <i data-lucide="check" style="width: 10px; height: 10px;"></i> Published
                                    </span>
                                @else
                                    <span style="display: inline-flex; align-items: center; gap: 3px; background: #f1f5f9; border: 1px solid #e2e8f0; color: #64748b; font-weight: 800; font-size: 0.72rem; padding: 3px 8px; border-radius: 999px; text-transform: uppercase;">
                                        Draft
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="portal-card-meta-grid" style="display: grid; grid-template-columns: 1fr; gap: 6px; margin-bottom: 10px; font-size: 0.82rem; background: #f8fafc; padding: 10px; border-radius: 8px;">
                            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 6px;">
                                <span style="display: inline-flex; align-items: center; gap: 4px; background: #f0f4ff; border: 1px solid #c7d7fe; color: #143a91; font-weight: 800; font-size: 0.72rem; padding: 2px 8px; border-radius: 999px; text-transform: uppercase;">
                                    <i data-lucide="users" style="width: 11px; height: 11px;"></i>
                                    {{ $announcement->target_audience }}
                                </span>
                                <span style="color: #64748b; font-size: 0.76rem;">
                                    {{ $announcement->published_at ? $announcement->published_at->format('M d, Y') : $announcement->created_at->format('M d, Y') }}
                                </span>
                            </div>
                            <div style="color: #64748b; font-size: 0.78rem;">
                                Author: <strong style="color: #07095a;">{{ $announcement->author->name ?? 'Administrator' }}</strong>
                            </div>
                        </div>

                        <div class="portal-card-actions" style="display: flex; gap: 8px; justify-content: flex-end; align-items: center; border-top: 1px dashed #e2e8f0; padding-top: 8px;">
                            <a href="{{ route('admin.announcements.edit', $announcement) }}" style="background: #f0f4ff; border: 1px solid #c7d7fe; color: #143a91; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 4px; padding: 6px 14px; border-radius: 8px; font-size: 0.78rem;" title="Edit Notice">
                                <i data-lucide="edit-3" style="width: 13px; height: 13px;"></i> Edit
                            </a>
                            <form action="{{ route('admin.announcements.destroy', $announcement) }}" method="POST" style="margin: 0; display: inline;" onsubmit="return confirm('Are you sure you want to delete this announcement?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" style="background: #fff1f2; border: 1px solid #fecdd3; color: #cf0707; font-weight: 700; padding: 6px 10px; border-radius: 8px; font-size: 0.78rem; cursor: pointer; display: inline-flex; align-items: center; gap: 4px;" title="Delete Bulletin">
                                    <i data-lucide="trash-2" style="width: 13px; height: 13px;"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            
            <div style="padding: 16px 24px; border-top: 1px solid #f1f5f9; background: #fafbfc;">
                {{ $announcements->links() }}
            </div>
        @else
            <div style="text-align: center; padding: 60px 20px;">
                <div style="width: 60px; height: 60px; border-radius: 50%; background: rgba(7, 9, 90, 0.05); color: #07095a; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 14px;">
                    <i data-lucide="megaphone-off" style="width: 30px; height: 30px;"></i>
                </div>
                <h4 style="margin: 0 0 4px 0; color: #07095a; font-weight: 800; font-size: 1.05rem;">No Announcements Posted</h4>
                <p style="margin: 0 0 16px 0; color: #64748b; font-size: 0.85rem;">Broadcast institutional alerts and notifications across student and parent portals.</p>
                <a href="{{ route('admin.announcements.create') }}" class="btn btn-navy" style="display: inline-flex; align-items: center; gap: 8px;">
                    <i data-lucide="plus-circle" style="width: 16px; height: 16px;"></i> Post First Notice
                </a>
            </div>
        @endif
    </div>

</div>
@endsection
