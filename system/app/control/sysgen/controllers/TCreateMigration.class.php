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
 * Gera uma Migration PHP inicial de esquema (FormDinMigration) com snapshot DDL
 * das tabelas selecionadas no SysGenAd, seguindo a skill adianti-migration.
 */
class TCreateMigration extends TCreateFileContent
{
    private $migrationVersion = 'V002';
    private $actionName = 'CreateInitialSchema';
    private $databaseName = 'maindatabase';
    private $tablesSchema = [];

    public function __construct()
    {
        parent::__construct();
        $this->updateFileName();
        $path = TGeneratorHelper::getPathNewSystem().DS.'app'.DS.'database'.DS.'migrations';
        $this->setFilePath($path);
    }
    //--------------------------------------------------------------------------------------
    private function updateFileName()
    {
        $this->setFileName($this->getClassName().'.php');
    }
    public function getClassName()
    {
        return $this->migrationVersion.$this->actionName;
    }
    public function setMigrationVersion($version)
    {
        $this->migrationVersion = (string) $version;
        $this->updateFileName();
    }
    public function getMigrationVersion()
    {
        return $this->migrationVersion;
    }
    public function setDatabaseName($databaseName)
    {
        $this->databaseName = (string) $databaseName;
    }
    public function getDatabaseName()
    {
        return $this->databaseName;
    }
    //--------------------------------------------------------------------------------------
    /**
     * Adiciona a definição de uma tabela (nome e propriedades das colunas) ao snapshot DDL.
     *
     * @param string $tableName
     * @param array $listColumnsProperties
     * @return void
     */
    public function addTableSchema($tableName, $listColumnsProperties)
    {
        TGeneratorHelper::validateListColumnsProperties($listColumnsProperties);
        $this->tablesSchema[strtolower((string) $tableName)] = $listColumnsProperties;
    }
    public function getTablesSchema()
    {
        return $this->tablesSchema;
    }
    //--------------------------------------------------------------------------------------
    protected function mapSqlColumnDefinition($colName, $dataType, $isPk, $charMax, $required)
    {
        $type = strtoupper((string) $dataType);
        if ($type === '' || $type === 'VARCHAR' || $type === 'NVARCHAR') {
            $len = (!empty($charMax) && is_numeric($charMax)) ? (int) $charMax : 255;
            $sqlType = "VARCHAR({$len})";
        } elseif (in_array($type, ['INT', 'INTEGER', 'BIGINT', 'SMALLINT'], true)) {
            $sqlType = $type;
        } elseif (in_array($type, ['DECIMAL', 'NUMERIC'], true)) {
            $sqlType = 'DECIMAL(15,2)';
        } else {
            $sqlType = $type;
        }

        if ($isPk) {
            return "{$colName} {$sqlType} PRIMARY KEY";
        }
        $nullability = (strtolower((string) $required) === 'true') ? 'NOT NULL' : 'NULL';
        return "{$colName} {$sqlType} {$nullability}";
    }
    //--------------------------------------------------------------------------------------
    public function show($print = false)
    {
        $className = $this->getClassName();
        $version = $this->getMigrationVersion();
        $systemVersion = (string) TSysgenSession::getValue('GEN_SYSTEM_VERSION');
        $systemVersion = $systemVersion !== '' ? $systemVersion : '1.0.0';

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
        $this->addLine(ESP.ESP."return 'Snapshot inicial de tabelas gerado pelo SysGenAd';");
        $this->addLine(ESP.'}');
        $this->addBlankLine();
        $this->addLine(ESP.'public function getDatabase(): string');
        $this->addLine(ESP.'{');
        $this->addLine(ESP.ESP."return '".$this->databaseName."';");
        $this->addLine(ESP.'}');
        $this->addBlankLine();
        $this->addLine(ESP.'public function getSystemVersion(): string');
        $this->addLine(ESP.'{');
        $this->addLine(ESP.ESP."return '".$systemVersion."';");
        $this->addLine(ESP.'}');
        $this->addBlankLine();

        // up()
        $this->addLine(ESP.'public function up(): void');
        $this->addLine(ESP.'{');
        $this->addLine(ESP.ESP.'TTransaction::open($this->getDatabase());');
        foreach ($this->tablesSchema as $tableName => $props) {
            $cols = $props['COLUMN_NAME'] ?? [];
            $defs = [];
            foreach ($cols as $idx => $colName) {
                $dataType = $props['DATA_TYPE'][$idx] ?? 'VARCHAR';
                $charMax  = $props['CHAR_MAX'][$idx] ?? null;
                $required = $props['REQUIRED'][$idx] ?? 'false';
                $defs[] = $this->mapSqlColumnDefinition($colName, $dataType, $idx === 0, $charMax, $required);
            }
            $ddl = 'CREATE TABLE '.$tableName.' ('.implode(', ', $defs).')';
            $this->addBlankLine();
            $this->addLine(ESP.ESP."if (!\$this->tableExists('".$tableName."')) {");
            $this->addLine(ESP.ESP.ESP.'$this->executeSql("'.$ddl.'");');
            $this->addLine(ESP.ESP.'}');
        }
        $this->addBlankLine();
        $this->addLine(ESP.ESP.'TTransaction::close();');
        $this->addLine(ESP.'}');
        $this->addBlankLine();

        // down()
        $this->addLine(ESP.'public function down(): void');
        $this->addLine(ESP.'{');
        $this->addLine(ESP.ESP.'TTransaction::open($this->getDatabase());');
        $reversedTables = array_reverse(array_keys($this->tablesSchema));
        foreach ($reversedTables as $tableName) {
            $this->addLine(ESP.ESP."if (\$this->tableExists('".$tableName."')) {");
            $this->addLine(ESP.ESP.ESP.'$this->executeSql("DROP TABLE '.$tableName.'");');
            $this->addLine(ESP.ESP.'}');
        }
        $this->addLine(ESP.ESP.'TTransaction::close();');
        $this->addLine(ESP.'}');
        $this->addLine('}');

        return $this->showContent($print);
    }
}
