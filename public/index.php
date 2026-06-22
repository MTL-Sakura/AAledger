<?php

declare(strict_types=1);

use App\Models\AdminUser;
use App\Models\Entry;
use App\Models\Ledger;
use App\Models\Participant;
use App\Services\SettlementService;

require dirname(__DIR__) . '/app/bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$base = base_url_path();
if ($base !== '' && strpos($path, $base) === 0) {
    $path = substr($path, strlen($base)) ?: '/';
}

if ($method === 'POST') {
    verify_csrf();
}

function route(string $method, string $pattern, callable $handler): array
{
    return [$method, '#^' . $pattern . '$#', $handler];
}

function not_found(): void
{
    http_response_code(404);
    view('error', ['title' => '页面不存在', 'message' => '没有找到这个页面。']);
}

function load_ledger_or_404(int $id): array
{
    $ledger = Ledger::find($id);
    if (!$ledger) {
        not_found();
        exit;
    }

    return $ledger;
}

function load_public_ledger_or_404(string $token): array
{
    $ledger = Ledger::findByToken($token);
    if (!$ledger) {
        not_found();
        exit;
    }

    return $ledger;
}

function entry_input(): array
{
    $type = $_POST['type'] ?? '';
    if (!in_array($type, ['expense', 'income'], true)) {
        throw new InvalidArgumentException('请选择正确的账目类型。');
    }

    return [
        'type' => $type,
        'content' => clean_text((string) ($_POST['content'] ?? ''), '内容', 160),
        'amount_cent' => parse_amount_to_cent((string) ($_POST['amount'] ?? '')),
    ];
}

function redirect_back_or(string $default = '/'): void
{
    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';

    if (is_string($referer) && $referer !== '') {
        $parts = parse_url($referer);
        $sameHost = !isset($parts['host']) || $parts['host'] === $host;

        if ($sameHost) {
            $target = $parts['path'] ?? '/';
            if (isset($parts['query'])) {
                $target .= '?' . $parts['query'];
            }
            if (isset($parts['fragment'])) {
                $target .= '#' . $parts['fragment'];
            }
            redirect_to($target);
        }
    }

    redirect_to($default);
}

function participant_names_from_text(string $text): array
{
    $lines = preg_split('/\R/u', $text) ?: [];
    $names = [];
    foreach ($lines as $line) {
        $name = trim($line);
        if ($name !== '') {
            $names[] = clean_text($name, '参与人姓名', 80);
        }
    }

    $unique = [];
    foreach ($names as $name) {
        $key = mb_strtolower($name, 'UTF-8');
        if (isset($unique[$key])) {
            throw new InvalidArgumentException('参与人姓名不能重复：' . $name);
        }
        $unique[$key] = $name;
    }

    if (count($unique) < 2) {
        throw new InvalidArgumentException('至少需要 2 位参与人。');
    }

    return array_values($unique);
}

function render_ledger(array $ledger, string $mode, ?array $currentParticipant = null): void
{
    $participants = Ledger::participants((int) $ledger['id']);
    $entries = Ledger::entries((int) $ledger['id']);
    $summary = SettlementService::build($participants, $entries);
    $participantLinks = [];

    foreach ($participants as $participant) {
        $participantLinks[(int) $participant['id']] = absolute_url(
            '/l/' . $ledger['share_token'] . '/p/' . $participant['edit_token']
        );
    }

    view('ledger/show', [
        'title' => $ledger['name'],
        'ledger' => $ledger,
        'participants' => $participants,
        'entries' => $entries,
        'summary' => $summary,
        'mode' => $mode,
        'currentParticipant' => $currentParticipant,
        'editableParticipantId' => $currentParticipant ? (int) $currentParticipant['id'] : null,
        'participantLinks' => $participantLinks,
    ]);
}

$routes = [
    route('GET', '/', function (): void {
        redirect_to(is_admin_logged_in() ? '/admin/ledgers' : '/admin/login');
    }),

    route('GET', '/admin/setup', function (): void {
        if (AdminUser::count() > 0) {
            flash('error', '管理员已经初始化。');
            redirect_to('/admin/login');
        }

        view('admin/setup', ['title' => '初始化管理员']);
    }),

    route('POST', '/admin/setup', function (): void {
        if (AdminUser::count() > 0) {
            flash('error', '管理员已经初始化。');
            redirect_to('/admin/login');
        }

        $expectedToken = (string) app_config('app.setup_token');
        $setupToken = (string) ($_POST['setup_token'] ?? '');
        if ($expectedToken === '' || !hash_equals($expectedToken, $setupToken)) {
            throw new InvalidArgumentException('初始化令牌不正确。');
        }

        $username = clean_text((string) ($_POST['username'] ?? ''), '管理员账号', 80);
        $password = (string) ($_POST['password'] ?? '');
        $confirmation = (string) ($_POST['password_confirmation'] ?? '');

        if (strlen($password) < 8) {
            throw new InvalidArgumentException('管理员密码至少需要 8 位。');
        }

        if ($password !== $confirmation) {
            throw new InvalidArgumentException('两次输入的密码不一致。');
        }

        AdminUser::create($username, $password);
        flash('success', '管理员创建成功，请登录。');
        redirect_to('/admin/login');
    }),

    route('GET', '/admin/login', function (): void {
        if (is_admin_logged_in()) {
            redirect_to('/admin/ledgers');
        }

        view('admin/login', [
            'title' => '管理员登录',
            'needsSetup' => AdminUser::count() === 0,
        ]);
    }),

    route('POST', '/admin/login', function (): void {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $user = AdminUser::verify($username, $password);

        if (!$user) {
            throw new InvalidArgumentException('账号或密码不正确。');
        }

        session_regenerate_id(true);
        $_SESSION['admin_user_id'] = (int) $user['id'];
        flash('success', '欢迎回来。');
        redirect_to('/admin/ledgers');
    }),

    route('POST', '/admin/logout', function (): void {
        unset($_SESSION['admin_user_id']);
        session_regenerate_id(true);
        flash('success', '已退出登录。');
        redirect_to('/admin/login');
    }),

    route('GET', '/admin/ledgers', function (): void {
        require_admin();
        view('admin/ledgers', [
            'title' => '账本列表',
            'ledgers' => Ledger::all(),
        ]);
    }),

    route('GET', '/admin/ledgers/new', function (): void {
        require_admin();
        view('admin/new_ledger', ['title' => '新建账本']);
    }),

    route('POST', '/admin/ledgers/new', function (): void {
        require_admin();
        $name = clean_text((string) ($_POST['name'] ?? ''), '账本名称', 120);
        $participants = participant_names_from_text((string) ($_POST['participants'] ?? ''));
        $ledgerId = Ledger::create($name, $participants);
        flash('success', '账本创建成功。');
        redirect_to('/admin/ledgers/' . $ledgerId);
    }),

    route('GET', '/admin/ledgers/(\d+)', function (string $id): void {
        require_admin();
        render_ledger(load_ledger_or_404((int) $id), 'admin');
    }),

    route('POST', '/admin/ledgers/(\d+)/update', function (string $id): void {
        require_admin();
        $ledger = load_ledger_or_404((int) $id);
        Ledger::updateName((int) $ledger['id'], clean_text((string) ($_POST['name'] ?? ''), '账本名称', 120));
        flash('success', '账本名称已保存。');
        redirect_to('/admin/ledgers/' . $ledger['id']);
    }),

    route('POST', '/admin/ledgers/(\d+)/delete', function (string $id): void {
        require_admin();
        load_ledger_or_404((int) $id);
        Ledger::delete((int) $id);
        flash('success', '账本已删除。');
        redirect_to('/admin/ledgers');
    }),

    route('POST', '/admin/ledgers/(\d+)/participants/add', function (string $id): void {
        require_admin();
        $ledger = load_ledger_or_404((int) $id);
        Participant::add((int) $ledger['id'], clean_text((string) ($_POST['name'] ?? ''), '参与人姓名', 80));
        flash('success', '参与人已添加。');
        redirect_to('/admin/ledgers/' . $ledger['id']);
    }),

    route('POST', '/admin/ledgers/(\d+)/entries/add', function (string $id): void {
        require_admin();
        $ledger = load_ledger_or_404((int) $id);
        $participantId = (int) ($_POST['participant_id'] ?? 0);
        $participant = Participant::find($participantId);

        if (!$participant || (int) $participant['ledger_id'] !== (int) $ledger['id']) {
            throw new InvalidArgumentException('参与人不存在。');
        }

        $input = entry_input();
        Entry::create((int) $ledger['id'], $participantId, $input['type'], $input['content'], $input['amount_cent']);
        flash('success', '账目已添加。');
        redirect_to('/admin/ledgers/' . $ledger['id'] . '#p-' . $participantId);
    }),

    route('POST', '/admin/participants/(\d+)/update', function (string $id): void {
        require_admin();
        $participant = Participant::find((int) $id);
        if (!$participant) {
            not_found();
            return;
        }

        $name = clean_text((string) ($_POST['name'] ?? ''), '参与人姓名', 80);
        if (Participant::nameExists((int) $participant['ledger_id'], $name, (int) $participant['id'])) {
            throw new InvalidArgumentException('同一个账本里参与人姓名不能重复。');
        }

        Participant::updateName((int) $participant['id'], $name);
        flash('success', '参与人姓名已保存。');
        redirect_to('/admin/ledgers/' . $participant['ledger_id']);
    }),

    route('POST', '/admin/participants/(\d+)/delete', function (string $id): void {
        require_admin();
        $participant = Participant::find((int) $id);
        if (!$participant) {
            not_found();
            return;
        }

        $participants = Ledger::participants((int) $participant['ledger_id']);
        if (count($participants) <= 2) {
            throw new InvalidArgumentException('账本至少需要保留 2 位参与人。');
        }

        Participant::delete((int) $participant['id']);
        flash('success', '参与人已删除。');
        redirect_to('/admin/ledgers/' . $participant['ledger_id']);
    }),

    route('POST', '/admin/participants/(\d+)/regenerate', function (string $id): void {
        require_admin();
        $participant = Participant::find((int) $id);
        if (!$participant) {
            not_found();
            return;
        }

        Participant::regenerateToken((int) $participant['id']);
        flash('success', '专属链接已重新生成。');
        redirect_to('/admin/ledgers/' . $participant['ledger_id']);
    }),

    route('POST', '/admin/entries/(\d+)/update', function (string $id): void {
        require_admin();
        $entry = Entry::find((int) $id);
        if (!$entry) {
            not_found();
            return;
        }

        $input = entry_input();
        Entry::update((int) $entry['id'], $input['type'], $input['content'], $input['amount_cent']);
        flash('success', '账目已保存。');
        redirect_to('/admin/ledgers/' . $entry['ledger_id'] . '#p-' . $entry['participant_id']);
    }),

    route('POST', '/admin/entries/(\d+)/delete', function (string $id): void {
        require_admin();
        $entry = Entry::find((int) $id);
        if (!$entry) {
            not_found();
            return;
        }

        Entry::delete((int) $entry['id']);
        flash('success', '账目已删除。');
        redirect_to('/admin/ledgers/' . $entry['ledger_id'] . '#p-' . $entry['participant_id']);
    }),

    route('GET', '/l/([^/]+)', function (string $ledgerToken): void {
        render_ledger(load_public_ledger_or_404($ledgerToken), 'readonly');
    }),

    route('GET', '/l/([^/]+)/p/([^/]+)', function (string $ledgerToken, string $participantToken): void {
        $ledger = load_public_ledger_or_404($ledgerToken);
        $participant = Participant::findByToken((int) $ledger['id'], $participantToken);
        if (!$participant) {
            not_found();
            return;
        }

        render_ledger($ledger, 'participant', $participant);
    }),

    route('POST', '/l/([^/]+)/p/([^/]+)/entries/add', function (string $ledgerToken, string $participantToken): void {
        $ledger = load_public_ledger_or_404($ledgerToken);
        $participant = Participant::findByToken((int) $ledger['id'], $participantToken);
        if (!$participant) {
            not_found();
            return;
        }

        $input = entry_input();
        Entry::create((int) $ledger['id'], (int) $participant['id'], $input['type'], $input['content'], $input['amount_cent']);
        flash('success', '账目已添加。');
        redirect_to('/l/' . $ledgerToken . '/p/' . $participantToken . '#p-' . $participant['id']);
    }),

    route('POST', '/l/([^/]+)/p/([^/]+)/entries/(\d+)/update', function (string $ledgerToken, string $participantToken, string $entryId): void {
        $ledger = load_public_ledger_or_404($ledgerToken);
        $participant = Participant::findByToken((int) $ledger['id'], $participantToken);
        $entry = Entry::find((int) $entryId);

        if (!$participant || !$entry || (int) $entry['ledger_id'] !== (int) $ledger['id'] || (int) $entry['participant_id'] !== (int) $participant['id']) {
            not_found();
            return;
        }

        $input = entry_input();
        Entry::update((int) $entry['id'], $input['type'], $input['content'], $input['amount_cent']);
        flash('success', '账目已保存。');
        redirect_to('/l/' . $ledgerToken . '/p/' . $participantToken . '#p-' . $participant['id']);
    }),

    route('POST', '/l/([^/]+)/p/([^/]+)/entries/(\d+)/delete', function (string $ledgerToken, string $participantToken, string $entryId): void {
        $ledger = load_public_ledger_or_404($ledgerToken);
        $participant = Participant::findByToken((int) $ledger['id'], $participantToken);
        $entry = Entry::find((int) $entryId);

        if (!$participant || !$entry || (int) $entry['ledger_id'] !== (int) $ledger['id'] || (int) $entry['participant_id'] !== (int) $participant['id']) {
            not_found();
            return;
        }

        Entry::delete((int) $entry['id']);
        flash('success', '账目已删除。');
        redirect_to('/l/' . $ledgerToken . '/p/' . $participantToken . '#p-' . $participant['id']);
    }),
];

try {
    foreach ($routes as $route) {
        [$routeMethod, $pattern, $handler] = $route;
        if ($routeMethod !== $method) {
            continue;
        }

        if (preg_match($pattern, $path, $matches)) {
            array_shift($matches);
            $handler(...$matches);
            exit;
        }
    }

    not_found();
} catch (InvalidArgumentException $exception) {
    flash('error', $exception->getMessage());
    redirect_back_or('/');
} catch (Throwable $exception) {
    error_log($exception->getMessage());
    http_response_code(500);
    $message = app_config('app.env') === 'production'
        ? '服务器处理请求时遇到问题，请稍后再试。'
        : $exception->getMessage();
    view('error', ['title' => '服务器错误', 'message' => $message]);
}
