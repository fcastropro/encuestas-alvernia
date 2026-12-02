<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Database;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Helpers\DateHelper;

final class AuditController extends Controller
{
    private const PER_PAGE = 40;

    public function __construct(private readonly Database $db)
    {
    }

    public function index(Request $request): Response
    {
        $action = mb_substr($request->string('accion'), 0, 60);
        $username = mb_substr($request->string('usuario'), 0, 50);
        $from = $request->string('desde');
        $to = $request->string('hasta');
        $page = max(1, (int) ($request->query('page', 1) ?: 1));

        if ($from !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $from = '';
        }
        if ($to !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $to = '';
        }

        $where = ['1=1'];
        $params = [];
        if ($action !== '') {
            $where[] = 'action = ?';
            $params[] = $action;
        }
        if ($username !== '') {
            $where[] = 'username LIKE ?';
            $params[] = '%' . addcslashes($username, '%_\\') . '%';
        }
        if ($from !== '') {
            $start = DateHelper::localDateStartUtc($from);
            if ($start !== null) {
                $where[] = 'created_at >= ?';
                $params[] = $start;
            }
        }
        if ($to !== '') {
            $end = DateHelper::localDateEndUtc($to);
            if ($end !== null) {
                $where[] = 'created_at < ?';
                $params[] = $end;
            }
        }

        $sqlWhere = implode(' AND ', $where);
        $total = (int) $this->db->fetchValue("SELECT COUNT(*) FROM audit_logs WHERE {$sqlWhere}", $params);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        if ($page > $pages) {
            $page = $pages;
        }
        $offset = ($page - 1) * self::PER_PAGE;

        $rows = $this->db->fetchAll(
            "SELECT id, user_id, username, action, entity_type, entity_id, description, metadata, ip_address, created_at
             FROM audit_logs WHERE {$sqlWhere}
             ORDER BY created_at DESC, id DESC
             LIMIT " . self::PER_PAGE . " OFFSET {$offset}",
            $params
        );

        foreach ($rows as &$row) {
            $row['metadata_display'] = $this->safeMetadata($row['metadata'] ?? null);
        }
        unset($row);

        $actions = $this->db->fetchColumn('SELECT DISTINCT action FROM audit_logs ORDER BY action');

        return $this->view('admin/audit/index', [
            'title' => 'Auditoría',
            'rows' => $rows,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'perPage' => self::PER_PAGE,
            'actions' => $actions,
            'filters' => [
                'accion' => $action,
                'usuario' => $username,
                'desde' => $from,
                'hasta' => $to,
            ],
        ]);
    }

    /** @return array<string, mixed>|null */
    private function safeMetadata(mixed $raw): ?array
    {
        if ($raw === null || $raw === '') {
            return null;
        }
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            if (!is_array($decoded)) {
                return null;
            }
            $raw = $decoded;
        }
        if (!is_array($raw)) {
            return null;
        }
        $redacted = Logger::redact($raw);
        foreach (array_keys($redacted) as $key) {
            $lower = strtolower((string) $key);
            if (
                str_contains($lower, 'password')
                || str_contains($lower, 'token')
                || str_contains($lower, 'secret')
                || str_contains($lower, 'hash')
                || $lower === 'authorization'
                || $lower === 'cookie'
                || $lower === 'session'
            ) {
                unset($redacted[$key]);
            }
        }
        return $redacted === [] ? null : $redacted;
    }
}
