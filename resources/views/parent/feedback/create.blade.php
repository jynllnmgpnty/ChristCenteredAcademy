@extends('layouts.dashboard')

@section('title', 'Submit Feedback - Parent Portal')
@section('page_title', 'Submit Feedback')

@section('content')
<style>
    .portal-back-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: white;
        border: 1.5px solid #e2e8f0;
        padding: 8px 18px;
        border-radius: 9999px;
        font-size: 0.85rem;
        font-weight: 800;
        color: #07095a;
        text-decoration: none;
        box-shadow: 0 2px 8px rgba(7, 9, 90, 0.04);
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .portal-back-btn:hover {
        background: #07095a;
        color: #ffde1b;
        border-color: #07095a;
        transform: translateX(-4px);
        box-shadow: 0 4px 14px rgba(7, 9, 90, 0.15);
    }

    .form-container-premium {
        background: white;
        border-radius: 18px;
        border: 1.5px solid #e2e8f0;
        border-top: 5px solid #07095a;
        padding: 32px 36px;
        box-shadow: 0 4px 20px rgba(7, 9, 90, 0.04);
        max-width: 820px;
        margin: 0 auto;
    }

    .form-header {
        border-bottom: 1.5px solid #f1f5f9;
        padding-bottom: var(--space-md);
        margin-bottom: var(--space-lg);
    }

    .form-header h3 {
        color: #07095a;
        font-weight: 900;
        font-family: var(--font-heading);
        font-size: 1.35rem;
        margin: 0 0 6px 0;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .form-header p {
        color: #64748b;
        font-size: 0.88rem;
        margin: 0;
    }

    .form-group-premium {
        margin-bottom: var(--space-lg);
    }

    .form-group-premium label {
        display: block;
        margin-bottom: 8px;
        font-weight: 800;
        font-size: 0.8rem;
        color: #07095a;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }

    .form-group-premium input,
    .form-group-premium select,
    .form-group-premium textarea {
        width: 100%;
        padding: 12px 16px;
        border: 1.5px solid #e2e8f0;
        border-radius: 12px;
        font-family: inherit;
        font-size: 0.92rem;
        color: #1e293b;
        background: #f8fafc;
        transition: border-color 0.2s, box-shadow 0.2s, background-color 0.2s;
        outline: none;
    }

    .form-group-premium input:focus,
    .form-group-premium select:focus,
    .form-group-premium textarea:focus {
        border-color: #07095a;
        background: white;
        box-shadow: 0 0 0 3px rgba(7, 9, 90, 0.1);
    }

    .form-group-premium textarea {
        min-height: 160px;
        resize: vertical;
        line-height: 1.5;
    }

    .form-actions-premium {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 12px;
        border-top: 1.5px solid #f1f5f9;
        padding-top: var(--space-lg);
        margin-top: var(--space-xl);
    }

    .btn-submit {
        background: #07095a;
        color: #ffffff;
        font-weight: 800;
        border: none;
        padding: 12px 26px;
        border-radius: 9999px;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        cursor: pointer;
        font-size: 0.88rem;
        transition: all 0.2s ease;
        box-shadow: 0 4px 12px rgba(7, 9, 90, 0.2);
    }

    .btn-submit:hover {
        background: #143a91;
        color: #ffde1b;
        transform: translateY(-2px);
        box-shadow: 0 6px 18px rgba(7, 9, 90, 0.3);
    }

    .btn-cancel {
        background: white;
        color: #64748b;
        border: 1.5px solid #e2e8f0;
        font-weight: 800;
        padding: 11px 22px;
        border-radius: 9999px;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.86rem;
        transition: all 0.2s;
    }

    .btn-cancel:hover {
        background: #f8fafc;
        border-color: #cbd5e1;
        color: #07095a;
    }

    .category-helper-cards {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
        gap: 10px;
        margin-top: 8px;
    }

    .category-card {
        border: 1.5px solid #e2e8f0;
        border-radius: 12px;
        padding: 14px 10px;
        text-align: center;
        cursor: pointer;
        transition: all 0.2s;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 6px;
        background: white;
    }

    .category-card:hover {
        border-color: #07095a;
        background: #f8fafc;
    }

    .category-card.selected {
        background: rgba(7, 9, 90, 0.06);
        border-color: #07095a;
        color: #07095a;
        box-shadow: 0 0 0 1px #07095a;
    }

    .category-card i {
        color: #64748b;
    }

    .category-card.selected i {
        color: #07095a;
    }

    .category-card span {
        font-size: 0.76rem;
        font-weight: 800;
    }
</style>

<div style="max-width: 820px; margin: 0 auto 16px auto;">
    <a href="{{ route('parent.feedback.index') }}" class="portal-back-btn">
        <i data-lucide="arrow-left" style="width: 16px; height: 16px;"></i>
        <span>Back to Feedback List</span>
    </a>
</div>

<div class="form-container-premium">
    <div class="form-header">
        <h3>
            <i data-lucide="plus-circle" style="color: #07095a;"></i>
            <span>Create New Feedback</span>
        </h3>
        <p>Your suggestions, observations, or ideas help build a warmer, safer, and better educational experience for our learners.</p>
    </div>

    <form method="POST" action="{{ route('parent.feedback.store') }}">
        @csrf

        {{-- Hidden Category Field --}}
        <input type="hidden" name="category" id="selected-category" value="{{ old('category', 'System/Portal') }}">

        {{-- Interactive Category Selector --}}
        <div class="form-group-premium">
            <label>Select Category</label>
            <div class="category-helper-cards">
                <div class="category-card {{ old('category', 'System/Portal') == 'Academic' ? 'selected' : '' }}" onclick="selectCategory('Academic')">
                    <i data-lucide="graduation-cap" style="width:20px; height:20px;"></i>
                    <span>Academic</span>
                </div>
                <div class="category-card {{ old('category', 'System/Portal') == 'Billing & Finance' ? 'selected' : '' }}" onclick="selectCategory('Billing & Finance')">
                    <i data-lucide="credit-card" style="width:20px; height:20px;"></i>
                    <span>Billing & Finance</span>
                </div>
                <div class="category-card {{ old('category', 'System/Portal') == 'Facilities' ? 'selected' : '' }}" onclick="selectCategory('Facilities')">
                    <i data-lucide="building" style="width:20px; height:20px;"></i>
                    <span>Facilities</span>
                </div>
                <div class="category-card {{ old('category', 'System/Portal') == 'System/Portal' ? 'selected' : '' }}" onclick="selectCategory('System/Portal')">
                    <i data-lucide="laptop" style="width:20px; height:20px;"></i>
                    <span>System/Portal</span>
                </div>
                <div class="category-card {{ old('category', 'System/Portal') == 'Other' ? 'selected' : '' }}" onclick="selectCategory('Other')">
                    <i data-lucide="help-circle" style="width:20px; height:20px;"></i>
                    <span>Other</span>
                </div>
            </div>
        {{-- Star Rating Selector --}}
        <div class="form-group-premium">
            <label>Experience Star Rating</label>
            <input type="hidden" name="rating" id="selected-rating" value="{{ old('rating', 5) }}">
            <div style="display:flex; align-items:center; gap:12px; margin-top:6px;">
                <div id="starRatingContainer" style="display:inline-flex; gap:6px; cursor:pointer;">
                    @for($i = 1; $i <= 5; $i++)
                        <i data-lucide="star" class="star-rating-icon {{ $i <= old('rating', 5) ? 'active' : '' }}" data-value="{{ $i }}" style="width:28px; height:28px; color: {{ $i <= old('rating', 5) ? '#f59e0b' : '#cbd5e1' }}; fill: {{ $i <= old('rating', 5) ? '#ffde1b' : 'none' }}; transition:all 0.2s ease;"></i>
                    @endfor
                </div>
                <span id="starRatingText" style="font-size:0.85rem; font-weight:800; color:#07095a;">5 Stars - Excellent</span>
            </div>
            @error('rating')
                <span style="color:#cf0707; font-size:0.75rem; font-weight:800; margin-top:4px; display:block;">{{ $message }}</span>
            @enderror
        </div>
        </div>

        {{-- Subject Field --}}
        <div class="form-group-premium">
            <label for="subject">Feedback Subject</label>
            <input type="text" name="subject" id="subject" value="{{ old('subject') }}" placeholder="Brief title of your feedback (e.g. Grade view updates, payment receipts)" required>
            @error('subject')
                <span style="color:#cf0707; font-size:0.75rem; font-weight:800; margin-top:4px; display:block;">{{ $message }}</span>
            @enderror
        </div>

        {{-- Message Field --}}
        <div class="form-group-premium">
            <label for="message">Detailed Message</label>
            <textarea name="message" id="message" placeholder="Please write your detailed observations, concerns, or constructive suggestions here. We review every submission thoroughly." required>{{ old('message') }}</textarea>
            @error('message')
                <span style="color:#cf0707; font-size:0.75rem; font-weight:800; margin-top:4px; display:block;">{{ $message }}</span>
            @enderror
        </div>

        {{-- Actions --}}
        <div class="form-actions-premium">
            <a href="{{ route('parent.feedback.index') }}" class="btn-cancel">
                <i data-lucide="x" style="width: 14px; height: 14px;"></i>
                Cancel
            </a>
            <button type="submit" class="btn-submit">
                <i data-lucide="send" style="width: 14px; height: 14px; color: #ffde1b;"></i>
                Submit Feedback
            </button>
        </div>
    </form>
</div>

<script>
    function selectCategory(category) {
        document.getElementById('selected-category').value = category;
        document.querySelectorAll('.category-card').forEach(card => {
            card.classList.remove('selected');
        });
        event.currentTarget.classList.add('selected');
    }

    document.addEventListener('DOMContentLoaded', function() {
        const ratingInput = document.getElementById('selected-rating');
        const starIcons = document.querySelectorAll('.star-rating-icon');
        const ratingText = document.getElementById('starRatingText');
        const labels = {
            1: '1 Star - Needs Urgent Attention',
            2: '2 Stars - Fair / Improvements Needed',
            3: '3 Stars - Satisfactory',
            4: '4 Stars - Very Good Experience',
            5: '5 Stars - Excellent / Highly Appreciated'
        };

        function updateStars(val) {
            starIcons.forEach(icon => {
                const iconVal = parseInt(icon.getAttribute('data-value'), 10);
                if (iconVal <= val) {
                    icon.style.color = '#f59e0b';
                    icon.style.fill = '#ffde1b';
                } else {
                    icon.style.color = '#cbd5e1';
                    icon.style.fill = 'none';
                }
            });
            if (ratingText && labels[val]) {
                ratingText.textContent = labels[val];
            }
        }

        starIcons.forEach(icon => {
            icon.addEventListener('click', function() {
                const val = parseInt(this.getAttribute('data-value'), 10);
                if (ratingInput) ratingInput.value = val;
                updateStars(val);
            });
            icon.addEventListener('mouseenter', function() {
                const val = parseInt(this.getAttribute('data-value'), 10);
                updateStars(val);
            });
        });

        const container = document.getElementById('starRatingContainer');
        if (container) {
            container.addEventListener('mouseleave', function() {
                const currentVal = parseInt(ratingInput?.value || '5', 10);
                updateStars(currentVal);
            });
        }
    });
</script>
@endsection
