<?php
/**
 * Buhoc PrestaShop 9 Compatibility Checker · herramientas para el MCP oficial de PrestaShop.
 *
 * Solo las carga el módulo PrestaShop MCP Server (ps_mcp_server), que necesita PrestaShop 8.2
 * o superior y PHP 8.1: por eso este archivo usa atributos de PHP 8 y el resto del módulo no.
 * Todas las herramientas son de solo lectura. ps_mcp_server antepone el nombre del módulo a cada
 * nombre: los clientes las ven como buhocps9check-compatibility_report, etc.
 *
 * @author    Buhoc <https://www.buhoc.com>
 * @copyright Buhoc
 * @license   MIT
 */

namespace Buhoc\Module\Ps9Check\Mcp;

use Buhocps9check;
use Module;
use PrestaShop\Module\PsMcpServer\Server\Attributes\PsMcpPrompt;
use PrestaShop\Module\PsMcpServer\Server\Attributes\PsMcpSchema;
use PrestaShop\Module\PsMcpServer\Server\Attributes\PsMcpTool;
use PrestaShop\Module\PsMcpServer\Server\Attributes\PsMcpToolAnnotations;
use PrestaShop\Module\PsMcpServer\Server\Exceptions\PsMcpToolCallException;

if (!defined('_PS_VERSION_')) {
    exit;
}

class CompatibilityTools
{
    /** Ubicaciones que se devuelven por problema en el informe general. */
    private const WHERE_IN_REPORT = 5;

    #[PsMcpTool(
        name: 'compatibility_report',
        title: 'PrestaShop 9 compatibility report',
        description: 'Analyses this shop and reports what will break when it migrates to PrestaShop 9: server (PHP version, extensions, memory), theme, overrides and every module (declared maximum version, classes, methods and hooks removed in PrestaShop 9, PHP 8 incompatibilities). Read-only: it reads files and changes nothing. By default it lists only installed modules with problems.',
        annotations: new PsMcpToolAnnotations(
            title: 'PrestaShop 9 compatibility report',
            readOnlyHint: true,
            destructiveHint: false,
            idempotentHint: true,
            openWorldHint: false,
        ),
        meta: ['category' => 'migration']
    )]
    #[PsMcpSchema(
        properties: [
            'include_all_modules' => [
                'type' => 'boolean',
                'description' => 'Also list modules without problems and modules present in the modules folder but not installed. Default false.',
            ],
        ]
    )]
    public function report(bool $include_all_modules = false): array
    {
        $report = $this->buildReport();
        $modules = [];
        foreach ($report['modules'] as $module) {
            $problem = in_array($module['status'], ['blocked', 'review', 'retired'], true);
            if (!$include_all_modules && (!$module['installed'] || !$problem)) {
                continue;
            }
            $modules[] = $this->module($module, self::WHERE_IN_REPORT);
        }

        return [
            'summary' => [
                'blocking_problems' => $report['blockers'],
                'installed_modules_to_review' => $report['counts']['review'],
                'installed_native_modules_not_in_prestashop_9' => $report['counts']['retired'],
                'installed_modules_without_problems' => $report['ok_modules'],
            ],
            'server_and_shop' => array_map(static function (array $row): array {
                return array_filter([
                    'check' => $row['label'],
                    'value' => $row['value'],
                    'status' => $row['status'],
                    'note' => $row['note'],
                ], static fn ($v) => $v !== '');
            }, $report['env']),
            'theme' => [
                'name' => $report['theme']['name'],
                'status' => $report['theme']['status'],
                'message' => $report['theme']['message'],
            ],
            'overrides' => array_map(static function (array $o): array {
                return ['file' => $o['file'], 'class' => $o['class'], 'severity' => $o['severity'], 'message' => $o['message']];
            }, $report['overrides']),
            'modules' => $modules,
            'notes' => [
                'Statuses: blocked = will not work in PrestaShop 9; review = works but parts may not show or may warn; retired = native module that PrestaShop 9 no longer ships.',
                'The analysis reads the code; it cannot run the modules. Modules without problems should still be tested on a copy of the shop.',
                'Use the buhocps9check-module_check tool for every file and line of one module.',
                'Migration guide (Spanish): https://www.buhoc.com/migrar-prestashop-9/',
            ],
            'data_source' => $report['source'],
            'analysed_at' => $report['date'],
        ];
    }

    #[PsMcpTool(
        name: 'module_check',
        title: 'PrestaShop 9 check of one module',
        description: 'Checks one module of this shop against PrestaShop 9 and returns every problem found with its file and line. Use the technical name of the module, for example "ps_shoppingcart". Read-only.',
        annotations: new PsMcpToolAnnotations(
            title: 'PrestaShop 9 check of one module',
            readOnlyHint: true,
            destructiveHint: false,
            idempotentHint: true,
            openWorldHint: false,
        ),
        meta: ['category' => 'migration']
    )]
    #[PsMcpSchema(
        properties: [
            'module' => ['type' => 'string', 'description' => 'Technical name of the module (its folder name).'],
        ],
        required: ['module']
    )]
    public function moduleCheck(string $module): array
    {
        $wanted = strtolower(trim($module));
        foreach ($this->buildReport()['modules'] as $row) {
            if (strtolower($row['name']) === $wanted) {
                return $this->module($row, 0);
            }
        }

        throw new PsMcpToolCallException(sprintf('There is no module "%s" in the modules folder of this shop.', $module), 404);
    }

    #[PsMcpPrompt(
        name: 'migration_plan',
        title: 'Plan my migration to PrestaShop 9',
        description: 'Analyses the shop with the Buhoc compatibility checker and drafts a prioritised plan to migrate it to PrestaShop 9.',
        meta: ['category' => 'migration']
    )]
    public function migrationPlan(): array
    {
        return [
            ['role' => 'user', 'content' => 'Call the buhocps9check-compatibility_report tool on my shop. Then write a migration plan to PrestaShop 9 in my language, ordered by priority: first what blocks the migration (server, theme, overrides, modules that will not work), then what to review, then native modules PrestaShop 9 no longer ships. For each module, say whether to look for an update, replace it or have it adapted, quoting the problems found. End with the steps to test on a copy of the shop before migrating, and point to https://www.buhoc.com/migrar-prestashop-9/ for the full guide.'],
        ];
    }

    private function buildReport(): array
    {
        $module = Module::getInstanceByName('buhocps9check');
        if (!$module instanceof Buhocps9check || !$module->active) {
            throw new PsMcpToolCallException('The Buhoc PrestaShop 9 Compatibility Checker module is not installed or not enabled.', 503);
        }
        @set_time_limit(300);

        try {
            return $module->buildReport();
        } catch (\Throwable $e) {
            throw new PsMcpToolCallException('The analysis failed: ' . $e->getMessage(), 500, $e);
        }
    }

    /** Datos de un módulo para la respuesta. $maxWhere = 0: todas las ubicaciones. */
    private function module(array $module, int $maxWhere): array
    {
        $issues = [];
        foreach ($module['issues'] as $issue) {
            $where = $maxWhere > 0 ? array_slice($issue['where'], 0, $maxWhere) : $issue['where'];
            $issues[] = array_filter([
                'severity' => $issue['severity'],
                'message' => $issue['message'],
                'occurrences' => $issue['count'],
                'where' => $where,
            ]);
        }

        return array_filter([
            'module' => $module['name'],
            'name' => $module['display_name'],
            'author' => $module['author'],
            'version' => $module['version'],
            'installed' => $module['installed'],
            'enabled' => $module['active'],
            'declared_max_version' => $module['max'],
            'status' => $module['status'],
            'status_label' => $module['status_label'],
            'recommendation' => $module['note'],
            'issues' => $issues,
        ], static fn ($v) => $v !== '' && $v !== []);
    }
}
