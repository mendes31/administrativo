<?php

declare(strict_types=1);

/**
 * Retorna mapa agregado slug da tela → id do tópico visão geral / agrupado.
 * @return array<string, string>
 */
function buildManualAggregateTopicMap(): array
{
    $map = [];

    $add = static function (array $slugs, string $topic) use (&$map): void {
        foreach ($slugs as $slug) {
            $map[$slug] = $topic;
        }
    };

    $add(['dashboard'], 'dashboard-visao-geral');

    $add([
        'email-config', 'create-email-config', 'notification-settings', 'calendar-config', 'sap-api-config', 'mcp-api-config',
        'save-mcp-api-config', 'list-mcp-chat-tools', 'save-mcp-chat-tool',
        'push-config', 'whats-app-config', 'password-policy', 'update-password-policy', 'list-branches',
        'create-branch', 'update-branch', 'view-branch',
    ], 'adm-configuracoes');
    $add([
        'list-log-acessos', 'list-log-alteracoes', 'view-log-alteracao', 'list-connected-users', 'list-users-last-access', 'log-settings',
        'rdc658-checklist', 'save-rdc658-checklist-item',
    ], 'adm-logs');
    $add([
        'list-groups-pages', 'create-group-page', 'update-group-page', 'view-group-page',
        'list-packages', 'create-package', 'update-package', 'view-package',
        'list-pages', 'create-page', 'update-page', 'view-page',
        'list-permission', 'update-permission',
    ], 'adm-permissoes');
    $add(['list-mandatory-trainings', 'create-mandatory-training', 'update-mandatory-training'], 'adm-treinamentos-obrigatorios');
    $add([
        'import-center', 'import-center-create', 'import-center-map', 'import-center-view', 'import-center-commit', 'import-center-template',
        'import-center-users', 'import-center-departments', 'import-center-positions', 'import-center-sst', 'import-center-ti',
    ], 'import-center');

    $add([
        'list-positions', 'create-position', 'update-position', 'view-position',
        'list-departments', 'create-department', 'update-department', 'view-department',
        'list-cost-centers', 'create-cost-center', 'update-cost-center', 'view-cost-center',
        'list-work-shifts', 'create-work-shift', 'update-work-shift', 'view-work-shift',
    ], 'cad-estrutura');
    $add([
        'list-users', 'create-user', 'update-user', 'view-user', 'import-users',
        'update-user-access-levels', 'update-password-user', 'update-password',
    ], 'cad-usuarios');
    $add(['organization-chart'], 'cad-organograma');
    $add([
        'list-access-levels', 'create-access-level', 'update-access-level', 'view-access-level',
        'list-access-levels-permissions', 'update-access-levels-permissions',
    ], 'cad-niveis-acesso');

    $add(['list-informativos', 'create-informativo', 'update-informativo', 'view-informativo', 'relatorio-informativo', 'export-relatorio-informativo-pdf', 'export-relatorio-informativo-excel'], 'com-informativos');
    $add(['notificacoes', 'list-notifications'], 'notificacoes');
    $add(['timeline', 'timeline-moderate'], 'com-timeline');
    $add(['list-company-events', 'create-company-event', 'update-company-event', 'view-company-event'], 'com-eventos');
    $add([
        'list-gamification-timeline-rules', 'create-gamification-timeline-rule', 'update-gamification-timeline-rule',
        'list-gamification-quizzes', 'create-gamification-quiz', 'update-gamification-quiz',
        'list-gamification-point-ledger', 'gamification-quiz-catalog', 'gamification-leaderboard',
        'gamification-engagement-dashboard',
    ], 'com-gamificacao');

    $add(['crm-dashboard', 'crm-manager-dashboard', 'crm-sales-dashboard', 'crm-sales-dashboard-data', 'crm-sales-dashboard-sync', 'crm-sales-carteira', 'crm-sales-vendedores', 'crm-sales-produtos'], 'crm-dashboards');
    $add(['crm-kanban-pipeline'], 'crm-pipeline');
    $add([
        'crm-list-partners', 'crm-create-partner', 'crm-update-partner', 'crm-view-partner',
    ], 'crm-parceiros');
    $add([
        'crm-list-opportunities', 'crm-create-opportunity', 'crm-update-opportunity', 'crm-view-opportunity',
    ], 'crm-oportunidades');
    $add([
        'crm-list-activities', 'crm-create-activity', 'crm-update-activity', 'crm-view-activity',
    ], 'crm-atividades');
    $add([
        'crm-list-tags', 'crm-create-tag', 'crm-update-tag',
        'crm-list-custom-fields', 'crm-create-custom-field', 'crm-update-custom-field',
        'crm-list-automations', 'crm-create-automation', 'crm-update-automation', 'crm-view-automation',
    ], 'crm-configuracoes');

    $add([
        'list-inventory-items', 'create-inventory-item', 'update-inventory-item', 'view-inventory-item',
        'list-inventory-units', 'list-inventory-categories', 'list-inventory-stocks',
        'list-inventory-positions', 'list-inventory-operations', 'list-inventory-production-resources',
        'list-inventory-labor-roles',
    ], 'est-cadastros');
    $add([
        'create-inventory-adjust', 'create-inventory-entry', 'create-inventory-exit', 'create-inventory-transfer',
        'list-inventory-movements', 'view-inventory-movement',
    ], 'est-movimentacoes');
    $add([
        'list-inventory-cost-production-batches', 'list-inventory-cost-periods', 'simulate-inventory-cost',
    ], 'est-custeio');
    $add(['report-inventory-balance', 'report-inventory-history'], 'est-relatorios');

    $add([
        'prod-production-dashboard', 'prod-production-dashboard-data', 'prod-production-dashboard-sync',
    ], 'prod-production-dashboard');

    $add([
        'list-banks', 'create-bank', 'update-bank',
        'list-frequencies', 'create-frequency', 'update-frequency',
        'list-payment-methods', 'create-payment-method', 'update-payment-method',
        'list-accounts-plan', 'create-account-plan', 'update-account-plan',
        'list-mov-between-accounts', 'create-mov-between-accounts',
    ], 'fin-cadastros');
    $add([
        'list-payments', 'create-payment', 'update-payment', 'view-payment',
        'list-receipts', 'create-receipt', 'update-receipt', 'view-receipt',
    ], 'fin-pagar-receber');
    $add([
        'cost-center-summary', 'movements', 'cash-flow', 'flow-cash-competence',
    ], 'fin-relatorios');
    $add([
        'fin-cash-flow-dashboard', 'fin-cash-flow-dashboard-data', 'fin-cash-flow-dashboard-sync',
    ], 'fin-cash-flow-dashboard');
    $add([
        'fin-cost-center-dashboard', 'fin-cost-center-dashboard-data',
    ], 'fin-cost-center-dashboard');
    $add([
        'list-fin-cash-accounts', 'update-fin-cash-account',
    ], 'list-fin-cash-accounts');
    $add([
        'list-fin-cash-investments', 'create-fin-cash-investment', 'update-fin-cash-investment', 'delete-fin-cash-investment',
    ], 'list-fin-cash-investments');

    $add([
        'list-customers', 'create-customer', 'update-customer', 'view-customer',
        'list-suppliers', 'create-supplier', 'update-supplier', 'view-supplier',
    ], 'parceiros-negocio');
    $add(['list-documents', 'create-document', 'update-document', 'view-document'], 'qualidade-documentos');

    $add(['list-trainings', 'create-training', 'update-training', 'view-training'], 'rh-trein-catalogo');
    $add(['training-kpi-dashboard', 'training-compliance-dashboard'], 'rh-trein-dashboards');
    $add(['matrix-by-user', 'completed-trainings-matrix', 'list-training-status', 'apply-training', 'schedule-training', 'training-matrix-manager'], 'rh-trein-matrizes');
    $add(['new-training-version', 'training-version-audit', 'training-history'], 'rh-trein-catalogo');
    $add([
        'my-evaluations', 'create-evaluation-model-with-questions', 'list-evaluation-models',
        'assign-evaluation', 'list-evaluation-assignments', 'view-evaluation-assignment',
    ], 'rh-trein-avaliacoes');
    $add(['test-notification'], 'rh-trein-notificacoes');

    $add([
        'list-projects', 'create-project', 'update-project', 'view-project',
        'list-project-stages', 'create-project-stage', 'update-project-stage',
        'list-stage-groups', 'create-stage-group', 'update-stage-group',
    ], 'proj-projetos');

    $add([
        'list-policies', 'create-policy', 'update-policy', 'view-policy',
        'relatorio-policy', 'export-relatorio-policy-pdf', 'export-relatorio-policy-excel',
        'list-policy-categories', 'create-policy-category', 'update-policy-category',
    ], 'gp-politicas');
    $add(['employee-portal', 'my-payroll-documents', 'my-epi-deliveries', 'sign-epi-ficha', 'view-epi-ficha-pdf', 'my-sst-treinamentos', 'view-sst-treinamento-certificado-pdf'], 'gp-portal');
    $add([
        'import-payroll-documents', 'list-payroll-signing-pendencies', 'payroll-cron-config',
        'list-payroll-document-types', 'create-payroll-document-type', 'update-payroll-document-type',
    ], 'gp-folha');
    $add([
        'list-performance-reviews', 'create-performance-review', 'update-performance-review',
        'list-performance-goals', 'create-performance-goal', 'update-performance-goal',
        'list-performance-feedbacks', 'create-performance-feedback',
        'view-performance-feedback', 'update-performance-feedback', 'delete-performance-feedback',
        'list-competencies', 'create-competency', 'update-competency',
        'competency-matrix', 'nine-box-matrix', 'performance-dashboard',
        'list-performance-cycles', 'create-performance-cycle', 'view-performance-cycle',
        'update-performance-cycle', 'bulk-create-performance-reviews',
        'list-performance-calibrations', 'create-performance-calibration',
        'view-performance-calibration', 'update-performance-calibration',
        'list-pdi-plans', 'create-pdi-plan', 'view-pdi-plan', 'update-pdi-plan',
        'list-talent-nominations', 'create-talent-nomination', 'view-talent-nomination', 'update-talent-nomination',
        'list-critical-positions', 'create-critical-position', 'view-critical-position', 'update-critical-position',
        'list-career-tracks', 'create-career-track', 'view-career-track', 'update-career-track',
        'list-career-promotions', 'create-career-promotion', 'view-career-promotion', 'update-career-promotion',
    ], 'gp-desempenho');
    $add([
        'list-employee-requests', 'create-employee-request', 'view-employee-request',
        'pending-approvals', 'list-request-types', 'create-request-type', 'update-request-type',
        'list-employee-tickets', 'create-employee-ticket', 'view-employee-ticket',
    ], 'gp-solicitacoes');
    $add(['people-analytics', 'people-reports',
        'list-pulse-campaigns', 'create-pulse-campaign', 'view-pulse-campaign',
        'update-pulse-campaign', 'respond-pulse-campaign',
        'list-headcount-plans', 'create-headcount-plan', 'view-headcount-plan',
        'update-headcount-plan',
    ], 'gp-analytics');
    $add([
        'rh-kpi-dashboard', 'rh-candidatos', 'list-rh-candidato-anexo-access-logs',
        'export-rh-candidato-anexo-access-logs-excel', 'rh-vagas', 'rh-entrevistas',
        'rh-entrevistas-resend-comunicacao', 'rh-entrevistas-view-all', 'rh-entrevistas-delete',
        'vagas-abertas',
        'create-rh-vaga', 'update-rh-vaga', 'view-rh-candidato',
    ], 'gp-recrutamento');

    $add([
        'room-calendar', 'list-meeting-rooms', 'create-meeting-room', 'update-meeting-room', 'view-meeting-room',
        'list-bookings', 'create-booking', 'update-booking', 'view-booking', 'cancel-booking', 'book-room',
        'booking-waitlist',
    ], 'salas-reservas');
    $add([
        'rooms-list-service-requests', 'rooms-list-request-types', 'rooms-list-request-groups',
        'admin-booking-dashboard', 'rooms-calendar-integration-settings', 'booking-reports',
    ], 'salas-administracao');

    $add([
        'sac-dashboard', 'sac-list-tickets', 'sac-create-ticket', 'sac-view-ticket', 'sac-update-ticket',
        'sac-list-clients', 'sac-create-client', 'sac-update-client',
        'sac-list-categories', 'sac-create-category', 'sac-update-category',
        'sac-list-sla-rules', 'sac-create-sla-rule', 'sac-update-sla-rule',
    ], 'sac-atendimento');

    $add(['lgpd-dashboard'], 'lgpd-dashboard');
    $add(['lgpd-consentimentos', 'lgpd-termos', 'create-lgpd-termo', 'update-lgpd-termo'], 'lgpd-consentimentos');
    $add([
        'lgpd-inventory', 'lgpd-ropa', 'lgpd-data-mapping', 'lgpd-workflow-report',
        'lgpd-categorias-titulares', 'lgpd-finalidades', 'lgpd-bases-legais',
        'lgpd-tipos-dados', 'lgpd-classificacoes-dados',
    ], 'lgpd-inventario');
    $add([
        'lgpd-aipd', 'lgpd-aipd-suggest', 'lgpd-ripd', 'lgpd-tia',
        'lgpd-aipd-template-ecommerce', 'lgpd-aipd-template-educacao', 'lgpd-aipd-template-financeiro',
        'lgpd-aipd-template-juridico', 'lgpd-aipd-template-logistica', 'lgpd-aipd-template-marketing',
        'lgpd-aipd-template-rh', 'lgpd-aipd-template-saude', 'lgpd-aipd-template-telecom',
    ], 'lgpd-aipd');

    $add([
        'strategic-dashboard', 'list-strategic-plans', 'create-strategic-plan', 'update-strategic-plan',
        'strategic-indicators-list', 'create-strategic-indicator', 'update-strategic-indicator',
    ], 'pe-estrategico');
    $add([
        'list-dynamic-reports', 'create-dynamic-report', 'update-dynamic-report', 'view-dynamic-report',
        'list-dynamic-reports-sap', 'list-dashboards', 'create-dashboard', 'update-dashboard',
        'sales-dashboard', 'sales-dashboard-data',
    ], 'rel-dinamicos');

    $add(['cadastro'], 'cad-visao-geral');

    $add([
        'ti-rustdesk', 'ti-rustdesk-create', 'ti-rustdesk-update', 'ti-rustdesk-view', 'ti-rustdesk-reveal',
    ], 'ti-rustdesk');
    $add([
        'formacao-preco', 'formacao-preco-create', 'formacao-preco-update', 'formacao-preco-view', 'formacao-preco-delete', 'formacao-preco-pdf',
    ], 'formacao-preco');

    ksort($map);

    return $map;
}

/** @return array<string, string> tópico agregado → pasta em content/ */
function manualTopicToContentDir(): array
{
    return [
        'dashboard-visao-geral' => 'dashboard',
        'adm-visao-geral' => 'administracao', 'adm-configuracoes' => 'administracao', 'adm-logs' => 'administracao',
        'adm-permissoes' => 'administracao', 'adm-treinamentos-obrigatorios' => 'administracao',
        'cad-visao-geral' => 'cadastro', 'cad-estrutura' => 'cadastro', 'cad-usuarios' => 'cadastro',
        'cad-organograma' => 'cadastro', 'cad-niveis-acesso' => 'cadastro',
        'com-visao-geral' => 'comunicacao', 'com-informativos' => 'comunicacao', 'com-timeline' => 'comunicacao',
        'notificacoes' => 'comunicacao',
        'com-eventos' => 'comunicacao', 'com-gamificacao' => 'comunicacao',
        'crm-visao-geral' => 'crm', 'crm-dashboards' => 'crm', 'crm-pipeline' => 'crm', 'crm-parceiros' => 'crm',
        'crm-oportunidades' => 'crm', 'crm-atividades' => 'crm', 'crm-configuracoes' => 'crm',
        'est-visao-geral' => 'estoque', 'est-cadastros' => 'estoque', 'est-movimentacoes' => 'estoque',
        'est-custeio' => 'estoque', 'est-relatorios' => 'estoque',
        'prod-production-dashboard' => 'producao',
        'fin-visao-geral' => 'financeiro',         'fin-cadastros' => 'financeiro', 'fin-pagar-receber' => 'financeiro',
        'fin-relatorios' => 'financeiro',
        'fin-cash-flow-dashboard' => 'financeiro',
        'fin-cost-center-dashboard' => 'financeiro',
        'list-fin-cash-accounts' => 'financeiro',
        'list-fin-cash-investments' => 'financeiro',
        'parceiros-negocio' => 'parceiros', 'qualidade-documentos' => 'qualidade',
        'rh-trein-visao-geral' => 'rh_treinamentos', 'rh-trein-catalogo' => 'rh_treinamentos',
        'rh-trein-dashboards' => 'rh_treinamentos', 'rh-trein-matrizes' => 'rh_treinamentos',
        'rh-trein-avaliacoes' => 'rh_treinamentos', 'rh-trein-notificacoes' => 'rh_treinamentos',
        'proj-projetos' => 'projetos',
        'gp-visao-geral' => 'gestao_pessoas', 'gp-politicas' => 'gestao_pessoas', 'gp-portal' => 'gestao_pessoas',
        'gp-folha' => 'gestao_pessoas', 'gp-desempenho' => 'gestao_pessoas', 'gp-solicitacoes' => 'gestao_pessoas',
        'gp-analytics' => 'gestao_pessoas', 'gp-recrutamento' => 'gestao_pessoas',
        'salas-visao-geral' => 'salas', 'salas-reservas' => 'salas', 'salas-administracao' => 'salas',
        'sac-visao-geral' => 'sac', 'sac-atendimento' => 'sac',
        'lgpd-visao-geral' => 'lgpd', 'lgpd-dashboard' => 'lgpd', 'lgpd-consentimentos' => 'lgpd',
        'lgpd-inventario' => 'lgpd', 'lgpd-aipd' => 'lgpd',
        'pe-estrategico' => 'planejamento', 'rel-visao-geral' => 'relatorios', 'rel-dinamicos' => 'relatorios',
        'ti-rustdesk' => 'ti',
        'formacao-preco' => 'formacao_preco',
    ];
}

/** @return array<string, string> */
function manualAggregateTopicLabels(): array
{
    return [
        'dashboard-visao-geral' => 'Dashboard — visão geral',
        'adm-visao-geral' => 'Administração — visão geral',
        'adm-configuracoes' => 'Configurações do sistema',
        'adm-logs' => 'Logs e auditoria',
        'adm-permissoes' => 'Permissões — visão geral',
        'adm-treinamentos-obrigatorios' => 'Treinamentos obrigatórios',
        'cad-visao-geral' => 'Cadastro — visão geral',
        'cad-estrutura' => 'Estrutura organizacional',
        'cad-usuarios' => 'Cadastro de usuários',
        'cad-organograma' => 'Organograma',
        'cad-niveis-acesso' => 'Níveis de acesso',
        'com-informativos' => 'Informativos',
        'notificacoes' => 'Minhas Notificações',
        'com-timeline' => 'Timeline',
        'com-eventos' => 'Eventos corporativos',
        'com-gamificacao' => 'Gamificação',
        'crm-dashboards' => 'Dashboards CRM',
        'crm-pipeline' => 'Pipeline de vendas',
        'crm-parceiros' => 'Parceiros CRM',
        'crm-oportunidades' => 'Oportunidades',
        'crm-atividades' => 'Atividades comerciais',
        'crm-configuracoes' => 'Configurações CRM',
        'est-cadastros' => 'Cadastros de estoque',
        'est-movimentacoes' => 'Movimentações de estoque',
        'est-custeio' => 'Custeio',
        'est-relatorios' => 'Relatórios de estoque',
        'prod-production-dashboard' => 'Dashboard de Produção',
        'fin-cadastros' => 'Cadastros financeiros',
        'fin-pagar-receber' => 'Contas a pagar e receber',
        'fin-relatorios' => 'Relatórios financeiros',
        'fin-cash-flow-dashboard' => 'Dashboard Fluxo de Caixa SAP',
        'fin-cost-center-dashboard' => 'Indicadores de Centros de Custo SAP',
        'list-fin-cash-accounts' => 'Contas Financeiras SAP',
        'list-fin-cash-investments' => 'Aplicações Financeiras',
        'parceiros-negocio' => 'Clientes e fornecedores',
        'qualidade-documentos' => 'Documentos (qualidade)',
        'rh-trein-catalogo' => 'Catálogo de treinamentos',
        'rh-trein-dashboards' => 'Dashboards de treinamentos',
        'rh-trein-matrizes' => 'Matrizes de treinamentos',
        'rh-trein-avaliacoes' => 'Avaliações',
        'rh-trein-notificacoes' => 'Notificações de treinamento',
        'proj-projetos' => 'Gestão de projetos',
        'gp-politicas' => 'Políticas internas',
        'gp-portal' => 'Portal do colaborador',
        'gp-folha' => 'Documentos de folha',
        'gp-desempenho' => 'Desempenho',
        'gp-solicitacoes' => 'Solicitações',
        'gp-analytics' => 'People Analytics',
        'gp-recrutamento' => 'Recrutamento',
        'salas-reservas' => 'Reservas de salas',
        'salas-administracao' => 'Administração de salas',
        'sac-atendimento' => 'SAC — atendimento',
        'lgpd-dashboard' => 'Dashboard LGPD',
        'lgpd-consentimentos' => 'Consentimentos LGPD',
        'lgpd-inventario' => 'Inventário LGPD',
        'lgpd-aipd' => 'AIPD / RIPD',
        'pe-estrategico' => 'Planejamento estratégico',
        'rel-dinamicos' => 'Relatórios dinâmicos',
        'ti-rustdesk' => 'RustDesk (TI / Acessos)',
        'formacao-preco' => 'Formação de Preço',
    ];
}

/** @return array<string, string> pasta content → título do módulo */
function manualModuleTitlesByDir(): array
{
    return [
        'dashboard' => 'Dashboard',
        'administracao' => 'Administração',
        'cadastro' => 'Cadastro',
        'comunicacao' => 'Comunicação Interna',
        'crm' => 'CRM',
        'estoque' => 'Estoque',
        'financeiro' => 'Financeiro',
        'parceiros' => 'Parceiros de Negócio',
        'qualidade' => 'Garantia da Qualidade',
        'rh_treinamentos' => 'Gestão de Treinamentos',
        'projetos' => 'Gestão de Projetos',
        'gestao_pessoas' => 'Gestão de Pessoas',
        'salas' => 'Reserva de Salas',
        'sac' => 'SAC',
        'lgpd' => 'LGPD',
        'planejamento' => 'Planejamento Estratégico',
        'relatorios' => 'Relatórios',
        'ti' => 'TI / Acessos',
        'formacao_preco' => 'Formação de Preço',
    ];
}
