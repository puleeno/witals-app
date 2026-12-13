<?php

declare(strict_types=1);

namespace App\Foundation\Admin;

/**
 * AdminIcon — inline SVG icon set for the admin dashboard.
 *
 * Icons are stroke-based (lucide style), 24×24 viewBox, `fill="none"` and
 * `stroke="currentColor"` so they inherit the surrounding text colour and can
 * be tinted from CSS.
 *
 * Modules still declare emoji icons in module.json (`admin.nav.icon`,
 * `admin.group_icon`); ALIASES maps those legacy emoji to a matching SVG, so
 * no module has to change. Values that resolve to nothing are rendered as-is.
 */
final class AdminIcon
{
    /** module.json emoji → icon key. */
    private const ALIASES = [
        '📊' => 'dashboard',
        '🛒' => 'cart',
        '🧾' => 'receipt',
        '👥' => 'users',
        '💰' => 'banknote',
        '🔍' => 'search',
        '📰' => 'newspaper',
        '📄' => 'file-text',
        '📂' => 'folder',
        '📝' => 'file-pen',
        '🖼️' => 'image',
        '✉️' => 'mail',
        '⚙️' => 'settings',
        '📣' => 'megaphone',
        '📦' => 'package',
        '📁' => 'folder',
        '✅' => 'check-circle',
        '❌' => 'x-circle',
        '⚠️' => 'alert-triangle',
        'ℹ️' => 'info',
    ];

    /** icon key → inner SVG markup (24×24 viewBox, stroke-based). */
    private const PATHS = [
        'dashboard' => '<rect width="7" height="9" x="3" y="3" rx="1.5"/><rect width="7" height="5" x="14" y="3" rx="1.5"/>'
            . '<rect width="7" height="9" x="14" y="12" rx="1.5"/><rect width="7" height="5" x="3" y="16" rx="1.5"/>',
        'cart' => '<circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/>'
            . '<path d="M2.5 3h2.2l2.6 11.4a2 2 0 0 0 2 1.6h8.9a2 2 0 0 0 1.95-1.55L21.5 7H6"/>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>'
            . '<path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'banknote' => '<rect width="20" height="12" x="2" y="6" rx="2"/><circle cx="12" cy="12" r="2.5"/>'
            . '<path d="M6 12h.01M18 12h.01"/>',
        'search' => '<circle cx="11" cy="11" r="7.5"/><path d="m20.5 20.5-4.2-4.2"/>',
        'receipt' => '<path d="M5 3v18l1.8-.9 1.8.9 1.8-.9 1.8.9 1.8-.9 1.8.9 1.8-.9 1.8.9V3l-1.8.9L16.4 3l-1.8.9L12.8 3l-1.8.9L9.2 3 7.4 3.9 5.6 3Z"/>'
            . '<path d="M16 8.5h-6a1.75 1.75 0 1 0 0 3.5h4a1.75 1.75 0 1 1 0 3.5H8"/><path d="M12 18v-11"/>',
        'newspaper' => '<path d="M4 21h15a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v14a3 3 0 0 1-2 2Z"/>'
            . '<path d="M4 21a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2h2"/><path d="M17 13h-6"/><path d="M15 17h-4"/><path d="M10 6h7v4h-7z"/>',
        'file-text' => '<path d="M15 2.5H7a2 2 0 0 0-2 2v15a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V6.5Z"/>'
            . '<path d="M14.5 2.5V6a2 2 0 0 0 2 2H19"/><path d="M9.5 9.5h-1"/><path d="M15 13H8.5"/><path d="M15 17H8.5"/>',
        'folder' => '<path d="M20 20a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-7.2a2 2 0 0 1-1.7-.9l-.9-1.2A2 2 0 0 0 8.5 4H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2Z"/>',
        'file-pen' => '<path d="M12.5 21.5H18a2 2 0 0 0 2-2V7l-4.5-4.5H6a2 2 0 0 0-2 2v9"/>'
            . '<path d="M14 2.5V7a1.5 1.5 0 0 0 1.5 1.5H20"/>'
            . '<path d="M12.7 15.3a1.4 1.4 0 1 0-2-2l-4.3 4.3a1.7 1.7 0 0 0-.4.8l-.5 2.2a.4.4 0 0 0 .5.5l2.2-.5a1.7 1.7 0 0 0 .8-.4Z"/>',
        'image' => '<rect width="18" height="18" x="3" y="3" rx="2.5"/><circle cx="9" cy="9" r="2"/>'
            . '<path d="m20.5 15.5-3.6-3.6a2 2 0 0 0-2.8 0L6 21"/>',
        'mail' => '<rect width="20" height="16" x="2" y="4" rx="2.5"/><path d="m21.5 7.5-8.7 5.4a1.7 1.7 0 0 1-1.8 0L2 7.5"/>',
        'settings' => '<path d="M12.2 2.5h-.4a1.9 1.9 0 0 0-1.9 1.9v.2a1.9 1.9 0 0 1-.95 1.64l-.4.24a1.9 1.9 0 0 1-1.9 0l-.14-.08a1.9 1.9 0 0 0-2.6.7l-.2.36a1.9 1.9 0 0 0 .7 2.6l.14.09a1.9 1.9 0 0 1 .95 1.64v.47a1.9 1.9 0 0 1-.95 1.65l-.14.08a1.9 1.9 0 0 0-.7 2.6l.2.36a1.9 1.9 0 0 0 2.6.7l.14-.08a1.9 1.9 0 0 1 1.9 0l.4.24a1.9 1.9 0 0 1 .95 1.64v.2a1.9 1.9 0 0 0 1.9 1.9h.4a1.9 1.9 0 0 0 1.9-1.9v-.2a1.9 1.9 0 0 1 .95-1.64l.4-.24a1.9 1.9 0 0 1 1.9 0l.14.08a1.9 1.9 0 0 0 2.6-.7l.2-.36a1.9 1.9 0 0 0-.7-2.6l-.14-.08a1.9 1.9 0 0 1-.95-1.65v-.47a1.9 1.9 0 0 1 .95-1.64l.14-.09a1.9 1.9 0 0 0 .7-2.6l-.2-.36a1.9 1.9 0 0 0-2.6-.7l-.14.08a1.9 1.9 0 0 1-1.9 0l-.4-.24a1.9 1.9 0 0 1-.95-1.64v-.2a1.9 1.9 0 0 0-1.9-1.9Z"/><circle cx="12" cy="12" r="3"/>',
        'megaphone' => '<path d="m3 11.5 17.5-5v11L3 14.5Z"/><path d="M11.6 17a2.8 2.8 0 1 1-5.4-1.5"/>',
        'package' => '<path d="m7.5 4.3 9 5.1"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/>'
            . '<path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/>',
        'check-circle' => '<path d="M21.8 10A10 10 0 1 1 17 3.34"/><path d="m9 11 3 3 10-10"/>',
        'x-circle' => '<circle cx="12" cy="12" r="9.5"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/>',
        'alert-triangle' => '<path d="m21.73 18-8-14a2 2 0 0 0-3.46 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9.5v4"/><path d="M12 17h.01"/>',
        'info' => '<circle cx="12" cy="12" r="9.5"/><path d="M12 16.5v-5"/><path d="M12 8h.01"/>',
        'bell' => '<path d="M6 8.5a6 6 0 0 1 12 0c0 6.5 2.5 8.5 2.5 8.5h-17S6 15 6 8.5"/><path d="M10.3 21a2 2 0 0 0 3.4 0"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4.5 21a7.5 7.5 0 0 1 15 0"/>',
        'phone' => '<path d="M6.6 3.5H5.5A2.5 2.5 0 0 0 3 6c0 8.3 6.7 15 15 15a2.5 2.5 0 0 0 2.5-2.5v-1.1a1.6 1.6 0 0 0-1.24-1.56l-3.4-.78a1.6 1.6 0 0 0-1.6.53l-.86 1a13.4 13.4 0 0 1-5.9-5.9l1-.85a1.6 1.6 0 0 0 .53-1.6l-.78-3.4A1.6 1.6 0 0 0 6.6 3.5Z"/>',
        'map-pin' => '<path d="M20 10.5c0 5.6-8 12-8 12s-8-6.4-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10.5" r="2.8"/>',
        'clock' => '<circle cx="12" cy="12" r="9.5"/><path d="M12 6.8V12l3.6 2.2"/>',
        'calendar' => '<rect width="18" height="16" x="3" y="5" rx="2.5"/><path d="M3 10h18"/><path d="M8 3v4"/><path d="M16 3v4"/>',
        'credit-card' => '<rect width="20" height="14" x="2" y="5" rx="2.5"/><path d="M2 10h20"/><path d="M6 15h3"/>',
        'hash' => '<path d="M4.5 9h15M4.5 15h15M10.5 3.5 8.5 20.5M16.5 3.5l-2 17"/>',
        'building' => '<path d="M4 21V5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v16"/><path d="M14 10h4a2 2 0 0 1 2 2v9"/><path d="M2.5 21h19"/><path d="M7.5 7h3M7.5 11h3M7.5 15h3"/>',
        'message-square' => '<path d="M21 14.5a2 2 0 0 1-2 2H8.5L3.5 21V5.5a2 2 0 0 1 2-2H19a2 2 0 0 1 2 2Z"/>',
        'log-out' => '<path d="M9.5 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4.5"/><path d="m16.5 16.5 4.5-4.5-4.5-4.5"/><path d="M21 12H9.5"/>',
        'chevron-down' => '<path d="m6 9.5 6 6 6-6"/>',
        'eye' => '<path d="M2.06 12.35a1 1 0 0 1 0-.7 10.75 10.75 0 0 1 19.88 0 1 1 0 0 1 0 .7 10.75 10.75 0 0 1-19.88 0"/><circle cx="12" cy="12" r="3"/>',
        'plus' => '<path d="M5 12h14"/><path d="M12 5v14"/>',
        'arrow-left' => '<path d="m12 19-7-7 7-7"/><path d="M19 12H5"/>',
        'arrow-right' => '<path d="m12 5 7 7-7 7"/><path d="M5 12h14"/>',
    ];

    /**
     * Render an icon as inline SVG (or the raw value when it is not a known
     * icon, so unexpected metadata degrades gracefully instead of vanishing).
     */
    public static function render(?string $icon, int $size = 18, string $class = ''): string
    {
        $key = self::resolve((string) $icon);
        if ($key === null) {
            return htmlspecialchars((string) $icon, ENT_QUOTES);
        }

        $classAttr = $class !== '' ? ' class="' . htmlspecialchars($class, ENT_QUOTES) . '"' : '';

        return '<svg' . $classAttr . ' width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24"'
            . ' fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"'
            . ' stroke-linejoin="round" aria-hidden="true" focusable="false">'
            . self::PATHS[$key] . '</svg>';
    }

    private static function resolve(string $icon): ?string
    {
        $icon = trim($icon);
        if ($icon === '') {
            return null;
        }

        if (isset(self::PATHS[$icon])) {
            return $icon;
        }

        return self::ALIASES[$icon] ?? null;
    }
}
