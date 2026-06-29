<?php
function processarComissoesIndicacao(PDO $pdo, string $paymentExternalId): void {
    try {
        $pdo->beginTransaction();

        $st = $pdo->prepare("SELECT external_id, user_id, amount, status FROM payments WHERE external_id=? LIMIT 1 FOR UPDATE");
        $st->execute([$paymentExternalId]);
        $pagamento = $st->fetch(PDO::FETCH_ASSOC);

        if (!$pagamento) {
            $pdo->commit();
            return;
        }

        $status = strtoupper((string)($pagamento['status'] ?? ''));
        if (!in_array($status, ['COMPLETO','PAID','APPROVED','CONFIRMED','SUCCESS','PAGO'], true)) {
            $pdo->commit();
            return;
        }

        $indicadoId = (int)$pagamento['user_id'];
        $valorDeposito = (float)$pagamento['amount'];

        $stUser = $pdo->prepare("SELECT id, indicado_por_id FROM usuarios WHERE id=? LIMIT 1");
        $stUser->execute([$indicadoId]);
        $indicado = $stUser->fetch(PDO::FETCH_ASSOC);
        if (!$indicado || empty($indicado['indicado_por_id'])) {
            $pdo->commit();
            return;
        }

        $n1Id = (int)$indicado['indicado_por_id'];
        $stN1 = $pdo->prepare("SELECT id, indicado_por_id, indicacao_n1_percent FROM usuarios WHERE id=? LIMIT 1");
        $stN1->execute([$n1Id]);
        $n1 = $stN1->fetch(PDO::FETCH_ASSOC);

        if ($n1) {
            $pctN1 = (float)($n1['indicacao_n1_percent'] ?? 0);
            $valN1 = round(($valorDeposito * $pctN1) / 100, 2);
            if ($valN1 > 0) {
                $ck = $pdo->prepare("SELECT id FROM indicacao_comissoes WHERE payment_external_id=? AND beneficiario_id=? AND nivel=1 LIMIT 1");
                $ck->execute([$paymentExternalId, $n1Id]);
                if (!$ck->fetchColumn()) {
                    $pdo->prepare("UPDATE usuarios SET saldo = saldo + ? WHERE id=?")->execute([$valN1, $n1Id]);
                    $pdo->prepare("INSERT INTO indicacao_comissoes (beneficiario_id, indicado_id, nivel, payment_external_id, valor_deposito, percentual, valor_comissao, status) VALUES (?, ?, 1, ?, ?, ?, ?, 'aprovado')")
                        ->execute([$n1Id, $indicadoId, $paymentExternalId, $valorDeposito, $pctN1, $valN1]);
                }
            }

            if (!empty($n1['indicado_por_id'])) {
                $n2Id = (int)$n1['indicado_por_id'];
                $stN2 = $pdo->prepare("SELECT id, indicacao_n2_percent FROM usuarios WHERE id=? LIMIT 1");
                $stN2->execute([$n2Id]);
                $n2 = $stN2->fetch(PDO::FETCH_ASSOC);
                if ($n2) {
                    $pctN2 = (float)($n2['indicacao_n2_percent'] ?? 0);
                    $valN2 = round(($valorDeposito * $pctN2) / 100, 2);
                    if ($valN2 > 0) {
                        $ck = $pdo->prepare("SELECT id FROM indicacao_comissoes WHERE payment_external_id=? AND beneficiario_id=? AND nivel=2 LIMIT 1");
                        $ck->execute([$paymentExternalId, $n2Id]);
                        if (!$ck->fetchColumn()) {
                            $pdo->prepare("UPDATE usuarios SET saldo = saldo + ? WHERE id=?")->execute([$valN2, $n2Id]);
                            $pdo->prepare("INSERT INTO indicacao_comissoes (beneficiario_id, indicado_id, nivel, payment_external_id, valor_deposito, percentual, valor_comissao, status) VALUES (?, ?, 2, ?, ?, ?, ?, 'aprovado')")
                                ->execute([$n2Id, $indicadoId, $paymentExternalId, $valorDeposito, $pctN2, $valN2]);
                        }
                    }
                }
            }
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
    }
}
