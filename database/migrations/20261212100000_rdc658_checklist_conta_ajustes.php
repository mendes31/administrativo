<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * O checklist só conta a situação gravada. Os ajustes de contenção,
 * assinatura e documento controlado tinham ficado pendentes na tela.
 */
final class Rdc658ChecklistContaAjustes extends AbstractMigration
{
    public function up(): void
    {
        if (!$this->hasTable('adms_rdc658_items')) {
            return;
        }

        $itens = [
            ['A6', 'feito', 'A URL scripts/*.php responde 403. scripts/.htaccess nega o navegador e o .htaccess da raiz bloqueia ^scripts/ antes de servir o arquivo. A linha de comando php scripts/... continua.'],
            ['B4', 'em_andamento', 'Alteração e exclusão de usuário, documento e política, e a correção ou cancelamento de treinamento concluído, exigem motivo e senha. A senha não é gravada. Falta o mesmo diálogo nos demais formulários do núcleo.'],
            ['DOC-D2', 'em_andamento', 'O documento tem classificação não controlado ou controlado. Ainda não há tipo com Público, Interno, Controlado e Restrito nem as flags do tipo.'],
            ['DOC-D3', 'em_andamento', 'O arquivo fica em storage/private/documentos e não é entregue ao navegador. Falta o hash SHA-256 da versão publicada.'],
            ['DOC-D4', 'em_andamento', 'O visualizador troca um código de um minuto por sessão, mostra a página como imagem e não entrega o arquivo editável. A montagem pelo Word existe neste computador; o servidor de produção ainda não converte o arquivo.'],
            ['DOC-D5', 'em_andamento', 'A cópia controlada numera a via só daquele documento e grava quem imprimiu. Falta destino, recebimento assinado e recolhimento na versão obsoleta.'],
            ['DOC-D6', 'feito', 'A cópia não controlada leva a marca Cópia não controlada atrás do texto, com usuário, data e hora no rodapé, e o evento fica em adms_visualizador_eventos.'],
            ['DOC-D7', 'em_andamento', 'Abertura e impressão geram evento do visualizador. Download e tentativa bloqueada ainda não entram na trilha com hash.'],
            ['DOC-D9', 'em_andamento', 'A impressão do visualizador leva no rodapé classificação da cópia, via, usuário, data e hora, IP, computador e página X de Y. Os demais PDFs do núcleo ainda não usam esse rodapé.'],
            ['DOC-D10', 'feito', 'Print de tela e foto do monitor não são impedíveis. O controle adotado é a marca d\'água, a trilha da impressão e o procedimento. Registrado para a Garantia da Qualidade.'],
        ];

        $stmt = $this->getAdapter()->getConnection()->prepare(
            "UPDATE adms_rdc658_items
             SET status = :status,
                 evidence = :evidence,
                 done_at = IF(:status_feito = 'feito', COALESCE(done_at, NOW()), NULL),
                 updated_at = NOW()
             WHERE code = :code"
        );
        foreach ($itens as [$code, $status, $evidence]) {
            $stmt->execute([
                'status' => $status,
                'evidence' => $evidence,
                'status_feito' => $status,
                'code' => $code,
            ]);
        }
    }

    public function down(): void
    {
        if (!$this->hasTable('adms_rdc658_items')) {
            return;
        }
        $this->execute(
            "UPDATE adms_rdc658_items
             SET status = 'pendente', evidence = NULL, done_at = NULL, updated_at = NOW()
             WHERE code IN ('A6','B4','DOC-D2','DOC-D3','DOC-D4','DOC-D5','DOC-D6','DOC-D7','DOC-D9','DOC-D10')"
        );
    }
}
