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

class TCreateConfigDataBase extends TCreateFileContent
{

    public function __construct()
    {
        parent::__construct();
        $this->setFileName('maindatabase.php');
        $path = TGeneratorHelper::getPathNewSystem().DS.'app'.DS.'config';
        $this->setFilePath($path);
    }
    //--------------------------------------------------------------------------------------
    public static function isAuditLogsEnabled()
    {
        return TSysgenSession::getValue(TableInfo::GEN_ENABLE_AUDIT_LOGS) === 'Y';
    }
    //--------------------------------------------------------------------------------------
    public function show($print = false)
    {
        $this->setLinesArrayBranco();
        $this->addLine('<?php');
        $this->addSysGenHeaderNote();
        $dbms = $_SESSION[APPLICATION_NAME]['DBMS'] ?? [];
        $this->addLine('return [');
        $this->addLine(ESP.' "host" => "'.($dbms['HOST'] ?? '').'"');
        $this->addLine(ESP.',"port" => "'.($dbms['PORT'] ?? '').'"');
        $this->addLine(ESP.',"name" => "'.($dbms['DATABASE'] ?? '').'"');
        $this->addLine(ESP.',"user" => "'.($dbms['USER'] ?? '').'"');
        $this->addLine(ESP.',"pass" => "'.($dbms['PASSWORD'] ?? '').'"');
        $this->addLine(ESP.',"type" => "'.($dbms['TYPE'] ?? '').'"');
        $this->addLine(ESP.',"prep" => "1"');
        $this->addLine(ESP.',"char" => "utf8mb4"');
        $this->addLine(ESP.',"zone" => "America/Sao_Paulo"');
        if (self::isAuditLogsEnabled()) {
            $this->addLine(ESP.',"slog" => "SystemSqlLogService"');
        } else {
            $this->addLine(ESP.'// ,"slog" => "SystemSqlLogService" // Opcional (adianti-log): exige app/config/log.php');
        }
        $this->addLine('];');
        if ($print) {
            echo $this->getLinesString();
        } else {
            return $this->getLinesString();
        }
    }
    //--------------------------------------------------------------------------------------
    /**
     * Gera o conteúdo de app/config/log.php (conexão dedicada 'log' conforme adianti-log).
     *
     * @param bool $print
     * @return string|void
     */
    public function showLogConfig($print = false)
    {
        $dbms = $_SESSION[APPLICATION_NAME]['DBMS'] ?? [];
        $type = strtolower((string) ($dbms['TYPE'] ?? ''));
        $isSqlite = ($type === '' || $type === 'sqlite');
        $dbName = $isSqlite
            ? 'app/database/log.db'
            : (!empty($dbms['DATABASE']) ? $dbms['DATABASE'].'_log' : 'log');

        $this->setLinesArrayBranco();
        $this->addLine('<?php');
        $this->addSysGenHeaderNote();
        $this->addLine('return [');
        $this->addLine(ESP.' "host" => "'.($isSqlite ? '' : ($dbms['HOST'] ?? '')).'"');
        $this->addLine(ESP.',"port" => "'.($isSqlite ? '' : ($dbms['PORT'] ?? '')).'"');
        $this->addLine(ESP.',"name" => "'.$dbName.'"');
        $this->addLine(ESP.',"user" => "'.($isSqlite ? '' : ($dbms['USER'] ?? '')).'"');
        $this->addLine(ESP.',"pass" => "'.($isSqlite ? '' : ($dbms['PASSWORD'] ?? '')).'"');
        $this->addLine(ESP.',"type" => "'.($isSqlite ? 'sqlite' : ($dbms['TYPE'] ?? '')).'"');
        $this->addLine(ESP.',"prep" => "1"');
        $this->addLine(ESP.',"char" => "utf8mb4"');
        $this->addLine(ESP.',"zone" => "America/Sao_Paulo"');
        $this->addLine('];');
        return $this->showContent($print);
    }
    //--------------------------------------------------------------------------------------
    /**
     * Gera o conteúdo de app/config/permission.php (conexão 'permission' conforme adianti-permission).
     *
     * @param bool $print
     * @return string|void
     */
    public function showPermissionConfig($print = false)
    {
        $dbms = $_SESSION[APPLICATION_NAME]['DBMS'] ?? [];
        $type = strtolower((string) ($dbms['TYPE'] ?? ''));
        $isSqlite = ($type === '' || $type === 'sqlite');
        $dbName = $isSqlite
            ? 'app/database/permission.db'
            : (!empty($dbms['DATABASE']) ? $dbms['DATABASE'] : 'permission');

        $this->setLinesArrayBranco();
        $this->addLine('<?php');
        $this->addSysGenHeaderNote();
        $this->addLine('return [');
        $this->addLine(ESP.' "host" => "'.($isSqlite ? '' : ($dbms['HOST'] ?? '')).'"');
        $this->addLine(ESP.',"port" => "'.($isSqlite ? '' : ($dbms['PORT'] ?? '')).'"');
        $this->addLine(ESP.',"name" => "'.$dbName.'"');
        $this->addLine(ESP.',"user" => "'.($isSqlite ? '' : ($dbms['USER'] ?? '')).'"');
        $this->addLine(ESP.',"pass" => "'.($isSqlite ? '' : ($dbms['PASSWORD'] ?? '')).'"');
        $this->addLine(ESP.',"type" => "'.($isSqlite ? 'sqlite' : ($dbms['TYPE'] ?? '')).'"');
        $this->addLine(ESP.',"prep" => "1"');
        $this->addLine(ESP.',"char" => "utf8mb4"');
        $this->addLine(ESP.',"zone" => "America/Sao_Paulo"');
        $this->addLine('];');
        return $this->showContent($print);
    }
    //--------------------------------------------------------------------------------------
    public function saveLogConfig()
    {
        $dir = $this->getFilePath();
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        return file_put_contents($dir.DS.'log.php', $this->showLogConfig(false)) !== false;
    }
    //--------------------------------------------------------------------------------------
    public function savePermissionConfig()
    {
        $dir = $this->getFilePath();
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        return file_put_contents($dir.DS.'permission.php', $this->showPermissionConfig(false)) !== false;
    }
}
