<?php

namespace App\Models;

use Illuminate\Notifications\DatabaseNotification;
use Carbon\Carbon;

class SystemNotification extends DatabaseNotification
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'notifications';

    /**
     * Categories mapped to Lucide icons.
     */
    public const ICONS = [
        'academic'     => 'graduation-cap',
        'billing'      => 'wallet',
        'document'     => 'file-text',
        'announcement' => 'megaphone',
        'message'      => 'message-square',
        'system'       => 'shield-alert',
        'reminder'     => 'bell-ring',
    ];

    /**
     * Categories mapped to primary theme colors.
     */
    public const CATEGORY_COLORS = [
        'academic'     => '#2563eb', // Blue
        'billing'      => '#059669', // Emerald
        'document'     => '#0284c7', // Sky
        'announcement' => '#d97706', // Amber
        'message'      => '#9333ea', // Purple
        'system'       => '#475569', // Slate
        'reminder'     => '#dc2626', // Red
    ];

    /**
     * Get the human-readable category icon.
     */
    public function getIconAttribute(): string
    {
        $cat = $this->data['category'] ?? 'system';
        return self::ICONS[$cat] ?? 'bell';
    }

    /**
     * Get the theme accent color.
     */
    public function getAccentColorAttribute(): string
    {
        $cat = $this->data['category'] ?? 'system';
        return self::CATEGORY_COLORS[$cat] ?? '#475569';
    }

    /**
     * Check if notification is unread.
     */
    public function isUnread(): bool
    {
        return is_null($this->read_at);
    }

    /**
     * Check if notification is read.
     */
    public function isRead(): bool
    {
        return !is_null($this->read_at);
    }

    /**
     * Normalize notification action URL into a relative path if it points to an internal/local host.
     * Prevents port mismatch errors (e.g. ERR_CONNECTION_REFUSED on localhost:80 when running on port 8000).
     */
    public static function normalizeActionUrl(?string $url): ?string
    {
        if (empty($url)) {
            return null;
        }

        $trimmed = trim($url);

        // Already relative path
        if (str_starts_with($trimmed, '/')) {
            return $trimmed;
        }

        // Parse URL components
        $parts = parse_url($trimmed);
        if ($parts === false || empty($parts['host'])) {
            return $trimmed;
        }

        $host = strtolower($parts['host']);
        $localHosts = ['localhost', '127.0.0.1', '::1'];

        $currentHost = null;
        try {
            if (request()) {
                $currentHost = strtolower(request()->getHost());
            }
        } catch (\Throwable $e) {}

        $appUrlHost = null;
        try {
            $appUrlHost = strtolower(parse_url(config('app.url', ''), PHP_URL_HOST) ?? '');
        } catch (\Throwable $e) {}

        $isInternal = in_array($host, $localHosts, true)
            || ($currentHost && $host === $currentHost)
            || ($appUrlHost && $host === $appUrlHost);

        if ($isInternal) {
            $path = $parts['path'] ?? '/';
            if (isset($parts['query']) && $parts['query'] !== '') {
                $path .= '?' . $parts['query'];
            }
            if (isset($parts['fragment']) && $parts['fragment'] !== '') {
                $path .= '#' . $parts['fragment'];
            }
            return $path;
        }

        return $trimmed;
    }

    /**
     * Format into unified feed item representation.
     */
    public function toFeedArray(): array
    {
        $data = $this->data ?? [];

        return [
            'id'           => $this->id,
            'type'         => 'system',
            'title'        => $data['title'] ?? 'System Notification',
            'message'      => $data['message'] ?? '',
            'category'     => $data['category'] ?? 'system',
            'priority'     => $data['priority'] ?? 'normal',
            'icon'         => $data['icon'] ?? $this->icon,
            'accent_color' => $this->accent_color,
            'action_url'   => self::normalizeActionUrl($data['action_url'] ?? null),
            'sender_name'  => $data['sender_name'] ?? 'CCA Administration',
            'sender_role'  => $data['sender_role'] ?? 'admin',
            'is_read'      => $this->isRead(),
            'created_at'   => $this->created_at ? $this->created_at->toIso8601String() : now()->toIso8601String(),
            'time_ago'     => $this->created_at ? $this->created_at->diffForHumans() : 'Just now',
        ];
    }
}

