<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Helpers\Text;
use RuntimeException;

final class CatalogRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    public function currentPeriodId(): ?int
    {
        $id = $this->db->fetchValue('SELECT id FROM academic_periods WHERE is_current = 1 AND is_active = 1 ORDER BY id DESC LIMIT 1');
        return $id ? (int) $id : null;
    }

    /**
     * Cursos activos con sus paralelos activos del período indicado (para la pregunta de curso).
     * @return array<int, array{id:int, name:string, level:string, sections: array<int, array{id:int, name:string}>}>
     */
    public function activeCoursesWithSections(?int $periodId): array
    {
        $courses = $this->db->fetchAll(
            'SELECT c.id, c.name, l.name AS level FROM courses c
             JOIN educational_levels l ON l.id = c.educational_level_id
             WHERE c.is_active = 1 AND c.deleted_at IS NULL AND l.is_active = 1
             ORDER BY l.sort_order, c.sort_order, c.name'
        );
        $sections = $periodId === null ? [] : $this->db->fetchAll(
            'SELECT id, course_id, name FROM course_sections
             WHERE academic_period_id = ? AND is_active = 1 AND deleted_at IS NULL ORDER BY sort_order, name',
            [$periodId]
        );
        $byCourse = [];
        foreach ($sections as $s) {
            $byCourse[(int) $s['course_id']][] = ['id' => (int) $s['id'], 'name' => (string) $s['name']];
        }
        return array_map(static fn ($c) => [
            'id' => (int) $c['id'],
            'name' => (string) $c['name'],
            'level' => (string) $c['level'],
            'sections' => $byCourse[(int) $c['id']] ?? [],
        ], $courses);
    }

    /** @return array<int, array<string, mixed>> */
    public function periods(): array
    {
        return $this->db->fetchAll(
            'SELECT p.*, (SELECT COUNT(*) FROM course_sections cs WHERE cs.academic_period_id = p.id AND cs.deleted_at IS NULL) AS sections_count
             FROM academic_periods p ORDER BY p.start_date DESC'
        );
    }

    /** @return array<int, array<string, mixed>> */
    public function levels(): array
    {
        return $this->db->fetchAll('SELECT * FROM educational_levels ORDER BY sort_order, name');
    }

    /** @return array<int, array<string, mixed>> */
    public function courses(bool $includeDeleted = false): array
    {
        return $this->db->fetchAll(
            'SELECT c.*, l.name AS level_name,
                    (SELECT COUNT(*) FROM survey_responses r WHERE r.course_id = c.id) AS responses_count
             FROM courses c JOIN educational_levels l ON l.id = c.educational_level_id'
            . ($includeDeleted ? '' : ' WHERE c.deleted_at IS NULL') . '
             ORDER BY l.sort_order, c.sort_order, c.name'
        );
    }

    /** @return array<int, array<string, mixed>> */
    public function sections(?int $periodId): array
    {
        $params = [];
        $where = 'cs.deleted_at IS NULL';
        if ($periodId !== null) {
            $where .= ' AND cs.academic_period_id = ?';
            $params[] = $periodId;
        }
        return $this->db->fetchAll(
            "SELECT cs.*, c.name AS course_name, p.name AS period_name, l.sort_order AS level_order, c.sort_order AS course_order,
                    (SELECT COUNT(*) FROM survey_responses r WHERE r.course_section_id = cs.id) AS responses_count
             FROM course_sections cs
             JOIN courses c ON c.id = cs.course_id
             JOIN educational_levels l ON l.id = c.educational_level_id
             JOIN academic_periods p ON p.id = cs.academic_period_id
             WHERE {$where}
             ORDER BY l.sort_order, c.sort_order, cs.sort_order, cs.name",
            $params
        );
    }

    /** @return array<string, mixed>|null */
    public function findCourse(int $id, bool $includeDeleted = false): ?array
    {
        return $this->db->fetch(
            'SELECT c.*, l.name AS level_name,
                    (SELECT COUNT(*) FROM survey_responses r WHERE r.course_id = c.id) AS responses_count
             FROM courses c
             JOIN educational_levels l ON l.id = c.educational_level_id
             WHERE c.id = ?' . ($includeDeleted ? '' : ' AND c.deleted_at IS NULL'),
            [$id]
        );
    }

    /** @return array<string, mixed>|null */
    public function findSection(int $id, bool $includeDeleted = false): ?array
    {
        return $this->db->fetch(
            'SELECT cs.*, c.name AS course_name, p.name AS period_name,
                    (SELECT COUNT(*) FROM survey_responses r WHERE r.course_section_id = cs.id) AS responses_count
             FROM course_sections cs
             JOIN courses c ON c.id = cs.course_id
             JOIN academic_periods p ON p.id = cs.academic_period_id
             WHERE cs.id = ?' . ($includeDeleted ? '' : ' AND cs.deleted_at IS NULL'),
            [$id]
        );
    }

    /** @return array<string, mixed>|null */
    public function findPeriod(int $id): ?array
    {
        return $this->db->fetch('SELECT * FROM academic_periods WHERE id = ?', [$id]);
    }

    /** @return array<string, mixed>|null */
    public function findLevel(int $id): ?array
    {
        return $this->db->fetch('SELECT * FROM educational_levels WHERE id = ?', [$id]);
    }

    /**
     * @param array{educational_level_id:int, code?:string|null, name:string, sort_order?:int|null, is_active?:int|bool} $data
     */
    public function createCourse(array $data): int
    {
        $code = trim((string) ($data['code'] ?? ''));
        if ($code === '') {
            $code = $this->uniqueCourseCode((string) $data['name']);
        }
        return $this->db->insert('courses', [
            'educational_level_id' => (int) $data['educational_level_id'],
            'code' => mb_substr($code, 0, 40),
            'name' => mb_substr((string) $data['name'], 0, 80),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => !empty($data['is_active']) ? 1 : 0,
        ]);
    }

    /**
     * @param array{educational_level_id?:int, code?:string, name?:string, sort_order?:int, is_active?:int|bool} $data
     */
    public function updateCourse(int $id, array $data): void
    {
        $payload = [];
        foreach (['educational_level_id', 'code', 'name', 'sort_order'] as $key) {
            if (array_key_exists($key, $data) && $data[$key] !== null) {
                $payload[$key] = $data[$key];
            }
        }
        if (array_key_exists('is_active', $data)) {
            $payload['is_active'] = !empty($data['is_active']) ? 1 : 0;
        }
        if ($payload === []) {
            return;
        }
        if (isset($payload['code'])) {
            $payload['code'] = mb_substr((string) $payload['code'], 0, 40);
        }
        if (isset($payload['name'])) {
            $payload['name'] = mb_substr((string) $payload['name'], 0, 80);
        }
        $this->db->update('courses', $payload, ['id' => $id]);
    }

    /**
     * Borrado lógico. Si el curso tiene respuestas, no se elimina: conviene desactivarlo.
     * @return array{ok:bool, reason?:string, responses?:int}
     */
    public function softDeleteCourse(int $id): array
    {
        $course = $this->findCourse($id);
        if ($course === null) {
            return ['ok' => false, 'reason' => 'not_found'];
        }
        $responses = (int) $course['responses_count'];
        if ($responses > 0) {
            return ['ok' => false, 'reason' => 'has_responses', 'responses' => $responses];
        }
        $this->db->update('courses', [
            'deleted_at' => gmdate('Y-m-d H:i:s'),
            'is_active' => 0,
        ], ['id' => $id]);
        return ['ok' => true];
    }

    public function setCourseActive(int $id, bool $active): void
    {
        $this->db->update('courses', ['is_active' => $active ? 1 : 0], ['id' => $id]);
    }

    /**
     * @param array{course_id:int, academic_period_id:int, name:string, sort_order?:int|null, is_active?:int|bool} $data
     */
    public function createSection(array $data): int
    {
        return $this->db->insert('course_sections', [
            'course_id' => (int) $data['course_id'],
            'academic_period_id' => (int) $data['academic_period_id'],
            'name' => mb_substr((string) $data['name'], 0, 20),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => array_key_exists('is_active', $data) ? (!empty($data['is_active']) ? 1 : 0) : 1,
        ]);
    }

    /**
     * @param array{course_id?:int, academic_period_id?:int, name?:string, sort_order?:int, is_active?:int|bool} $data
     */
    public function updateSection(int $id, array $data): void
    {
        $payload = [];
        foreach (['course_id', 'academic_period_id', 'name', 'sort_order'] as $key) {
            if (array_key_exists($key, $data) && $data[$key] !== null) {
                $payload[$key] = $data[$key];
            }
        }
        if (array_key_exists('is_active', $data)) {
            $payload['is_active'] = !empty($data['is_active']) ? 1 : 0;
        }
        if ($payload === []) {
            return;
        }
        if (isset($payload['name'])) {
            $payload['name'] = mb_substr((string) $payload['name'], 0, 20);
        }
        $this->db->update('course_sections', $payload, ['id' => $id]);
    }

    /**
     * Borrado lógico. Si el paralelo tiene respuestas, no se elimina: conviene desactivarlo.
     * @return array{ok:bool, reason?:string, responses?:int}
     */
    public function softDeleteSection(int $id): array
    {
        $section = $this->findSection($id);
        if ($section === null) {
            return ['ok' => false, 'reason' => 'not_found'];
        }
        $responses = (int) $section['responses_count'];
        if ($responses > 0) {
            return ['ok' => false, 'reason' => 'has_responses', 'responses' => $responses];
        }
        $this->db->update('course_sections', [
            'deleted_at' => gmdate('Y-m-d H:i:s'),
            'is_active' => 0,
        ], ['id' => $id]);
        return ['ok' => true];
    }

    public function setSectionActive(int $id, bool $active): void
    {
        $this->db->update('course_sections', ['is_active' => $active ? 1 : 0], ['id' => $id]);
    }

    /**
     * @param array{name:string, start_date:string, end_date:string, is_current?:int|bool, is_active?:int|bool} $data
     */
    public function createPeriod(array $data): int
    {
        $isCurrent = !empty($data['is_current']);
        return $this->db->transaction(function () use ($data, $isCurrent): int {
            if ($isCurrent) {
                $this->db->execute('UPDATE academic_periods SET is_current = 0 WHERE is_current = 1');
            }
            return $this->db->insert('academic_periods', [
                'name' => mb_substr((string) $data['name'], 0, 50),
                'start_date' => (string) $data['start_date'],
                'end_date' => (string) $data['end_date'],
                'is_current' => $isCurrent ? 1 : 0,
                'is_active' => array_key_exists('is_active', $data) ? (!empty($data['is_active']) ? 1 : 0) : 1,
            ]);
        });
    }

    /**
     * @param array{name?:string, start_date?:string, end_date?:string, is_active?:int|bool} $data
     */
    public function updatePeriod(int $id, array $data): void
    {
        $payload = [];
        foreach (['name', 'start_date', 'end_date'] as $key) {
            if (array_key_exists($key, $data) && $data[$key] !== null) {
                $payload[$key] = $data[$key];
            }
        }
        if (array_key_exists('is_active', $data)) {
            $payload['is_active'] = !empty($data['is_active']) ? 1 : 0;
        }
        if (isset($payload['name'])) {
            $payload['name'] = mb_substr((string) $payload['name'], 0, 50);
        }
        if ($payload === []) {
            return;
        }
        $this->db->update('academic_periods', $payload, ['id' => $id]);
    }

    public function setCurrentPeriod(int $id): void
    {
        if ($this->findPeriod($id) === null) {
            throw new RuntimeException('El período académico no existe.');
        }
        $this->db->transaction(function () use ($id): void {
            $this->db->execute('UPDATE academic_periods SET is_current = 0 WHERE is_current = 1');
            $this->db->update('academic_periods', ['is_current' => 1, 'is_active' => 1], ['id' => $id]);
        });
    }

    /**
     * @param array{code:string, name:string, sort_order?:int|null, is_active?:int|bool} $data
     */
    public function createLevel(array $data): int
    {
        return $this->db->insert('educational_levels', [
            'code' => mb_substr((string) $data['code'], 0, 30),
            'name' => mb_substr((string) $data['name'], 0, 100),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => array_key_exists('is_active', $data) ? (!empty($data['is_active']) ? 1 : 0) : 1,
        ]);
    }

    /**
     * @param array{code?:string, name?:string, sort_order?:int, is_active?:int|bool} $data
     */
    public function updateLevel(int $id, array $data): void
    {
        $payload = [];
        foreach (['code', 'name', 'sort_order'] as $key) {
            if (array_key_exists($key, $data) && $data[$key] !== null) {
                $payload[$key] = $data[$key];
            }
        }
        if (array_key_exists('is_active', $data)) {
            $payload['is_active'] = !empty($data['is_active']) ? 1 : 0;
        }
        if (isset($payload['code'])) {
            $payload['code'] = mb_substr((string) $payload['code'], 0, 30);
        }
        if (isset($payload['name'])) {
            $payload['name'] = mb_substr((string) $payload['name'], 0, 100);
        }
        if ($payload === []) {
            return;
        }
        $this->db->update('educational_levels', $payload, ['id' => $id]);
    }

    public function courseCodeExists(string $code, ?int $exceptId = null): bool
    {
        $sql = 'SELECT 1 FROM courses WHERE code = ? AND deleted_at IS NULL';
        $params = [$code];
        if ($exceptId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $exceptId;
        }
        return (bool) $this->db->fetchValue($sql, $params);
    }

    public function courseNameExists(int $levelId, string $name, ?int $exceptId = null): bool
    {
        $sql = 'SELECT 1 FROM courses WHERE educational_level_id = ? AND name = ? AND deleted_at IS NULL';
        $params = [$levelId, $name];
        if ($exceptId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $exceptId;
        }
        return (bool) $this->db->fetchValue($sql, $params);
    }

    public function sectionExists(int $courseId, int $periodId, string $name, ?int $exceptId = null): bool
    {
        $sql = 'SELECT 1 FROM course_sections WHERE course_id = ? AND academic_period_id = ? AND name = ? AND deleted_at IS NULL';
        $params = [$courseId, $periodId, $name];
        if ($exceptId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $exceptId;
        }
        return (bool) $this->db->fetchValue($sql, $params);
    }

    public function periodNameExists(string $name, ?int $exceptId = null): bool
    {
        $sql = 'SELECT 1 FROM academic_periods WHERE name = ?';
        $params = [$name];
        if ($exceptId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $exceptId;
        }
        return (bool) $this->db->fetchValue($sql, $params);
    }

    public function levelCodeExists(string $code, ?int $exceptId = null): bool
    {
        $sql = 'SELECT 1 FROM educational_levels WHERE code = ?';
        $params = [$code];
        if ($exceptId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $exceptId;
        }
        return (bool) $this->db->fetchValue($sql, $params);
    }

    /** Genera un código de curso único a partir del nombre (slug con guion bajo). */
    public function uniqueCourseCode(string $name, ?int $exceptId = null): string
    {
        $base = str_replace('-', '_', Text::slug($name));
        $base = preg_replace('/_+/', '_', $base) ?: 'curso';
        $base = trim($base, '_');
        if ($base === '' || !preg_match('/^[a-z]/', $base)) {
            $base = 'curso_' . $base;
        }
        $base = mb_substr($base, 0, 36);
        $candidate = $base;
        $i = 2;
        while ($this->courseCodeExists($candidate, $exceptId)) {
            $suffix = '_' . $i;
            $candidate = mb_substr($base, 0, 40 - strlen($suffix)) . $suffix;
            $i++;
            if ($i > 999) {
                $candidate = 'curso_' . bin2hex(random_bytes(4));
                break;
            }
        }
        return $candidate;
    }
}
