<?php

namespace App\adms\Models\Services;

/**
 * Rótulo da tela para a coluna gravada na trilha.
 * O detalhe mostra os dois: a pessoa reconhece o campo, e a auditoria ainda vê o nome na tabela.
 */
class LogCampoRotulo
{
    private const ROTULOS = [
        'name' => 'Nome',
        'email' => 'E-mail corporativo',
        'username' => 'Usuário',
        'cpf' => 'CPF',
        'celular' => 'Celular',
        'phone' => 'Telefone',
        'user_department_id' => 'Departamento',
        'user_position_id' => 'Cargo',
        'immediate_supervisor_id' => 'Supervisor imediato',
        'adms_work_shift_id' => 'Turno de trabalho',
        'tentativas_login' => 'Tentativas de login',
        'image' => 'Imagem do usuário',
        'status' => 'Status',
        'bloqueado' => 'Bloqueado',
        'senha_nunca_expira' => 'Senha nunca expira',
        'modificar_senha_proximo_logon' => 'Modificar senha no próximo logon',
        'super_usuario' => 'Super usuário',
        'email_pessoal' => 'E-mail pessoal',
        'data_nascimento' => 'Data de nascimento',
        'sexo' => 'Sexo',
        'estado_civil' => 'Estado civil',
        'escolaridade' => 'Escolaridade',
        'raca' => 'Raça/cor',
        'filhos' => 'Filho(s)',
        'cep' => 'CEP',
        'pais_residencia_iso' => 'País de residência',
        'uf' => 'UF',
        'municipio' => 'Município',
        'bairro' => 'Bairro',
        'endereco' => 'Logradouro',
        'numero_endereco' => 'Número',
        'complemento_endereco' => 'Complemento',
        'empresa_contratante' => 'Empresa contratante',
        'user_branch_id' => 'Filial',
        'matricula' => 'Matrícula',
        'data_admissao' => 'Data de admissão',
        'data_desligamento' => 'Data de desligamento',
        'motivo_desligamento' => 'Motivo do desligamento',
        'tipo_impacto_desligamento' => 'Classificação do desligamento',
        'cod_doc' => 'Código do documento',
        'name_doc' => 'Nome do documento',
        'version' => 'Versão',
        'active' => 'Situação',
        'classificacao' => 'Classificação',
        'data_revisao' => 'Data da revisão',
        'data_aprovacao' => 'Data da aprovação',
        'arquivo_nome' => 'Arquivo',
        'arquivo_extensao' => 'Extensão',
        'arquivo_tamanho' => 'Tamanho',
        'titulo' => 'Título',
        'conteudo' => 'Conteúdo',
        'resumo' => 'Resumo',
        'categoria' => 'Categoria',
        'categoria_id' => 'Categoria',
        'department_id' => 'Departamento',
        'urgente' => 'Urgente',
        'notificar' => 'Notificar',
        'requires_ack' => 'Exige ciência',
        'ativo' => 'Ativo',
        'publish_at' => 'Publicação',
        'expire_at' => 'Expiração',
        'data_realizacao' => 'Data de realização',
        'data_avaliacao' => 'Data da avaliação',
        'nota' => 'Nota',
        'instrutor_nome' => 'Instrutor',
        'observacoes' => 'Observações',
        'data_agendada' => 'Data agendada',
        'data_limite' => 'Prazo',
        'title' => 'Título',
        'description' => 'Descrição',
        'priority' => 'Prioridade',
        'due_date' => 'Prazo',
        'start_date' => 'Início',
        'blocked_reason' => 'Motivo do bloqueio',
        'class_of_service' => 'Classe de serviço',
        'estimated_hours' => 'Horas previstas',
        'recurrence_every' => 'Repetir ao concluir',
        'assignee_user_id' => 'Responsável',
        'created_by' => 'Criado por',
        'created_at' => 'Criado em',
        'updated_at' => 'Atualizado em',
        'completed_at' => 'Concluída em',
        'project_id' => 'Projeto',
        'proj_project_stage_id' => 'Etapa',
        'depends_on_task_id' => 'Depende de',
        'list_id' => 'Lista',
        'id' => 'ID',
    ];

    /** @var array<string, array<string, string>> */
    private const POR_TABELA = [
        'proj_tasks' => [
            'department_id' => 'Setor',
        ],
    ];

    public static function rotulo(string $campo, ?string $tabela = null): string
    {
        $chave = strtolower(trim($campo));
        $tabela = strtolower(trim((string) $tabela));
        if ($tabela !== '' && isset(self::POR_TABELA[$tabela][$chave])) {
            return self::POR_TABELA[$tabela][$chave];
        }
        if (isset(self::ROTULOS[$chave])) {
            return self::ROTULOS[$chave];
        }

        $texto = preg_replace('/_id$/', '', $chave) ?? $chave;
        $texto = str_replace('_', ' ', $texto);
        if ($texto === '') {
            return $campo;
        }

        return mb_convert_case($texto, MB_CASE_TITLE, 'UTF-8');
    }
}
