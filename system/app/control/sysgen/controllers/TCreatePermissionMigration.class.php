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
 * Gera a Migration PHP de permissões (V001CreateSysGenPermissions.php)
 * estendendo FormDinMigration, conforme as skills adianti-migration e adianti-permission.
 */
class TCreatePermissionMigration extends TCreateFileContent
{
    private $permissionSql;
    private $migrationVersion = TCreatePermissionSql::DEFAULT_MIGRATION_VERSION;
    private $actionName = 'CreateSysGenPermissions';

    public function __construct()
    {
        parent::__construct();
        $this->permissionSql = new TCreatePermissionSql();
        $this->updateFileName();
        $path = TGeneratorHelper::getPathNewSystem().DS.'app'.DS.'database'.DS.'migrations';
        $this->setFilePath($path);
    }
    //--------------------------------------------------------------------------------------
    private function updateFileName()
    {
        $this->setFileName($this->getClassName().'.php');
    }
    //--------------------------------------------------------------------------------------
    public function getClassName()
    {
        return $this->migrationVersion.$this->actionName;
    }
    //--------------------------------------------------------------------------------------
    public function setMigrationVersion($version)
    {
        $this->migrationVersion = (string) $version;
        $this->permissionSql->setMigrationVersion($this->migrationVersion);
        $this->updateFileName();
    }
    public function getMigrationVersion()
    {
        return $this->migrationVersion;
    }
    //--------------------------------------------------------------------------------------
    public function setListTableNames($listTableNames)
    {
        $this->permissionSql->setListTableNames($listTableNames);
    }
    public function getListTableNames()
    {
        return $this->permissionSql->getListTableNames();
    }
    //--------------------------------------------------------------------------------------
    public function setGroupId($groupId)
    {
        $this->permissionSql->setGroupId($groupId);
    }
    public function getGroupId()
    {
        return $this->permissionSql->getGroupId();
    }
    //--------------------------------------------------------------------------------------
    public function getProgramsList()
    {
        return $this->permissionSql->getProgramsList();
    }
    //--------------------------------------------------------------------------------------
    public function show($print = false)
    {
        $className = $this->getClassName();
        $version = $this->getMigrationVersion();
        $description = TCreatePermissionSql::DEFAULT_MIGRATION_DESCRIPTION;
        $database = TCreatePermissionSql::DEFAULT_DATABASE_PERMISSION;
        $systemVersion = (string) TSysgenSession::getValue('GEN_SYSTEM_VERSION');
        $systemVersion = $systemVersion !== '' ? $systemVersion : '1.0.0';
        $groupId = $this->getGroupId();
        $programs = $this->getProgramsList();

        $this->setLinesArrayBranco();
        $this->addLine('<?php');
        $this->addSysGenHeaderNote();
        $this->addLine('class '.$className.' extends FormDinMigration');
        $this->addLine('{');
        $this->addLine(ESP.'public function getVersion(): string');
        $this->addLine(ESP.'{');
        $this->addLine(ESP.ESP."return '".$version."';");
        $this->addLine(ESP.'}');
        $this->addBlankLine();

        $this->addLine(ESP.'public function getDescription(): string');
        $this->addLine(ESP.'{');
        $this->addLine(ESP.ESP."return '".$description."';");
        $this->addLine(ESP.'}');
        $this->addBlankLine();

        $this->addLine(ESP.'public function getDatabase(): string');
        $this->addLine(ESP.'{');
        $this->addLine(ESP.ESP."return '".$database."';");
        $this->addLine(ESP.'}');
        $this->addBlankLine();

        $this->addLine(ESP.'public function getSystemVersion(): string');
        $this->addLine(ESP.'{');
        $this->addLine(ESP.ESP."return '".$systemVersion."';");
        $this->addLine(ESP.'}');
        $this->addBlankLine();

        // Método privado de catálogo de programas
        $this->addLine(ESP.'private function getPrograms(): array');
        $this->addLine(ESP.'{');
        $this->addLine(ESP.ESP.'return [');
        foreach ($programs as $program) {
            $safeName = addslashes($program['name']);
            $safeController = addslashes($program['controller']);
            $this->addLine(ESP.ESP.ESP."['controller' => '".$safeController."', 'name' => '".$safeName."'],");
        }
        $this->addLine(ESP.ESP.'];');
        $this->addLine(ESP.'}');
        $this->addBlankLine();

        // Método up()
        $this->addLine(ESP.'public function up(): void');
        $this->addLine(ESP.'{');
        $this->addLine(ESP.ESP.'TTransaction::open($this->getDatabase());');
        $this->addLine(ESP.ESP.'$conn = TTransaction::get();');
        $this->addBlankLine();
        $this->addLine(ESP.ESP.'$groupId = '.$groupId.';');
        $this->addLine(ESP.ESP.'foreach ($this->getPrograms() as $program) {');
        $this->addLine(ESP.ESP.ESP."\$controller = str_replace(\"'\", \"''\", \$program['controller']);");
        $this->addLine(ESP.ESP.ESP."\$name       = str_replace(\"'\", \"''\", \$program['name']);");
        $this->addBlankLine();
        $this->addLine(ESP.ESP.ESP.'$conn->exec("');
        $this->addLine(ESP.ESP.ESP.ESP.'INSERT INTO system_program (id, name, controller)');
        $this->addLine(ESP.ESP.ESP.ESP.'SELECT (SELECT COALESCE(MAX(id), 0) + 1 FROM (SELECT id FROM system_program) AS tmp),');
        $this->addLine(ESP.ESP.ESP.ESP.ESP."'{\$name}',");
        $this->addLine(ESP.ESP.ESP.ESP.ESP."'{\$controller}'");
        $this->addLine(ESP.ESP.ESP.ESP.'WHERE NOT EXISTS (');
        $this->addLine(ESP.ESP.ESP.ESP.ESP."SELECT 1 FROM system_program WHERE controller = '{\$controller}'");
        $this->addLine(ESP.ESP.ESP.ESP.')');
        $this->addLine(ESP.ESP.ESP.'");');
        $this->addBlankLine();
        $this->addLine(ESP.ESP.ESP.'$conn->exec("');
        $this->addLine(ESP.ESP.ESP.ESP.'INSERT INTO system_group_program (id, system_group_id, system_program_id)');
        $this->addLine(ESP.ESP.ESP.ESP.'SELECT (SELECT COALESCE(MAX(id), 0) + 1 FROM (SELECT id FROM system_group_program) AS tmp),');
        $this->addLine(ESP.ESP.ESP.ESP.ESP.'{$groupId},');
        $this->addLine(ESP.ESP.ESP.ESP.ESP.'p.id');
        $this->addLine(ESP.ESP.ESP.ESP.'FROM system_program p');
        $this->addLine(ESP.ESP.ESP.ESP."WHERE p.controller = '{\$controller}'");
        $this->addLine(ESP.ESP.ESP.ESP.'  AND NOT EXISTS (');
        $this->addLine(ESP.ESP.ESP.ESP.ESP.'SELECT 1');
        $this->addLine(ESP.ESP.ESP.ESP.ESP.'FROM system_group_program gp');
        $this->addLine(ESP.ESP.ESP.ESP.ESP.'WHERE gp.system_group_id = {$groupId}');
        $this->addLine(ESP.ESP.ESP.ESP.ESP.'  AND gp.system_program_id = p.id');
        $this->addLine(ESP.ESP.ESP.ESP.'  )');
        $this->addLine(ESP.ESP.ESP.'");');
        $this->addLine(ESP.ESP.'}');
        $this->addBlankLine();
        $this->addLine(ESP.ESP.'TTransaction::close();');
        $this->addLine(ESP.'}');
        $this->addBlankLine();

        // Método down() — ordem segura de remoção conforme skill adianti-permission
        $this->addLine(ESP.'public function down(): void');
        $this->addLine(ESP.'{');
        $this->addLine(ESP.ESP.'TTransaction::open($this->getDatabase());');
        $this->addLine(ESP.ESP.'$conn = TTransaction::get();');
        $this->addBlankLine();
        $this->addLine(ESP.ESP.'foreach ($this->getPrograms() as $program) {');
        $this->addLine(ESP.ESP.ESP."\$controller = str_replace(\"'\", \"''\", \$program['controller']);");
        $this->addLine(ESP.ESP.ESP.'$conn->exec("DELETE FROM system_program_method_role WHERE system_program_id IN (SELECT id FROM system_program WHERE controller = \'{$controller}\')");');
        $this->addLine(ESP.ESP.ESP.'$conn->exec("DELETE FROM system_user_program WHERE system_program_id IN (SELECT id FROM system_program WHERE controller = \'{$controller}\')");');
        $this->addLine(ESP.ESP.ESP.'$conn->exec("DELETE FROM system_group_program WHERE system_program_id IN (SELECT id FROM system_program WHERE controller = \'{$controller}\')");');
        $this->addLine(ESP.ESP.ESP.'$conn->exec("DELETE FROM system_program WHERE controller = \'{$controller}\'");');
        $this->addLine(ESP.ESP.'}');
        $this->addBlankLine();
        $this->addLine(ESP.ESP.'TTransaction::close();');
        $this->addLine(ESP.'}');
        $this->addLine('}');

        return $this->showContent($print);
    }
}
