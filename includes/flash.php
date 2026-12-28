<?php
/**
 * Notifikasi Flash Session
 */

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'][] = [
        'type'    => $type, // 'success', 'error', 'warning', 'info'
        'message' => $message,
    ];
}

function get_flashes(): array
{
    if (empty($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return [];
    }
    $flashes = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flashes;
}

function render_flashes(): string
{
    $flashes = get_flashes();
    if (empty($flashes)) {
        return '';
    }
    $html = '';
    foreach ($flashes as $item) {
        $type = in_array($item['type'], ['success', 'error', 'warning', 'info'], true) ? $item['type'] : 'info';
        $icon = $type === 'success' ? svg_icon('check', 'icon-sm') : svg_icon('alert', 'icon-sm');
        $msg  = e($item['message']);
        $html .= '<div class="alert alert-' . $type . '" role="alert">';
        $html .= '<span class="alert-icon">' . $icon . '</span>';
        $html .= '<span class="alert-text">' . $msg . '</span>';
        $html .= '<button type="button" class="alert-close" onclick="this.parentElement.remove()" aria-label="Tutup">&times;</button>';
        $html .= '</div>';
    }
    return $html;
}
