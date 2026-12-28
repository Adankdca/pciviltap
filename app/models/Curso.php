<?php
/**
 * CURSOS Y EVALUACIONES
 *  - Personal con permiso "Administra cursos": cursos, módulos (máx. 2), guía de estudio,
 *    preguntas de opción múltiple con su respuesta correcta, resultados y certificados.
 *  - Cursantes (público): registro, inscripción, examen por módulo (un intento vigente).
 * La calificación del curso es el promedio de los módulos que tienen preguntas;
 * aprueba quien llega a la calificación mínima del curso.
 */
class Curso
{
    public const MAX_MODULOS = 2;
    public const MAX_OPCIONES = 6;

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::conectar();
    }

    // ==================================================================
    //  Cursos
    // ==================================================================

    /** Todos los cursos con sus cifras (panel) */
    public function listar(): array
    {
        return $this->db->query(
            "SELECT c.*, u.nombre AS creo, u.correo AS creo_correo, d.siglas AS creo_dir,
                    (SELECT COUNT(*) FROM curso_modulos m WHERE m.curso_id = c.id) AS modulos,
                    (SELECT COUNT(*) FROM curso_preguntas p JOIN curso_modulos m ON m.id = p.modulo_id WHERE m.curso_id = c.id AND p.activo = 1) AS preguntas,
                    (SELECT COUNT(*) FROM curso_inscripciones i WHERE i.curso_id = c.id) AS inscritos,
                    (SELECT COUNT(*) FROM curso_inscripciones i WHERE i.curso_id = c.id AND i.estatus = 'concluido') AS concluidos,
                    (SELECT COUNT(*) FROM curso_inscripciones i WHERE i.curso_id = c.id AND i.aprobado = 1) AS aprobados
             FROM cursos c JOIN usuarios u ON u.id = c.creado_por LEFT JOIN direcciones d ON d.id = u.direccion_id
             ORDER BY c.activo DESC, c.creado_en DESC"
        )->fetchAll();
    }

    public function porId(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM cursos WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /** Alta o cambio del curso. Devuelve [id, errores] */
    public function guardar(array $d, int $uid, ?int $id = null): array
    {
        $nombre = trim(preg_replace('/\s+/u', ' ', (string) ($d['nombre'] ?? '')));
        $desc   = trim((string) ($d['descripcion'] ?? ''));
        $minima = (int) ($d['calificacion_minima'] ?? 80);
        $activo = !empty($d['activo']) ? 1 : 0;
        $e = [];
        if ($nombre === '' || mb_strlen($nombre) > 200) $e[] = 'Escribe el nombre del curso (máximo 200 caracteres).';
        if (mb_strlen($desc) > 5000) $e[] = 'La descripción es demasiado larga (máximo 5,000 caracteres).';
        if ($minima < 1 || $minima > 100) $e[] = 'La calificación mínima debe estar entre 1 y 100.';
        if ($e) return [null, $e];

        $p = [':n' => $nombre, ':d' => $desc ?: null, ':m' => $minima, ':a' => $activo];
        if ($id) {
            $this->db->prepare('UPDATE cursos SET nombre = :n, descripcion = :d, calificacion_minima = :m, activo = :a, actualizado_en = NOW() WHERE id = :id')
                     ->execute($p + [':id' => $id]);
            return [$id, []];
        }
        $this->db->prepare('INSERT INTO cursos (nombre, descripcion, calificacion_minima, activo, creado_por) VALUES (:n, :d, :m, :a, :u)')
                 ->execute($p + [':u' => $uid]);
        return [(int) $this->db->lastInsertId(), []];
    }

    /** Pone el archivo del curso; devuelve la ruta relativa del anterior (para borrarlo) */
    public function ponerArchivo(int $id, string $archivo, string $nombre, string $mime): ?string
    {
        $antes = $this->porId($id)['archivo'] ?? null;
        $this->db->prepare('UPDATE cursos SET archivo = :a, archivo_nombre = :n, archivo_mime = :m, actualizado_en = NOW() WHERE id = :id')
                 ->execute([':a' => $archivo, ':n' => $nombre, ':m' => $mime, ':id' => $id]);
        return $antes;
    }

    // ==================================================================
    //  Módulos (parte 1 y parte 2)
    // ==================================================================

    /** Módulos del curso indexados por número (1, 2), con cuántas preguntas activas tienen */
    public function modulos(int $cursoId): array
    {
        $stmt = $this->db->prepare(
            'SELECT m.*, (SELECT COUNT(*) FROM curso_preguntas p WHERE p.modulo_id = m.id AND p.activo = 1) AS preguntas
             FROM curso_modulos m WHERE m.curso_id = :c ORDER BY m.numero'
        );
        $stmt->execute([':c' => $cursoId]);
        $r = [];
        foreach ($stmt->fetchAll() as $m) $r[(int) $m['numero']] = $m;
        return $r;
    }

    public function modulo(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT m.*, c.nombre AS curso, c.id AS curso_id FROM curso_modulos m JOIN cursos c ON c.id = m.curso_id WHERE m.id = :id'
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /** Alta o cambio del módulo número 1 o 2. Devuelve [id, errores] */
    public function guardarModulo(int $cursoId, int $numero, array $d): array
    {
        $titulo = trim(preg_replace('/\s+/u', ' ', (string) ($d['titulo'] ?? '')));
        $desc = trim((string) ($d['descripcion'] ?? ''));
        if ($numero < 1 || $numero > self::MAX_MODULOS) return [null, ['El curso tiene como máximo ' . self::MAX_MODULOS . ' módulos.']];
        if ($titulo === '' || mb_strlen($titulo) > 200) return [null, ['Escribe el título del módulo (máximo 200 caracteres).']];
        $this->db->prepare(
            'INSERT INTO curso_modulos (curso_id, numero, titulo, descripcion) VALUES (:c, :n, :t, :d)
             ON DUPLICATE KEY UPDATE titulo = VALUES(titulo), descripcion = VALUES(descripcion)'
        )->execute([':c' => $cursoId, ':n' => $numero, ':t' => $titulo, ':d' => $desc ?: null]);
        $stmt = $this->db->prepare('SELECT id FROM curso_modulos WHERE curso_id = :c AND numero = :n');
        $stmt->execute([':c' => $cursoId, ':n' => $numero]);
        return [(int) $stmt->fetchColumn(), []];
    }

    public function ponerArchivoModulo(int $id, string $archivo, string $nombre, string $mime): ?string
    {
        $antes = $this->modulo($id)['archivo'] ?? null;
        $this->db->prepare('UPDATE curso_modulos SET archivo = :a, archivo_nombre = :n, archivo_mime = :m WHERE id = :id')
                 ->execute([':a' => $archivo, ':n' => $nombre, ':m' => $mime, ':id' => $id]);
        return $antes;
    }

    // ==================================================================
    //  Preguntas de opción múltiple
    // ==================================================================

    /** Preguntas activas del módulo, cada una con sus opciones */
    public function preguntas(int $moduloId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM curso_preguntas WHERE modulo_id = :m AND activo = 1 ORDER BY orden, id');
        $stmt->execute([':m' => $moduloId]);
        $preguntas = $stmt->fetchAll();
        if (!$preguntas) return [];
        $ids = implode(',', array_map('intval', array_column($preguntas, 'id')));
        $ops = [];
        foreach ($this->db->query("SELECT * FROM curso_opciones WHERE pregunta_id IN ($ids) ORDER BY orden, id")->fetchAll() as $o) {
            $ops[$o['pregunta_id']][] = $o;
        }
        foreach ($preguntas as &$p) $p['opciones'] = $ops[$p['id']] ?? [];
        return $preguntas;
    }

    /** Pregunta con sus opciones (para editarla) */
    public function pregunta(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM curso_preguntas WHERE id = :id AND activo = 1');
        $stmt->execute([':id' => $id]);
        $p = $stmt->fetch();
        if (!$p) return null;
        $stmt = $this->db->prepare('SELECT * FROM curso_opciones WHERE pregunta_id = :p ORDER BY orden, id');
        $stmt->execute([':p' => $id]);
        $p['opciones'] = $stmt->fetchAll();
        return $p;
    }

    /**
     * Alta o cambio de una pregunta: texto, de 2 a 6 opciones y el índice (0..n) de la correcta.
     * Las calificaciones ya registradas no cambian: cada respuesta guardó si fue correcta.
     */
    public function guardarPregunta(int $moduloId, string $texto, array $opciones, $correcta, ?int $id = null): array
    {
        $texto = trim(preg_replace('/\s+/u', ' ', $texto));
        $limpias = [];
        $indiceCorrecta = null;
        foreach (array_values($opciones) as $i => $o) {
            $o = trim(preg_replace('/\s+/u', ' ', (string) $o));
            if ($o === '') continue;
            if ((string) $correcta === (string) $i) $indiceCorrecta = count($limpias);
            $limpias[] = mb_substr($o, 0, 300);
        }
        $e = [];
        if ($texto === '' || mb_strlen($texto) > 500) $e[] = 'Escribe la pregunta (máximo 500 caracteres).';
        if (count($limpias) < 2 || count($limpias) > self::MAX_OPCIONES) $e[] = 'La pregunta debe tener de 2 a ' . self::MAX_OPCIONES . ' opciones.';
        if (count(array_unique(array_map('mb_strtolower', $limpias))) !== count($limpias)) $e[] = 'Hay opciones repetidas.';
        if ($indiceCorrecta === null) $e[] = 'Marca cuál es la respuesta correcta.';
        if ($e) return $e;

        $this->db->beginTransaction();
        try {
            if ($id) {
                $this->db->prepare('UPDATE curso_preguntas SET texto = :t WHERE id = :id AND modulo_id = :m')
                         ->execute([':t' => $texto, ':id' => $id, ':m' => $moduloId]);
                $this->db->prepare('DELETE FROM curso_opciones WHERE pregunta_id = :p')->execute([':p' => $id]);
            } else {
                $stmt = $this->db->prepare('SELECT COALESCE(MAX(orden), 0) + 1 FROM curso_preguntas WHERE modulo_id = :m');
                $stmt->execute([':m' => $moduloId]);
                $this->db->prepare('INSERT INTO curso_preguntas (modulo_id, texto, orden) VALUES (:m, :t, :o)')
                         ->execute([':m' => $moduloId, ':t' => $texto, ':o' => (int) $stmt->fetchColumn()]);
                $id = (int) $this->db->lastInsertId();
            }
            $ins = $this->db->prepare('INSERT INTO curso_opciones (pregunta_id, texto, correcta, orden) VALUES (:p, :t, :c, :o)');
            foreach ($limpias as $i => $o) {
                $ins->execute([':p' => $id, ':t' => $o, ':c' => $i === $indiceCorrecta ? 1 : 0, ':o' => $i + 1]);
            }
            $this->db->commit();
        } catch (Throwable $ex) {
            $this->db->rollBack();
            throw $ex;
        }
        return [];
    }

    /** Quita una pregunta: si ya alguien la contestó se desactiva (para conservar su historial) */
    public function quitarPregunta(int $id): void
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM curso_respuestas WHERE pregunta_id = :p');
        $stmt->execute([':p' => $id]);
        if ((int) $stmt->fetchColumn()) {
            $this->db->prepare('UPDATE curso_preguntas SET activo = 0 WHERE id = :id')->execute([':id' => $id]);
        } else {
            $this->db->prepare('DELETE FROM curso_preguntas WHERE id = :id')->execute([':id' => $id]);
        }
    }

    // ==================================================================
    //  Participantes, resultados y certificados (panel)
    // ==================================================================

    /** Inscripciones del curso con la calificación vigente de cada módulo */
    public function participantes(int $cursoId): array
    {
        $stmt = $this->db->prepare(
            "SELECT i.*, ca.nombre, ca.correo, ca.telefono, ca.institucion,
                    (SELECT t.calificacion FROM curso_intentos t JOIN curso_modulos m ON m.id = t.modulo_id
                     WHERE t.inscripcion_id = i.id AND t.vigente = 1 AND m.numero = 1 LIMIT 1) AS mod1,
                    (SELECT t.calificacion FROM curso_intentos t JOIN curso_modulos m ON m.id = t.modulo_id
                     WHERE t.inscripcion_id = i.id AND t.vigente = 1 AND m.numero = 2 LIMIT 1) AS mod2,
                    (SELECT COUNT(*) FROM curso_intentos t WHERE t.inscripcion_id = i.id AND t.vigente = 0) AS intentos_previos
             FROM curso_inscripciones i JOIN cursantes ca ON ca.id = i.cursante_id
             WHERE i.curso_id = :c ORDER BY i.estatus = 'concluido' DESC, i.concluido_en DESC, i.inscrito_en DESC"
        );
        $stmt->execute([':c' => $cursoId]);
        return $stmt->fetchAll();
    }

    /** Inscripción con los datos del cursante y del curso */
    public function inscripcion(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT i.*, ca.nombre, ca.correo, ca.telefono, ca.curp, ca.institucion, ca.municipio,
                    c.nombre AS curso, c.calificacion_minima
             FROM curso_inscripciones i
             JOIN cursantes ca ON ca.id = i.cursante_id
             JOIN cursos c ON c.id = i.curso_id
             WHERE i.id = :id'
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /** Exámenes presentados (vigentes y anteriores) con cada respuesta */
    public function intentos(int $inscripcionId): array
    {
        $stmt = $this->db->prepare(
            'SELECT t.*, m.numero, m.titulo FROM curso_intentos t JOIN curso_modulos m ON m.id = t.modulo_id
             WHERE t.inscripcion_id = :i ORDER BY t.vigente DESC, m.numero, t.terminado_en DESC'
        );
        $stmt->execute([':i' => $inscripcionId]);
        $intentos = $stmt->fetchAll();
        $det = $this->db->prepare(
            'SELECT r.correcta, p.texto AS pregunta, o.texto AS respuesta,
                    (SELECT oc.texto FROM curso_opciones oc WHERE oc.pregunta_id = p.id AND oc.correcta = 1 LIMIT 1) AS correcta_texto
             FROM curso_respuestas r JOIN curso_preguntas p ON p.id = r.pregunta_id
             LEFT JOIN curso_opciones o ON o.id = r.opcion_id
             WHERE r.intento_id = :t ORDER BY r.id'
        );
        foreach ($intentos as &$t) {
            $det->execute([':t' => $t['id']]);
            $t['respuestas'] = $det->fetchAll();
        }
        return $intentos;
    }

    /** Nueva oportunidad: los exámenes presentados quedan como anteriores y el curso vuelve a "en curso" */
    public function habilitarIntento(int $inscripcionId): void
    {
        $this->db->beginTransaction();
        $this->db->prepare('UPDATE curso_intentos SET vigente = 0 WHERE inscripcion_id = :i')->execute([':i' => $inscripcionId]);
        $this->db->prepare(
            "UPDATE curso_inscripciones SET estatus = 'en_curso', calificacion = NULL, aprobado = NULL, concluido_en = NULL WHERE id = :i"
        )->execute([':i' => $inscripcionId]);
        $this->db->commit();
    }

    public function ponerCertificado(int $inscripcionId, string $archivo, string $nombre, int $uid): ?string
    {
        $antes = $this->inscripcion($inscripcionId)['certificado'] ?? null;
        $this->db->prepare(
            'UPDATE curso_inscripciones SET certificado = :a, certificado_nombre = :n, certificado_subido_por = :u, certificado_subido_en = NOW() WHERE id = :id'
        )->execute([':a' => $archivo, ':n' => $nombre, ':u' => $uid, ':id' => $inscripcionId]);
        return $antes;
    }

    public function marcarResultadoEnviado(int $inscripcionId): void
    {
        $this->db->prepare('UPDATE curso_inscripciones SET resultado_enviado_en = NOW() WHERE id = :id')->execute([':id' => $inscripcionId]);
    }

    // ==================================================================
    //  Portal: catálogo y cursantes
    // ==================================================================

    /** Cursos activos que ya tienen al menos un módulo con preguntas */
    public function cursosPublicos(): array
    {
        return $this->db->query(
            "SELECT c.*,
                    (SELECT COUNT(*) FROM curso_modulos m WHERE m.curso_id = c.id
                       AND EXISTS (SELECT 1 FROM curso_preguntas p WHERE p.modulo_id = m.id AND p.activo = 1)) AS modulos,
                    (SELECT COUNT(*) FROM curso_preguntas p JOIN curso_modulos m ON m.id = p.modulo_id WHERE m.curso_id = c.id AND p.activo = 1) AS preguntas
             FROM cursos c WHERE c.activo = 1
             HAVING modulos > 0 ORDER BY c.creado_en DESC"
        )->fetchAll();
    }

    public function cursantePorCorreo(string $correo): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM cursantes WHERE correo = :c');
        $stmt->execute([':c' => strtolower(trim($correo))]);
        return $stmt->fetch() ?: null;
    }

    public function cursante(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM cursantes WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /** Registro de un cursante. Devuelve [id, errores]; $hash = contraseña generada, ya cifrada */
    public function registrarCursante(array $d, string $hash): array
    {
        $v = fn($k, $max) => mb_substr(trim(preg_replace('/\s+/u', ' ', (string) ($d[$k] ?? ''))), 0, $max);
        $nombre = $v('nombre', 150);
        $correo = strtolower($v('correo', 150));
        $curp = strtoupper($v('curp', 18));
        $tel = preg_replace('/[^\d+]/', '', (string) ($d['telefono'] ?? ''));
        $e = [];
        if (mb_strlen($nombre) < 5) $e[] = 'Escribe tu nombre completo, como debe aparecer en tu constancia.';
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) $e[] = 'Escribe un correo válido: ahí recibirás tu usuario y contraseña.';
        if ($curp !== '' && !preg_match('/^[A-Z]{4}\d{6}[HM][A-Z]{5}[A-Z0-9]\d$/', $curp)) $e[] = 'La CURP no tiene un formato válido (18 caracteres).';
        if ($tel !== '' && (strlen($tel) < 10 || strlen($tel) > 15)) $e[] = 'El teléfono debe tener 10 dígitos.';
        if (!$e && $this->cursantePorCorreo($correo)) $e[] = 'Ya existe una cuenta con ese correo. Inicia sesión o recupera tu contraseña.';
        if ($e) return [null, $e];
        $this->db->prepare(
            'INSERT INTO cursantes (nombre, curp, correo, telefono, institucion, municipio, password)
             VALUES (:n, :cu, :c, :t, :i, :m, :p)'
        )->execute([':n' => $nombre, ':cu' => $curp ?: null, ':c' => $correo, ':t' => $tel ?: null,
                    ':i' => $v('institucion', 200) ?: null, ':m' => $v('municipio', 100) ?: null, ':p' => $hash]);
        return [(int) $this->db->lastInsertId(), []];
    }

    public function cambiarPasswordCursante(int $id, string $hash): void
    {
        $this->db->prepare('UPDATE cursantes SET password = :p WHERE id = :id')->execute([':p' => $hash, ':id' => $id]);
    }

    public function registrarAccesoCursante(int $id): void
    {
        $this->db->prepare('UPDATE cursantes SET ultimo_acceso = NOW() WHERE id = :id')->execute([':id' => $id]);
    }

    /** Inscribe al cursante (si ya estaba, devuelve su inscripción) */
    public function inscribir(int $cursoId, int $cursanteId): int
    {
        $this->db->prepare('INSERT IGNORE INTO curso_inscripciones (curso_id, cursante_id) VALUES (:c, :u)')
                 ->execute([':c' => $cursoId, ':u' => $cursanteId]);
        return (int) $this->inscripcionDe($cursoId, $cursanteId)['id'];
    }

    public function inscripcionDe(int $cursoId, int $cursanteId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM curso_inscripciones WHERE curso_id = :c AND cursante_id = :u');
        $stmt->execute([':c' => $cursoId, ':u' => $cursanteId]);
        return $stmt->fetch() ?: null;
    }

    /** Cursos del cursante con su avance */
    public function misCursos(int $cursanteId): array
    {
        $stmt = $this->db->prepare(
            "SELECT i.*, c.nombre AS curso, c.calificacion_minima, c.activo AS curso_activo,
                    (SELECT COUNT(*) FROM curso_modulos m WHERE m.curso_id = c.id
                       AND EXISTS (SELECT 1 FROM curso_preguntas p WHERE p.modulo_id = m.id AND p.activo = 1)) AS modulos,
                    (SELECT COUNT(*) FROM curso_intentos t WHERE t.inscripcion_id = i.id AND t.vigente = 1) AS presentados
             FROM curso_inscripciones i JOIN cursos c ON c.id = i.curso_id
             WHERE i.cursante_id = :u ORDER BY i.inscrito_en DESC"
        );
        $stmt->execute([':u' => $cursanteId]);
        return $stmt->fetchAll();
    }

    /** Examen vigente del módulo (null si aún no lo presenta) */
    public function intentoVigente(int $inscripcionId, int $moduloId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM curso_intentos WHERE inscripcion_id = :i AND modulo_id = :m AND vigente = 1');
        $stmt->execute([':i' => $inscripcionId, ':m' => $moduloId]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Califica el examen de un módulo. $respuestas = [pregunta_id => opcion_id].
     * Una sola vez: si ya hay un examen vigente devuelve null. Si con este examen se completan
     * todos los módulos, concluye el curso (promedio y aprobado). Devuelve ['intento' => …, 'concluyo' => bool].
     */
    public function calificar(array $insc, array $modulo, array $respuestas): ?array
    {
        $preguntas = $this->preguntas((int) $modulo['id']);
        if (!$preguntas) return null;

        $this->db->beginTransaction();
        try {
            // bloquea la inscripción: evita que dos envíos simultáneos cuenten doble
            $this->db->prepare('SELECT id FROM curso_inscripciones WHERE id = :i FOR UPDATE')->execute([':i' => $insc['id']]);
            if ($this->intentoVigente((int) $insc['id'], (int) $modulo['id'])) {
                $this->db->rollBack();
                return null;
            }
            $aciertos = 0;
            $filas = [];
            foreach ($preguntas as $p) {
                $elegida = (int) ($respuestas[$p['id']] ?? 0);
                $valida = null;
                $ok = 0;
                foreach ($p['opciones'] as $o) {
                    if ((int) $o['id'] === $elegida) { $valida = $elegida; $ok = (int) $o['correcta']; }
                }
                $aciertos += $ok;
                $filas[] = [$p['id'], $valida, $ok];
            }
            $total = count($preguntas);
            $calif = round($aciertos * 100 / $total, 2);
            $this->db->prepare(
                'INSERT INTO curso_intentos (inscripcion_id, modulo_id, aciertos, total, calificacion) VALUES (:i, :m, :a, :t, :c)'
            )->execute([':i' => $insc['id'], ':m' => $modulo['id'], ':a' => $aciertos, ':t' => $total, ':c' => $calif]);
            $intentoId = (int) $this->db->lastInsertId();
            $ins = $this->db->prepare('INSERT INTO curso_respuestas (intento_id, pregunta_id, opcion_id, correcta) VALUES (:t, :p, :o, :c)');
            foreach ($filas as [$pid, $oid, $ok]) {
                $ins->execute([':t' => $intentoId, ':p' => $pid, ':o' => $oid, ':c' => $ok]);
            }

            // ¿Ya presentó todos los módulos con preguntas?
            $stmt = $this->db->prepare(
                'SELECT COUNT(*) AS modulos,
                        SUM(EXISTS (SELECT 1 FROM curso_intentos t WHERE t.inscripcion_id = :i AND t.modulo_id = m.id AND t.vigente = 1)) AS hechos,
                        AVG((SELECT t.calificacion FROM curso_intentos t WHERE t.inscripcion_id = :i2 AND t.modulo_id = m.id AND t.vigente = 1)) AS promedio
                 FROM curso_modulos m
                 WHERE m.curso_id = :c AND EXISTS (SELECT 1 FROM curso_preguntas p WHERE p.modulo_id = m.id AND p.activo = 1)'
            );
            $stmt->execute([':i' => $insc['id'], ':i2' => $insc['id'], ':c' => $insc['curso_id']]);
            $avance = $stmt->fetch();
            $concluyo = (int) $avance['hechos'] >= (int) $avance['modulos'];
            if ($concluyo) {
                $curso = $this->porId((int) $insc['curso_id']);
                $final = round((float) $avance['promedio'], 2);
                $this->db->prepare(
                    "UPDATE curso_inscripciones SET estatus = 'concluido', calificacion = :c, aprobado = :a, concluido_en = NOW() WHERE id = :i"
                )->execute([':c' => $final, ':a' => $final >= (int) $curso['calificacion_minima'] ? 1 : 0, ':i' => $insc['id']]);
            }
            $this->db->commit();
        } catch (Throwable $ex) {
            $this->db->rollBack();
            throw $ex;
        }
        return ['intento' => ['aciertos' => $aciertos, 'total' => $total, 'calificacion' => $calif], 'concluyo' => $concluyo];
    }
}
