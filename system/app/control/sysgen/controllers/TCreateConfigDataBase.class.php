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
        $this->addLine(ESP.'// ,"slog" => "SystemSqlLogService" // Opcional (adianti-log): exige app/config/log.php');
        $this->addLine('];');
        if ($print) {
            echo $this->getLinesString();
        } else {
            return $this->getLinesString();
        }
    }
}
