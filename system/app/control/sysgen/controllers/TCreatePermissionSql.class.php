<?php
/**
 * SysGen - System Generator with Formdin Framework
 * Download Formdin Framework: https://github.com/bjverde/formDin
 *
 * @author  Bjverde <bjverde@yahoo.com.br>
 * @license https://github.com/bjverde/sysgen/blob/master/LICENSE GPL-3.0
 * @link    https://github.com/bjverde/sysgen
 *
 * PHP Version 8.0+
 */

/**
 * Gera o script SQL idempotente de permissões (system_program e system_group_program)
 * seguindo as diretrizes da skill adianti-permission.
 */
class TCreatePermissionSql extends TCreateFileContent
{
    private $listTableNames;
    private $groupId = 1;

    public function __construct()
    {
        parent::__construct();
        $this->setFileName('permissions_sysgen.sql');
        $path = TGeneratorHelper::getPathNewSystem().DS.'app'.DS.'database';
        $this->setFilePath($path);
    }
    //--------------------------------------------------------------------------------------
    public function setListTableNames($listTableNames)
    {
        TGeneratorHelper::validateListTableNames($listTableNames);
        $this->listTableNames = $listTableNames;
    }
    public function getListTableNames()
    {
        return $this->listTableNames;
    }
    //--------------------------------------------------------------------------------------
    public function setGroupId($groupId)
    {
        $this->groupId = (int) $groupId;
    }
    public function getGroupId()
    {
        return $this->groupId;
    }
    //--------------------------------------------------------------------------------------
    /**
     * Retorna a lista de telas (controller => nome amigável) geradas para as tabelas selecionadas.
     *
     * @return array<int, array{controller: string, name: string}>
     */
    public function getProgramsList()
    {
        $programs = [];
        if (empty($this->listTableNames['TABLE_NAME']) || !is_array($this->listTableNames['TABLE_NAME'])) {
            return $programs;
        }

        foreach ($this->listTableNames['TABLE_NAME'] as $key => $table) {
            $tableType = strtoupper((string) ($this->listTableNames['TABLE_TYPE'][$key] ?? TableInfo::TB_TYPE_TABLE));
            $classBase = TGeneratorHelper::toPascalCase($table);

            if ($tableType === TableInfo::TB_TYPE_TABLE) {
                $programs[] = [
                    'controller' => $classBase.'FormList',
                    'name'       => 'Listagem de '.$classBase,
                ];
                $programs[] = [
                    'controller' => $classBase.'Form',
                    'name'       => 'Cadastro de '.$classBase,
                ];
            } elseif ($tableType === TableInfo::TB_TYPE_VIEW) {
                $programs[] = [
                    'controller' => $classBase.'FormList',
                    'name'       => 'Consulta de '.$classBase,
                ];
            } elseif ($tableType === TableInfo::TB_TYPE_PROCEDURE) {
                $programs[] = [
                    'controller' => $classBase.'Form',
                    'name'       => 'Executar '.$classBase,
                ];
            }
        }

        return $programs;
    }
    //--------------------------------------------------------------------------------------
    private function addProgramSqlBlock($name, $controller)
    {
        $safeName = str_replace("'", "''", $name);
        $safeController = str_replace("'", "''", $controller);
        $groupId = $this->getGroupId();

        $this->addLine('-- Programa: '.$safeController.' ('.$safeName.')');
        $this->addLine('INSERT INTO system_program (id, name, controller)');
        $this->addLine('SELECT (SELECT COALESCE(MAX(id), 0) + 1 FROM (SELECT id FROM system_program) AS tmp),');
        $this->addLine(ESP."'".$safeName."',");
        $this->addLine(ESP."'".$safeController."'");
        $this->addLine('WHERE NOT EXISTS (');
        $this->addLine(ESP."SELECT 1 FROM system_program WHERE controller = '".$safeController."'");
        $this->addLine(');');
        $this->addBlankLine();

        $this->addLine('INSERT INTO system_group_program (id, system_group_id, system_program_id)');
        $this->addLine('SELECT (SELECT COALESCE(MAX(id), 0) + 1 FROM (SELECT id FROM system_group_program) AS tmp),');
        $this->addLine(ESP.$groupId.',');
        $this->addLine(ESP.'p.id');
        $this->addLine('FROM system_program p');
        $this->addLine("WHERE p.controller = '".$safeController."'");
        $this->addLine('  AND NOT EXISTS (');
        $this->addLine(ESP.'SELECT 1');
        $this->addLine(ESP.'FROM system_group_program gp');
        $this->addLine(ESP.'WHERE gp.system_group_id = '.$groupId);
        $this->addLine(ESP.'  AND gp.system_program_id = p.id');
        $this->addLine('  );');
        $this->addBlankLine();
    }
    //--------------------------------------------------------------------------------------
    public function show($print = false)
    {
        $this->setLinesArrayBranco();
        $this->addLine('-- ============================================================================');
        $this->addLine('-- Script de Permissões gerado pelo SysGenAd (padrão adianti-permission)');
        $this->addLine('-- Execute no banco configurado em app/config/permission.php');
        $this->addLine('-- Após executar, faça logout/login ou recarregue as permissões da sessão.');
        $this->addLine('-- ============================================================================');
        $this->addBlankLine();

        foreach ($this->getProgramsList() as $program) {
            $this->addProgramSqlBlock($program['name'], $program['controller']);
        }

        return $this->showContent($print);
    }
}
