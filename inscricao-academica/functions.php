<?php
require_once __DIR__ . '/config.php';

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

function hash_password(string $password): string
{
    return hash('sha256', $password);
}

function verify_password(string $password, string $hash): bool
{
    return hash('sha256', $password) === $hash;
}

function get_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function get_role_id(PDO $pdo, string $roleName): ?int
{
    $stmt = $pdo->prepare('SELECT id FROM perfis WHERE nome = ? LIMIT 1');
    $stmt->execute([$roleName]);
    $id = $stmt->fetchColumn();
    return $id !== false ? (int) $id : null;
}

function require_role(string $role, string $redirect): void
{
    $user = get_user();
    if (!$user || $user['role'] !== $role) {
        redirect($redirect);
    }
}

define('UPLOADS_DIR', __DIR__ . '/uploads');

function ensure_uploads_dir(): void
{
    if (!is_dir(UPLOADS_DIR)) {
        mkdir(UPLOADS_DIR, 0755, true);
    }
}

function sanitize_filename(string $filename): string
{
    return preg_replace('/[^A-Za-z0-9._-]+/', '_', basename($filename));
}

function save_uploaded_file(array $file, string $subdir, array $allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png']): ?string
{
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, $allowedExtensions, true)) {
        return null;
    }

    if ($file['size'] > 4 * 1024 * 1024) {
        return null;
    }

    ensure_uploads_dir();
    $uploadDir = UPLOADS_DIR . '/' . trim($subdir, '/');
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $safeName = time() . '_' . sanitize_filename($file['name']);
    $targetPath = $uploadDir . '/' . $safeName;
    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        return null;
    }

    return 'uploads/' . trim($subdir, '/') . '/' . $safeName;
}

function delete_uploaded_file(string $relativePath): void
{
    $path = __DIR__ . '/' . ltrim($relativePath, '/');
    if (is_file($path)) {
        @unlink($path);
    }
}

function get_lookup_id(PDO $pdo, string $table, string $name): ?int
{
    $tableMap = [
        'status_pagamento' => 'status_pagamento',
        'status_inscricao' => 'status_inscricao',
        'resultado_exame' => 'resultado_exame',
    ];

    if (!isset($tableMap[$table])) {
        return null;
    }

    $stmt = $pdo->prepare("SELECT id FROM {$tableMap[$table]} WHERE nome = ? LIMIT 1");
    $stmt->execute([$name]);
    $id = $stmt->fetchColumn();
    return $id ? (int) $id : null;
}

function ensure_status_inscricao(PDO $pdo, array $statuses): void
{
    $stmt = $pdo->prepare('INSERT IGNORE INTO status_inscricao (nome) VALUES (?)');
    foreach ($statuses as $status) {
        $stmt->execute([$status]);
    }
}

function column_exists(PDO $pdo, string $table, string $column): bool
{
    $stmt = $pdo->prepare('SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ? LIMIT 1');
    $stmt->execute([$table, $column]);
    return $stmt->fetchColumn() !== false;
}

function get_candidate_inscription(PDO $pdo, int $userId): ?array
{
    if (column_exists($pdo, 'inscricoes', 'exame_id')) {
        $stmt = $pdo->prepare(
            'SELECT i.*, i.criado_em AS created_at, i.atualizado_em AS updated_at, c.nome AS course_name, c.preco AS course_price, ps.nome AS payment_status, a.nome AS application_status, er.nome AS exam_result,
             COALESCE(e.data_exame, i.data_exame) AS data_exame,
             COALESCE(e.hora_exame, i.hora_exame) AS hora_exame,
             COALESCE(e.modalidade, i.modalidade) AS modalidade,
             COALESCE(e.turma, i.turma) AS turma,
             e.id AS exame_id
             FROM inscricoes i
             JOIN cursos c ON i.curso_id = c.id
             JOIN status_pagamento ps ON i.status_pagamento_id = ps.id
             JOIN status_inscricao a ON i.status_inscricao_id = a.id
             JOIN resultado_exame er ON i.resultado_exame_id = er.id
             LEFT JOIN exames e ON i.exame_id = e.id
             WHERE i.usuario_id = ?
             ORDER BY i.criado_em DESC
             LIMIT 1'
        );
    } else {
        $stmt = $pdo->prepare(
            'SELECT i.*, i.criado_em AS created_at, i.atualizado_em AS updated_at, c.nome AS course_name, c.preco AS course_price, ps.nome AS payment_status, a.nome AS application_status, er.nome AS exam_result,
             i.data_exame AS data_exame,
             i.hora_exame AS hora_exame,
             i.modalidade AS modalidade,
             i.turma AS turma,
             NULL AS exame_id
             FROM inscricoes i
             JOIN cursos c ON i.curso_id = c.id
             JOIN status_pagamento ps ON i.status_pagamento_id = ps.id
             JOIN status_inscricao a ON i.status_inscricao_id = a.id
             JOIN resultado_exame er ON i.resultado_exame_id = er.id
             WHERE i.usuario_id = ?
             ORDER BY i.criado_em DESC
             LIMIT 1'
        );
    }

    $stmt->execute([$userId]);
    $record = $stmt->fetch(PDO::FETCH_ASSOC);
    return $record ?: null;
}

function update_inscription_application_status(PDO $pdo, int $inscriptionId, string $status): bool
{
    $statusId = get_lookup_id($pdo, 'status_inscricao', $status);
    if (!$statusId) {
        return false;
    }
    $stmt = $pdo->prepare('UPDATE inscricoes SET status_inscricao_id = ? WHERE id = ?');
    $stmt->execute([$statusId, $inscriptionId]);
    return true;
}

function update_inscription_exam_schedule(PDO $pdo, int $inscriptionId, string $date, string $time, string $modalidade, string $turma): bool
{
    ensure_status_inscricao($pdo, ['Marcado para exame', 'Exame feito', 'Aprovado', 'Reprovado']);
    $statusId = get_lookup_id($pdo, 'status_inscricao', 'Marcado para exame');
    $resultadoId = get_lookup_id($pdo, 'resultado_exame', 'Pendente');
    if (!$statusId || !$resultadoId) {
        return false;
    }

    try {
        $stmt = $pdo->prepare('UPDATE inscricoes SET data_exame = ?, hora_exame = ?, modalidade = ?, turma = ?, status_inscricao_id = ?, resultado_exame_id = ? WHERE id = ?');
        $stmt->execute([$date, $time, $modalidade, $turma, $statusId, $resultadoId, $inscriptionId]);
        return true;
    } catch (PDOException $e) {
        return false;
    }
}

function schedule_exams_for_candidates(PDO $pdo, array $inscriptionIds, int $examId): int
{
    return associate_exam_with_candidates($pdo, $inscriptionIds, $examId);
}

function fetch_courses(PDO $pdo): array
{
    $stmt = $pdo->query('SELECT id, codigo, nome AS name, preco AS price FROM cursos ORDER BY nome');
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function generate_exam_turma(PDO $pdo, int $courseId): string
{
    $stmt = $pdo->prepare('SELECT codigo FROM cursos WHERE id = ? LIMIT 1');
    $stmt->execute([$courseId]);
    $courseCode = $stmt->fetchColumn();
    $courseCode = $courseCode ? strtoupper(substr(preg_replace('/[^A-Z0-9]+/', '', $courseCode), 0, 3)) : 'CUR';

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM exames WHERE curso_id = ?');
    $stmt->execute([$courseId]);
    $count = (int) $stmt->fetchColumn();

    $letter = chr(ord('A') + min($count, 25));
    return sprintf('%s-%s12', $courseCode, $letter);
}

function fetch_exams(PDO $pdo): array
{
    $stmt = $pdo->query(
        'SELECT e.id, e.curso_id, c.nome AS course_name, e.data_exame, e.hora_exame, e.modalidade, e.turma
         FROM exames e
         JOIN cursos c ON e.curso_id = c.id
         ORDER BY e.data_exame DESC, e.hora_exame DESC'
    );
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function associate_exam_with_candidates(PDO $pdo, array $inscriptionIds, int $examId): int
{
    $stmt = $pdo->prepare('SELECT curso_id, data_exame, hora_exame, modalidade, turma FROM exames WHERE id = ? LIMIT 1');
    $stmt->execute([$examId]);
    $exam = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$exam) {
        return 0;
    }

    $statusId = get_lookup_id($pdo, 'status_inscricao', 'Marcado para exame');
    $resultadoId = get_lookup_id($pdo, 'resultado_exame', 'Pendente');
    if (!$statusId || !$resultadoId) {
        return 0;
    }

    $hasExameId = column_exists($pdo, 'inscricoes', 'exame_id');
    if ($hasExameId) {
        $stmt = $pdo->prepare(
            'UPDATE inscricoes
             SET exame_id = ?, status_inscricao_id = ?, resultado_exame_id = ?, data_exame = ?, hora_exame = ?, modalidade = ?, turma = ?
             WHERE id = ? AND curso_id = ?'
        );
    } else {
        $stmt = $pdo->prepare(
            'UPDATE inscricoes
             SET status_inscricao_id = ?, resultado_exame_id = ?, data_exame = ?, hora_exame = ?, modalidade = ?, turma = ?
             WHERE id = ? AND curso_id = ?'
        );
    }

    $count = 0;
    foreach ($inscriptionIds as $inscriptionId) {
        if ($inscriptionId <= 0) {
            continue;
        }

        $params = [];
        if ($hasExameId) {
            $params = [
                $examId,
                $statusId,
                $resultadoId,
                $exam['data_exame'],
                $exam['hora_exame'],
                $exam['modalidade'],
                $exam['turma'],
                $inscriptionId,
                $exam['curso_id'],
            ];
        } else {
            $params = [
                $statusId,
                $resultadoId,
                $exam['data_exame'],
                $exam['hora_exame'],
                $exam['modalidade'],
                $exam['turma'],
                $inscriptionId,
                $exam['curso_id'],
            ];
        }

        try {
            $stmt->execute($params);
            if ($stmt->rowCount() > 0) {
                $count++;
            }
        } catch (PDOException $e) {
            return 0;
        }
    }
    return $count;
}

function get_admin_counts(PDO $pdo): array
{
    return [
        'total_inscriptions' => (int) $pdo->query('SELECT COUNT(*) FROM inscricoes')->fetchColumn(),
        'pending' => (int) $pdo->query('SELECT COUNT(*) FROM inscricoes i JOIN status_pagamento ps ON i.status_pagamento_id = ps.id WHERE ps.nome = \'Pendente\'')->fetchColumn(),
        'approved' => (int) $pdo->query('SELECT COUNT(*) FROM inscricoes i JOIN status_inscricao a ON i.status_inscricao_id = a.id WHERE a.nome = \'Aprovado\'')->fetchColumn(),
        'courses' => (int) $pdo->query('SELECT COUNT(*) FROM cursos')->fetchColumn(),
        'exams' => (int) $pdo->query('SELECT COUNT(*) FROM exames')->fetchColumn(),
        'exam_approved' => (int) $pdo->query('SELECT COUNT(*) FROM inscricoes i JOIN resultado_exame er ON i.resultado_exame_id = er.id WHERE er.nome = \'Aprovado\'')->fetchColumn(),
    ];
}

function fetch_inscriptions_with_users(PDO $pdo): array
{
    $stmt = $pdo->query(
        'SELECT i.*, u.nome AS candidate_name, u.email AS candidate_email, c.nome AS course_name, ps.nome AS payment_status, a.nome AS application_status, er.nome AS exam_result, i.data_exame, i.hora_exame, i.modalidade, i.turma
         FROM inscricoes i
         JOIN usuarios u ON i.usuario_id = u.id
         JOIN cursos c ON i.curso_id = c.id
         JOIN status_pagamento ps ON i.status_pagamento_id = ps.id
         JOIN status_inscricao a ON i.status_inscricao_id = a.id
         JOIN resultado_exame er ON i.resultado_exame_id = er.id
         ORDER BY i.criado_em DESC'
    );
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function update_inscription_exam_result(PDO $pdo, int $inscriptionId, string $examResult): void
{
    ensure_status_inscricao($pdo, ['Marcado para exame', 'Exame feito', 'Aprovado', 'Reprovado']);
    $examResultId = get_lookup_id($pdo, 'resultado_exame', $examResult);
    if (!$examResultId) {
        return;
    }

    if ($examResult === 'Pendente') {
        $statusName = 'Marcado para exame';
    } elseif ($examResult === 'Aprovado') {
        $statusName = 'Aprovado';
    } elseif ($examResult === 'Reprovado') {
        $statusName = 'Reprovado';
    } else {
        $statusName = 'Exame feito';
    }

    $statusId = get_lookup_id($pdo, 'status_inscricao', $statusName);
    if (!$statusId) {
        return;
    }

    $stmt = $pdo->prepare('UPDATE inscricoes SET resultado_exame_id = ?, status_inscricao_id = ? WHERE id = ?');
    $stmt->execute([$examResultId, $statusId, $inscriptionId]);
}

function record_inscription_payment_audit(PDO $pdo, int $inscriptionId, int $oldStatusId, int $newStatusId): void
{
    $user = get_user();
    $stmt = $pdo->prepare(
        'INSERT INTO auditoria (tabela, registro_id, acao, usuario_id, dados_antes, dados_depois, ip)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        'inscricoes',
        $inscriptionId,
        'UPDATE',
        $user['id'] ?? null,
        json_encode(['status_pagamento_id' => $oldStatusId], JSON_UNESCAPED_UNICODE),
        json_encode(['status_pagamento_id' => $newStatusId], JSON_UNESCAPED_UNICODE),
        $_SERVER['REMOTE_ADDR'] ?? null,
    ]);
}

function update_inscription_payment_status(PDO $pdo, int $inscriptionId, string $paymentStatus): bool
{
    $paymentStatusId = get_lookup_id($pdo, 'status_pagamento', $paymentStatus);
    if (!$paymentStatusId) {
        return false;
    }

    $stmt = $pdo->prepare('SELECT status_pagamento_id FROM inscricoes WHERE id = ? LIMIT 1');
    $stmt->execute([$inscriptionId]);
    $oldStatusId = (int) $stmt->fetchColumn();

    if ($oldStatusId === $paymentStatusId) {
        return true;
    }

    $stmt = $pdo->prepare('UPDATE inscricoes SET status_pagamento_id = ? WHERE id = ?');
    $stmt->execute([$paymentStatusId, $inscriptionId]);

    if ($stmt->rowCount() > 0) {
        record_inscription_payment_audit($pdo, $inscriptionId, $oldStatusId, $paymentStatusId);
    }

    return true;
}

function record_payment_reference(PDO $pdo, int $inscriptionId, string $reference, float $amount = 0.0): bool
{
    $paymentStatusId = get_lookup_id($pdo, 'status_pagamento', 'Pago');
    if (!$paymentStatusId) {
        return false;
    }

    $stmt = $pdo->prepare('SELECT status_pagamento_id FROM inscricoes WHERE id = ?');
    $stmt->execute([$inscriptionId]);
    $currentStatusId = $stmt->fetchColumn();
    if ($currentStatusId === $paymentStatusId) {
        return false;
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare('INSERT INTO pagamentos (inscricao_id, referencia, valor, status_pagamento_id, pago_em) VALUES (?, ?, ?, ?, NOW())');
        $stmt->execute([$inscriptionId, $reference, $amount, $paymentStatusId]);

        $updated = update_inscription_payment_status($pdo, $inscriptionId, 'Pago');
        if (!$updated) {
            $pdo->rollBack();
            return false;
        }

        $pdo->commit();
        return true;
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return false;
    }
}

function create_password_reset_request(PDO $pdo, int $userId): string
{
    $token = bin2hex(random_bytes(16));
    $stmt = $pdo->prepare('INSERT INTO redefinicoes_senha (usuario_id, token_hash, expira_em, usado, criado_em) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 2 HOUR), 0, NOW())');
    $stmt->execute([$userId, $token]);
    return $token;
}

function get_password_reset_request(PDO $pdo, string $token): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM redefinicoes_senha WHERE token_hash = ? AND usado = 0 AND expira_em >= NOW() LIMIT 1');
    $stmt->execute([$token]);
    $request = $stmt->fetch(PDO::FETCH_ASSOC);
    return $request ?: null;
}

function mark_password_reset_used(PDO $pdo, int $requestId): void
{
    $stmt = $pdo->prepare('UPDATE redefinicoes_senha SET usado = 1 WHERE id = ?');
    $stmt->execute([$requestId]);
}

function render_flash(): void
{
    if (!empty($_SESSION['flash'])) {
        echo '<div class="rounded-[20px] bg-emerald-50 border border-emerald-100 p-4 text-sm text-emerald-900 shadow-soft mb-6">' . htmlspecialchars($_SESSION['flash']) . '</div>';
        unset($_SESSION['flash']);
    }
}

function set_flash(string $message): void
{
    $_SESSION['flash'] = $message;
}
