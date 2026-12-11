<?php

namespace App\adms\Controllers\logs;

use App\adms\Models\Repository\LogAlteracoesRepository;
use App\adms\Models\Repository\LogAlteracoesDetalhesRepository;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExportLogExcel
{
    public function index(): void
    {
        $filtros = $this->getFiltros();
        \App\adms\Models\Services\LogConsultaService::registrar('exportacao', 'excel', $filtros, true);
        $repo = new LogAlteracoesRepository();
        $logs = $repo->getAll(1, 10000, $filtros);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        if (!empty($_GET['detalhes']) && !empty($filtros['tabela']) && !empty($filtros['objeto_id']) && !empty($logs)) {
            // Exportar detalhes agrupados por instância
            $logIds = array_column($logs, 'id');
            $detRepo = new LogAlteracoesDetalhesRepository();
            $detalhes = $detRepo->getByLogIds($logIds);

            // Cabeçalhos
            $headers = ['Instância', 'ID Log', 'Data', 'Tipo', 'Campo modificado', 'Valor anterior', 'Novo valor', 'Usuário', 'Hash anterior', 'Hash do registro'];
            $sheet->fromArray($headers, null, 'A1');
            $hashPorLog = [];
            foreach ($logs as $log) {
                $hashPorLog[(int) $log['id']] = $log;
            }

            // Agrupar por instância
            $grupos = [];
            foreach ($detalhes as $det) {
                $grupos[$det['log_alteracao_id']][] = $det;
            }

            $row = 2;
            $instancia = 1;
            foreach ($grupos as $logId => $lista) {
                foreach ($lista as $det) {
                    $tipo = strtoupper($det['tipo_operacao'] ?? '');
                    $sheet->setCellValue('A' . $row, $instancia);
                    $sheet->setCellValue('B' . $row, $logId);
                    $sheet->setCellValue('C' . $row, date('d/m/Y H:i:s', strtotime($det['data_alteracao'])));
                    $sheet->setCellValue('D' . $row, $tipo);
                    $sheet->setCellValue('E' . $row, $det['campo'] ?? '');
                    $sheet->setCellValue('F' . $row, $det['valor_anterior'] ?? '');
                    $sheet->setCellValue('G' . $row, $det['valor_novo'] ?? '');
                    $sheet->setCellValue('H' . $row, $det['usuario_nome'] ?? '');
                    $origem = $hashPorLog[(int) $logId] ?? [];
                    $sheet->setCellValue('I' . $row, $origem['prev_hash'] ?? '');
                    $sheet->setCellValue('J' . $row, $origem['row_hash'] ?? '');
                    $row++;
                }
                $instancia++;
            }
        } else {
            // Export padrão de instâncias
            // Cabeçalhos
            $headers = ['ID', 'Tabela', 'ID Objeto', 'Identificador', 'Usuário', 'Data/Hora', 'Tipo', 'IP', 'User Agent', 'Hash anterior', 'Hash do registro'];
            $sheet->fromArray($headers, null, 'A1');
            // Dados
            $row = 2;
            foreach ($logs as $log) {
                $sheet->setCellValue('A' . $row, $log['id']);
                $sheet->setCellValue('B' . $row, $log['tabela']);
                $sheet->setCellValue('C' . $row, $log['objeto_id']);
                $sheet->setCellValue('D' . $row, $log['identificador']);
                $sheet->setCellValue('E' . $row, $log['usuario_nome'] ?: $log['usuario_id']);
                $sheet->setCellValue('F' . $row, date('d/m/Y H:i:s', strtotime($log['data_alteracao'])));
                $sheet->setCellValue('G' . $row, $log['tipo_operacao']);
                $sheet->setCellValue('H' . $row, $log['ip']);
                $sheet->setCellValue('I' . $row, $log['user_agent']);
                $sheet->setCellValue('J' . $row, $log['prev_hash'] ?? '');
                $sheet->setCellValue('K' . $row, $log['row_hash'] ?? '');
                $row++;
            }
        }

        // Ajustar largura das colunas
        foreach (range('A', $sheet->getHighestColumn()) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        // Download
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="logs_alteracoes_' . date('Y-m-d_H-i-s') . '.xlsx"');
        header('Cache-Control: max-age=0');
        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }
    
    private function getFiltros(): array
    {
        return [
            'tabela' => $_GET['tabela'] ?? '',
            'objeto_id' => $_GET['objeto_id'] ?? '',
            'identificador' => $_GET['identificador'] ?? '',
            'usuario_nome' => $_GET['usuario_nome'] ?? '',
            'tipo' => $_GET['tipo'] ?? '',
            'data_inicio' => $_GET['data_inicio'] ?? '',
            'data_fim' => $_GET['data_fim'] ?? '',
        ];
    }
} 