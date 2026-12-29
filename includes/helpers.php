<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    global $CONFIG;
    $base = rtrim((string) ($CONFIG['app']['base_url'] ?? ''), '/');
    return $base . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function is_api_request(): bool
{
    return str_starts_with($_SERVER['SCRIPT_NAME'] ?? '', '/api/')
        || str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/api/');
}

function json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token = null): bool
{
    $token ??= $_POST['csrf_token']
        ?? $_SERVER['HTTP_X_CSRF_TOKEN']
        ?? '';
    return is_string($token) && hash_equals(csrf_token(), $token);
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flashes'][] = ['message' => $message, 'type' => $type];
}

function get_flashes(): array
{
    $flashes = $_SESSION['flashes'] ?? [];
    unset($_SESSION['flashes']);
    return $flashes;
}

function initials(string $prenom, string $nom): string
{
    return mb_strtoupper(mb_substr($prenom, 0, 1) . mb_substr($nom, 0, 1));
}

function avatar_color(string $seed): string
{
    $palette = ['indigo', 'emerald', 'amber', 'rose', 'sky', 'violet', 'teal', 'orange'];
    return $palette[abs(crc32($seed)) % count($palette)];
}

function format_french_date(?string $date = null): string
{
    $dt = $date ? new DateTimeImmutable($date) : new DateTimeImmutable();
    $mois = [
        'janvier', 'février', 'mars', 'avril', 'mai', 'juin',
        'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre',
    ];
    return $dt->format('j') . ' ' . $mois[(int) $dt->format('n') - 1] . ' ' . $dt->format('Y');
}

function format_date(?string $date, string $format = 'd/m/Y'): string
{
    if (!$date) {
        return '—';
    }
    try {
        return (new DateTime($date))->format($format);
    } catch (Throwable) {
        return e($date);
    }
}

function log_activity(string $action, string $details = ''): void
{
    try {
        $stmt = db()->prepare('INSERT INTO journal_activites (utilisateur_id, action, details) VALUES (?, ?, ?)');
        $stmt->execute([$_SESSION['user']['id'] ?? null, $action, $details]);
    } catch (Throwable) {
        // Le journal ne doit jamais bloquer une opération métier.
    }
}

/** Construit une clause WHERE sécurisée à partir de conditions prédéfinies. */
function build_where(array $conditions, array &$params): string
{
    $clauses = [];
    foreach ($conditions as $clause => $value) {
        if ($value !== null && $value !== '') {
            $clauses[] = $clause;
            if (is_array($value)) {
                array_push($params, ...$value);
            } else {
                $params[] = $value;
            }
        }
    }
    return $clauses ? 'WHERE ' . implode(' AND ', $clauses) : '';
}

function current_school_year(): string
{
    $year = (int) date('Y');
    return date('n') >= 9 ? "$year-" . ($year + 1) : ($year - 1) . "-$year";
}
