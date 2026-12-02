<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Exceptions\ValidationException;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\CatalogRepository;
use App\Validators\FormValidator;
use PDOException;

final class CatalogController extends Controller
{
    public function __construct(private readonly CatalogRepository $catalog)
    {
    }

    public function courses(): Response
    {
        return $this->view('admin/catalog/courses', [
            'title' => 'Cursos y niveles',
            'courses' => $this->catalog->courses(),
            'levels' => $this->catalog->levels(),
            'periods' => $this->catalog->periods(),
            'currentPeriodId' => $this->catalog->currentPeriodId(),
        ]);
    }

    public function storeCourse(Request $request): Response
    {
        $data = $this->validatedCourse($request, null);
        try {
            $id = $this->catalog->createCourse($data);
        } catch (PDOException $e) {
            $this->flash('error', 'No se pudo crear el curso. Verifica que el código y el nombre no estén duplicados.');
            return $this->redirect('/admin/cursos');
        }
        $this->audit('catalog.course_created', 'course', $id, "Curso creado: {$data['name']}");
        $this->flash('success', 'Curso creado. Actívalo cuando corresponda y define sus paralelos.');
        return $this->redirect('/admin/cursos');
    }

    public function updateCourse(Request $request): Response
    {
        $course = $this->requireCourse($request);
        $data = $this->validatedCourse($request, $course);
        try {
            $this->catalog->updateCourse((int) $course['id'], $data);
        } catch (PDOException $e) {
            $this->flash('error', 'No se pudo actualizar el curso. Verifica que el código y el nombre no estén duplicados.');
            return $this->redirect('/admin/cursos');
        }
        $this->audit('catalog.course_updated', 'course', (int) $course['id'], "Curso actualizado: {$data['name']}");
        $this->flash('success', 'Curso actualizado.');
        return $this->redirect('/admin/cursos');
    }

    public function toggleCourse(Request $request): Response
    {
        $course = $this->requireCourse($request);
        $active = !(bool) $course['is_active'];
        $this->catalog->setCourseActive((int) $course['id'], $active);
        $this->audit('catalog.course_toggled', 'course', (int) $course['id'], $active ? 'Curso activado' : 'Curso desactivado', ['is_active' => $active]);
        $this->flash('success', $active ? 'Curso activado.' : 'Curso desactivado.');
        return $this->redirect('/admin/cursos');
    }

    public function destroyCourse(Request $request): Response
    {
        $course = $this->requireCourse($request);
        $result = $this->catalog->softDeleteCourse((int) $course['id']);
        if (!$result['ok']) {
            if (($result['reason'] ?? '') === 'has_responses') {
                $this->flash('error', "El curso tiene {$result['responses']} respuesta(s): no puede eliminarse. Desactívalo para ocultarlo del formulario público.");
            } else {
                $this->flash('error', 'No se pudo eliminar el curso.');
            }
            return $this->redirect('/admin/cursos');
        }
        $this->audit('catalog.course_deleted', 'course', (int) $course['id'], "Curso eliminado (borrado lógico): {$course['name']}");
        $this->flash('success', 'Curso eliminado.');
        return $this->redirect('/admin/cursos');
    }

    public function storeLevel(Request $request): Response
    {
        $data = $this->validatedLevel($request, null);
        try {
            $id = $this->catalog->createLevel($data);
        } catch (PDOException $e) {
            $this->flash('error', 'No se pudo crear el nivel. El código debe ser único.');
            return $this->redirect('/admin/cursos');
        }
        $this->audit('catalog.level_created', 'educational_level', $id, "Nivel creado: {$data['name']}");
        $this->flash('success', 'Nivel educativo creado.');
        return $this->redirect('/admin/cursos');
    }

    public function updateLevel(Request $request): Response
    {
        $level = $this->requireLevel($request);
        $data = $this->validatedLevel($request, $level);
        try {
            $this->catalog->updateLevel((int) $level['id'], $data);
        } catch (PDOException $e) {
            $this->flash('error', 'No se pudo actualizar el nivel. El código debe ser único.');
            return $this->redirect('/admin/cursos');
        }
        $this->audit('catalog.level_updated', 'educational_level', (int) $level['id'], "Nivel actualizado: {$data['name']}");
        $this->flash('success', 'Nivel educativo actualizado.');
        return $this->redirect('/admin/cursos');
    }

    public function sections(Request $request): Response
    {
        $periodId = $request->int('period_id') ?? $this->catalog->currentPeriodId();
        return $this->view('admin/catalog/sections', [
            'title' => 'Paralelos',
            'sections' => $this->catalog->sections($periodId),
            'periods' => $this->catalog->periods(),
            'courses' => array_values(array_filter($this->catalog->courses(), static fn ($c) => (int) $c['is_active'] === 1)),
            'periodId' => $periodId,
            'currentPeriodId' => $this->catalog->currentPeriodId(),
        ]);
    }

    public function storeSection(Request $request): Response
    {
        $data = $this->validatedSection($request, null);
        $periodId = (int) $data['academic_period_id'];
        try {
            $id = $this->catalog->createSection($data);
        } catch (PDOException $e) {
            $this->flash('error', 'No se pudo crear el paralelo. Verifica que no exista otro con el mismo nombre en ese curso y período.');
            return $this->redirect('/admin/paralelos?period_id=' . $periodId);
        }
        $this->audit('catalog.section_created', 'course_section', $id, "Paralelo creado: {$data['name']}", ['course_id' => $data['course_id'], 'period_id' => $periodId]);
        $this->flash('success', 'Paralelo creado.');
        return $this->redirect('/admin/paralelos?period_id=' . $periodId);
    }

    public function updateSection(Request $request): Response
    {
        $section = $this->requireSection($request);
        $data = $this->validatedSection($request, $section);
        $periodId = (int) ($data['academic_period_id'] ?? $section['academic_period_id']);
        try {
            $this->catalog->updateSection((int) $section['id'], $data);
        } catch (PDOException $e) {
            $this->flash('error', 'No se pudo actualizar el paralelo. Verifica que no exista otro con el mismo nombre.');
            return $this->redirect('/admin/paralelos?period_id=' . $periodId);
        }
        $this->audit('catalog.section_updated', 'course_section', (int) $section['id'], "Paralelo actualizado: {$data['name']}");
        $this->flash('success', 'Paralelo actualizado.');
        return $this->redirect('/admin/paralelos?period_id=' . $periodId);
    }

    public function toggleSection(Request $request): Response
    {
        $section = $this->requireSection($request);
        $active = !(bool) $section['is_active'];
        $this->catalog->setSectionActive((int) $section['id'], $active);
        $this->audit('catalog.section_toggled', 'course_section', (int) $section['id'], $active ? 'Paralelo activado' : 'Paralelo desactivado', ['is_active' => $active]);
        $this->flash('success', $active ? 'Paralelo activado.' : 'Paralelo desactivado.');
        return $this->redirect('/admin/paralelos?period_id=' . (int) $section['academic_period_id']);
    }

    public function destroySection(Request $request): Response
    {
        $section = $this->requireSection($request);
        $periodId = (int) $section['academic_period_id'];
        $result = $this->catalog->softDeleteSection((int) $section['id']);
        if (!$result['ok']) {
            if (($result['reason'] ?? '') === 'has_responses') {
                $this->flash('error', "El paralelo tiene {$result['responses']} respuesta(s): no puede eliminarse. Desactívalo para ocultarlo del formulario público.");
            } else {
                $this->flash('error', 'No se pudo eliminar el paralelo.');
            }
            return $this->redirect('/admin/paralelos?period_id=' . $periodId);
        }
        $this->audit('catalog.section_deleted', 'course_section', (int) $section['id'], "Paralelo eliminado (borrado lógico): {$section['name']}");
        $this->flash('success', 'Paralelo eliminado.');
        return $this->redirect('/admin/paralelos?period_id=' . $periodId);
    }

    public function periods(): Response
    {
        return $this->view('admin/catalog/periods', [
            'title' => 'Períodos académicos',
            'periods' => $this->catalog->periods(),
            'currentPeriodId' => $this->catalog->currentPeriodId(),
        ]);
    }

    public function storePeriod(Request $request): Response
    {
        $data = $this->validatedPeriod($request, null);
        try {
            $id = $this->catalog->createPeriod($data);
        } catch (PDOException $e) {
            $this->flash('error', 'No se pudo crear el período. El nombre debe ser único.');
            return $this->redirect('/admin/periodos');
        }
        $this->audit('catalog.period_created', 'academic_period', $id, "Período creado: {$data['name']}");
        $this->flash('success', 'Período académico creado.');
        return $this->redirect('/admin/periodos');
    }

    public function updatePeriod(Request $request): Response
    {
        $period = $this->requirePeriod($request);
        $data = $this->validatedPeriod($request, $period);
        try {
            $this->catalog->updatePeriod((int) $period['id'], $data);
        } catch (PDOException $e) {
            $this->flash('error', 'No se pudo actualizar el período. El nombre debe ser único.');
            return $this->redirect('/admin/periodos');
        }
        $this->audit('catalog.period_updated', 'academic_period', (int) $period['id'], "Período actualizado: {$data['name']}");
        $this->flash('success', 'Período académico actualizado.');
        return $this->redirect('/admin/periodos');
    }

    public function setCurrentPeriod(Request $request): Response
    {
        $period = $this->requirePeriod($request);
        $this->catalog->setCurrentPeriod((int) $period['id']);
        $this->audit('catalog.period_current', 'academic_period', (int) $period['id'], "Período marcado como vigente: {$period['name']}");
        $this->flash('success', "«{$period['name']}» es ahora el período vigente.");
        return $this->redirect('/admin/periodos');
    }

    /** @return array<string, mixed> */
    private function requireCourse(Request $request): array
    {
        $course = $this->catalog->findCourse($this->routeId($request));
        if ($course === null) {
            $this->notFound('El curso no existe.');
        }
        return $course;
    }

    /** @return array<string, mixed> */
    private function requireSection(Request $request): array
    {
        $section = $this->catalog->findSection($this->routeId($request));
        if ($section === null) {
            $this->notFound('El paralelo no existe.');
        }
        return $section;
    }

    /** @return array<string, mixed> */
    private function requirePeriod(Request $request): array
    {
        $period = $this->catalog->findPeriod($this->routeId($request));
        if ($period === null) {
            $this->notFound('El período académico no existe.');
        }
        return $period;
    }

    /** @return array<string, mixed> */
    private function requireLevel(Request $request): array
    {
        $level = $this->catalog->findLevel($this->routeId($request));
        if ($level === null) {
            $this->notFound('El nivel educativo no existe.');
        }
        return $level;
    }

    /**
     * @param array<string, mixed>|null $course
     * @return array<string, mixed>
     */
    private function validatedCourse(Request $request, ?array $course): array
    {
        $input = $request->post();
        if (trim((string) ($input['code'] ?? '')) === '' && !empty($input['name'])) {
            $input['code'] = $this->catalog->uniqueCourseCode((string) $input['name'], $course ? (int) $course['id'] : null);
        }
        $rules = [
            'educational_level_id' => 'required|int',
            'code' => 'required|code|max:40',
            'name' => 'required|max:80',
            'sort_order' => 'nullable|int|min:0|max:65535',
        ];
        if ($course === null) {
            $rules['is_active'] = 'bool';
        }
        $data = FormValidator::validate($input, $rules, [
            'educational_level_id' => 'Nivel educativo',
            'code' => 'Código',
            'name' => 'Nombre',
            'sort_order' => 'Orden',
            'is_active' => 'Activo',
        ]);
        $errors = [];
        if (!$this->catalog->findLevel((int) $data['educational_level_id'])) {
            $errors['educational_level_id'] = 'El nivel educativo no existe.';
        }
        if ($this->catalog->courseCodeExists((string) $data['code'], $course ? (int) $course['id'] : null)) {
            $errors['code'] = 'Ya existe otro curso con ese código.';
        }
        if ($this->catalog->courseNameExists((int) $data['educational_level_id'], (string) $data['name'], $course ? (int) $course['id'] : null)) {
            $errors['name'] = 'Ya existe un curso con ese nombre en el mismo nivel.';
        }
        if ($errors !== []) {
            throw new ValidationException($errors, 'Revisa los campos marcados.');
        }
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        if ($course === null) {
            $data['is_active'] = (int) ($data['is_active'] ?? 0);
        }
        return $data;
    }

    /**
     * @param array<string, mixed>|null $level
     * @return array<string, mixed>
     */
    private function validatedLevel(Request $request, ?array $level): array
    {
        $rules = [
            'code' => 'required|code|max:30',
            'name' => 'required|max:100',
            'sort_order' => 'nullable|int|min:0|max:65535',
        ];
        // En alta el formulario no envía is_active: se crea activo por defecto.
        if ($level !== null) {
            $rules['is_active'] = 'bool';
        }
        $data = FormValidator::validate($request->post(), $rules, [
            'code' => 'Código',
            'name' => 'Nombre',
            'sort_order' => 'Orden',
            'is_active' => 'Activo',
        ]);
        if ($this->catalog->levelCodeExists((string) $data['code'], $level ? (int) $level['id'] : null)) {
            throw new ValidationException(['code' => 'Ya existe otro nivel con ese código.'], 'Revisa los campos marcados.');
        }
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        if ($level === null) {
            $data['is_active'] = 1;
        }
        return $data;
    }

    /**
     * @param array<string, mixed>|null $section
     * @return array<string, mixed>
     */
    private function validatedSection(Request $request, ?array $section): array
    {
        $rules = [
            'course_id' => 'required|int',
            'academic_period_id' => 'required|int',
            'name' => 'required|max:20',
            'sort_order' => 'nullable|int|min:0|max:65535',
        ];
        if ($section === null) {
            $rules['is_active'] = 'bool';
        }
        $data = FormValidator::validate($request->post(), $rules, [
            'course_id' => 'Curso',
            'academic_period_id' => 'Período académico',
            'name' => 'Paralelo',
            'sort_order' => 'Orden',
            'is_active' => 'Activo',
        ]);
        $errors = [];
        if (!$this->catalog->findCourse((int) $data['course_id'])) {
            $errors['course_id'] = 'El curso no existe o está eliminado.';
        }
        if (!$this->catalog->findPeriod((int) $data['academic_period_id'])) {
            $errors['academic_period_id'] = 'El período académico no existe.';
        }
        if ($this->catalog->sectionExists((int) $data['course_id'], (int) $data['academic_period_id'], (string) $data['name'], $section ? (int) $section['id'] : null)) {
            $errors['name'] = 'Ya existe ese paralelo para el curso y período seleccionados.';
        }
        if ($errors !== []) {
            throw new ValidationException($errors, 'Revisa los campos marcados.');
        }
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        if ($section === null) {
            $data['is_active'] = array_key_exists('is_active', $data) ? (int) $data['is_active'] : 1;
        }
        return $data;
    }

    /**
     * @param array<string, mixed>|null $period
     * @return array<string, mixed>
     */
    private function validatedPeriod(Request $request, ?array $period): array
    {
        $rules = [
            'name' => 'required|max:50',
            'start_date' => 'required|date',
            'end_date' => 'required|date',
            'is_active' => 'bool',
        ];
        if ($period === null) {
            $rules['is_current'] = 'bool';
        }
        $data = FormValidator::validate($request->post(), $rules, [
            'name' => 'Nombre',
            'start_date' => 'Fecha de inicio',
            'end_date' => 'Fecha de fin',
            'is_current' => 'Vigente',
            'is_active' => 'Activo',
        ]);
        $errors = [];
        if ($data['end_date'] < $data['start_date']) {
            $errors['end_date'] = 'La fecha de fin debe ser posterior o igual a la de inicio.';
        }
        if ($this->catalog->periodNameExists((string) $data['name'], $period ? (int) $period['id'] : null)) {
            $errors['name'] = 'Ya existe un período con ese nombre.';
        }
        if ($errors !== []) {
            throw new ValidationException($errors, 'Revisa los campos marcados.');
        }
        return $data;
    }
}
