<?php
/**
 * SysGen - System Generator with Formdin Framework
 * Download Formdin Framework: https://github.com/bjverde/formDin
 *
 * @author  Bjverde <bjverde@yahoo.com.br>
 * @license https://github.com/bjverde/sysgen/blob/master/LICENSE GPL-3.0
 * @link    https://github.com/bjverde/sysgen
 *
 * PHP Version 7.1
 */

class TCreateModel extends TCreateFileContent
{
    private $tableName;
    private $aColumns = array();
    private $keyColumnName;
    private $tableSchema;
    private $charParam = '?';
    private $listColumnsProperties;
    private $tableType = null;
    private $listInverseFks = null;

    /**
     * Create file Model from a table info
     * @param string $pathFolder   - folder path to create file
     * @param string $tableName    - table name
     * @param array $listColumnsProperties
     */
    public function __construct($pathFolder, $tableName, $listColumnsProperties)
    {
        $tableName = strtolower($tableName);
        $this->setTableName($tableName);
        $this->setFileName(TGeneratorHelper::toPascalCase($tableName).'.php');
        $this->setFilePath($pathFolder);
        $this->setListColumnsProperties($listColumnsProperties);
        $this->configArrayColumns();
    }
    //-----------------------------------------------------------------------------------
    public function setTableName($strTableName)
    {
        $this->tableName = $strTableName;
    }
    public function getTableName()
    {
        return $this->tableName;
    }
    //------------------------------------------------------------------------------------
    public function getClassName()
    {
        return TGeneratorHelper::toPascalCase($this->getTableName());
    }
    //------------------------------------------------------------------------------------
    public function getKeyColumnName()
    {
        return $this->keyColumnName;
    }
    //------------------------------------------------------------------------------------
    public function setTableSchema($tableSchema)
    {
        return $this->tableSchema = $tableSchema;
    }
    public function getTableSchema()
    {
        return $this->tableSchema;
    }
    public function hasSchema()
    {
        $result = '';
        if (!empty($this->getTableSchema())) {
            $result = $this->getTableSchema().'.';
        }
        return $result;
    }
    //------------------------------------------------------------------------------------
    public function setTableType($tableType)
    {
        $this->tableType = $tableType;
    }
    public function getTableType()
    {
        return $this->tableType;
    }
    //------------------------------------------------------------------------------------
    public function setListInverseFks($listInverseFks)
    {
        $this->listInverseFks = $listInverseFks;
    }
    public function getListInverseFks()
    {
        if (is_array($this->listInverseFks)) {
            return $this->listInverseFks;
        }
        return $this->extractInverseFksFromSession();
    }
    //------------------------------------------------------------------------------------
    public function getCharParam()
    {
        return $this->charParam;
    }
    //------------------------------------------------------------------------------------
    public function addColumn($strColumnName)
    {
        if (!in_array($strColumnName, $this->aColumns)) {
            $this->aColumns[] = $strColumnName;
        }
    }
    //--------------------------------------------------------------------------------------
    public function getColumns()
    {
        return $this->aColumns;
    }
    //--------------------------------------------------------------------------------------
    public function getColumnsWithOutPkTable()
    {
        $listColumns = array();
        foreach ($this->getColumns() as $v) {
            if (strtolower($v) != strtolower($this->keyColumnName)) {
                $listColumns[] = $v;
            }
        }
        return $listColumns;
    }
    //--------------------------------------------------------------------------------------
    public function setListColumnsProperties($listColumnsProperties)
    {
        TGeneratorHelper::validateListColumnsProperties($listColumnsProperties);
        $this->listColumnsProperties = $listColumnsProperties;
    }
    public function getListColumnsProperties()
    {
        return $this->listColumnsProperties;
    }
    //--------------------------------------------------------------------------------------
    protected function configArrayColumns()
    {
        $listColumnsProperties = $this->getListColumnsProperties();
        $listColumns = $listColumnsProperties['COLUMN_NAME'];
        $this->keyColumnName = $listColumns[0];
        foreach ($listColumns as $v) {
            $this->addColumn($v);
        }
    }
    //--------------------------------------------------------------------------------------
    public function getColumnPKeyPropertieFormDinType()
    {
        $PKeyName = $this->getKeyColumnName();
        $listColuns = $this->getColumns();
        $key = ArrayHelper::array_keys2($listColuns, $PKeyName, true);
        $formDinType = null;
        if (is_array($key) && !empty($key)) {
            $formDinType = $this->getColumnsPropertieFormDinType($key[0]);
        }
        return $formDinType;
    }

    private function getColumnsPropertieFormDinType($key)
    {
        $result = null;
        if (ArrayHelper::has(TCreateForm::FORMDIN_TYPE_COLUMN_NAME, $this->listColumnsProperties)) {
            $result = strtoupper((string) $this->listColumnsProperties[TCreateForm::FORMDIN_TYPE_COLUMN_NAME][$key]);
        }
        return $result;
    }

    private function getColumnProperty($propName, $key)
    {
        if (ArrayHelper::has($propName, $this->listColumnsProperties)
            && isset($this->listColumnsProperties[$propName][$key])) {
            return $this->listColumnsProperties[$propName][$key];
        }
        return null;
    }

    private function isView()
    {
        return strtoupper((string) $this->getTableType()) === TableInfo::TB_TYPE_VIEW;
    }

    private function detectIdPolicy()
    {
        $pkType = $this->getColumnPKeyPropertieFormDinType();
        if ($pkType === TCreateFormGeneric::FORMDIN_TYPE_TEXT) {
            return 'uuid';
        }
        $dataType = strtolower((string) $this->getColumnProperty('DATA_TYPE', 0));
        if (in_array($dataType, ['uuid', 'char', 'varchar', 'uniqueidentifier'], true)) {
            return 'uuid';
        }
        return 'serial';
    }

    /**
     * Detecta colunas de auditoria e unidade presentes na tabela.
     *
     * @return array<string, string> Mapa constante => nome real da coluna
     */
    private function detectAuditColumns()
    {
        $candidates = [
            'CREATEDBY' => ['created_by', 'created_by_user_id'],
            'CREATEDAT' => ['created_at'],
            'UPDATEDBY' => ['updated_by', 'updated_by_user_id'],
            'UPDATEDAT' => ['updated_at'],
            'DELETEDBY' => ['deleted_by', 'deleted_by_user_id'],
            'DELETEDAT' => ['deleted_at'],
            'CREATEDIN' => ['system_unit_id', 'created_by_unit_id'],
        ];

        $found = [];
        foreach ($this->getColumns() as $col) {
            $lower = strtolower($col);
            foreach ($candidates as $constName => $aliases) {
                if (!isset($found[$constName]) && in_array($lower, $aliases, true)) {
                    $found[$constName] = $col;
                }
            }
        }

        // DELETEDBY só funciona em conjunto com DELETEDAT (Soft Delete)
        if (!isset($found['DELETEDAT'])) {
            unset($found['DELETEDBY']);
        }

        return $found;
    }

    /**
     * Extrai metadados de chaves estrangeiras (N:1) a partir de listColumnsProperties.
     *
     * @return array<int, array<string, mixed>>
     */
    private function extractForeignKeys()
    {
        $fks = [];
        $usedRelNames = [];
        $columns = $this->getColumns();

        foreach ($columns as $idx => $col) {
            $keyType = $this->getColumnProperty(TableInfo::KEY_TYPE, $idx);
            $refTable = $this->getColumnProperty('REFERENCED_TABLE_NAME', $idx);
            if ($keyType === TableInfo::KEY_TYPE_FK && !empty($refTable)) {
                $refCol = $this->getColumnProperty('REFERENCED_COLUMN_NAME', $idx);
                $refCol = !empty($refCol) ? $refCol : 'id';
                $relName = $this->resolveRelationName($col, $refTable, $usedRelNames);
                $usedRelNames[] = $relName;

                $fks[] = [
                    'column'    => $col,
                    'refTable'  => $refTable,
                    'refClass'  => TGeneratorHelper::toPascalCase($refTable),
                    'refColumn' => $refCol,
                    'relName'   => $relName,
                    'isSelf'    => (strtolower($refTable) === strtolower($this->getTableName())),
                ];
            }
        }

        return $fks;
    }

    private function resolveRelationName($colName, $refTable, $usedRelNames)
    {
        $lowerCol = strtolower($colName);
        if (preg_match('/_id$/', $lowerCol)) {
            $base = preg_replace('/_id$/', '', $lowerCol);
        } else {
            $base = strtolower($refTable);
        }

        if ($base === $lowerCol || in_array($base, $usedRelNames, true)) {
            $base = $lowerCol.'_obj';
        }
        return $base;
    }

    /**
     * Extrai FKs reversas (tabelas filhas que apontam para esta tabela) da sessão do SysGen.
     *
     * @return array<int, array<string, string>>
     */
    private function extractInverseFksFromSession()
    {
        $inverse = [];
        $fkSession = TSysgenSession::getValue(TableInfo::FK_FIELDS_TABLE_SELECTED);
        if (!is_array($fkSession) || empty($fkSession[TableInfo::TABLE_NAME])) {
            return $inverse;
        }

        $currentTable = strtolower($this->getTableName());
        foreach ($fkSession[TableInfo::TABLE_NAME] as $idx => $childTable) {
            $refTable = $fkSession['REFERENCED_TABLE_NAME'][$idx] ?? null;
            $childCol = $fkSession[TableInfo::COLUMN_NAME][$idx] ?? null;
            if (!empty($refTable) && !empty($childCol) && strtolower($refTable) === $currentTable) {
                $inverse[] = [
                    'TABLE_NAME'  => $childTable,
                    'COLUMN_NAME' => $childCol,
                ];
            }
        }

        return $inverse;
    }

    /**
     * Ordena atributos conforme PessoaExample.php:
     * 1) FKs de domínio -> 2) Campos normais -> 3) CREATEDIN -> 4) Timestamps -> 5) Auditoria BY
     *
     * @param array<string, string> $auditCols
     * @param array<int, array<string, mixed>> $fks
     * @return array<int, string>
     */
    private function getOrderedAttributes($auditCols, $fks)
    {
        $fkColsLower = array_map(function ($fk) {
            return strtolower($fk['column']);
        }, $fks);

        $createdInCol = isset($auditCols['CREATEDIN']) ? strtolower($auditCols['CREATEDIN']) : null;
        $timestampOrder = ['CREATEDAT', 'UPDATEDAT', 'DELETEDAT'];
        $userByOrder = ['CREATEDBY', 'UPDATEDBY', 'DELETEDBY'];

        $specialColsLower = [];
        foreach ($auditCols as $col) {
            $specialColsLower[] = strtolower($col);
        }

        $domainFks = [];
        $normalCols = [];

        foreach ($this->getColumnsWithOutPkTable() as $col) {
            $lower = strtolower($col);
            if (in_array($lower, $specialColsLower, true)) {
                continue;
            }
            if (in_array($lower, $fkColsLower, true)) {
                $domainFks[] = $col;
            } else {
                $normalCols[] = $col;
            }
        }

        $ordered = array_merge($domainFks, $normalCols);
        if ($createdInCol !== null) {
            $ordered[] = $auditCols['CREATEDIN'];
        }
        foreach ($timestampOrder as $key) {
            if (isset($auditCols[$key])) {
                $ordered[] = $auditCols[$key];
            }
        }
        foreach ($userByOrder as $key) {
            if (isset($auditCols[$key])) {
                $ordered[] = $auditCols[$key];
            }
        }

        return $ordered;
    }

    private function addAuditConstants($auditCols)
    {
        $comments = [
            'CREATEDBY' => ' // Auditoria automática de usuário que incluiu o registro',
            'CREATEDAT' => ' // Auditoria automática de data e hora de inclusão do registro',
            'UPDATEDBY' => ' // Auditoria automática de usuário que alterou o registro',
            'UPDATEDAT' => ' // Auditoria automática de data e hora de alteração do registro',
            'DELETEDBY' => ' // Auditoria automática de usuário que excluiu o registro (softdelete)',
            'DELETEDAT' => ' // Auditoria automática de data e hora de exclusão do registro (softdelete)',
        ];

        $hasUserAudit = false;
        $hasAuditBlock = false;
        foreach (['CREATEDBY', 'CREATEDAT', 'UPDATEDBY', 'UPDATEDAT', 'DELETEDBY', 'DELETEDAT'] as $constName) {
            if (isset($auditCols[$constName])) {
                if (!$hasAuditBlock) {
                    $this->addBlankLine();
                    $hasAuditBlock = true;
                }
                if (in_array($constName, ['CREATEDBY', 'UPDATEDBY', 'DELETEDBY'], true)) {
                    $hasUserAudit = true;
                }
                $pad = str_pad($constName, 11, ' ');
                $this->addLine(ESP.'const '.$pad.'= \''.$auditCols[$constName].'\';'.$comments[$constName]);
            }
        }

        if (isset($auditCols['CREATEDIN']) || $hasUserAudit) {
            $this->addBlankLine();
        }
        if (isset($auditCols['CREATEDIN'])) {
            $this->addLine(ESP.'const CREATEDIN  = \''.$auditCols['CREATEDIN'].'\'; // Grava TSession::getValue(\'userunitid\') no INSERT');
        }
        if ($hasUserAudit) {
            $this->addLine(ESP.'//const USERBYATT  = \'userid\';       // \'userid\' (padrão) | \'login\' | \'usercustomcode\'');
        }
    }

    private function addForeignKeyProperties($fks)
    {
        if (empty($fks)) {
            return;
        }
        $this->addBlankLine();
        foreach ($fks as $fk) {
            if ($fk['isSelf']) {
                $this->addLine(ESP.'private ?'.$fk['refClass'].' $'.$fk['relName'].' = null;');
            } else {
                $this->addLine(ESP.'private '.$fk['refClass'].' $'.$fk['relName'].';');
            }
        }
    }

    private function addForeignKeyMethods($fks)
    {
        foreach ($fks as $fk) {
            $rel = $fk['relName'];
            $col = $fk['column'];
            $refClass = $fk['refClass'];
            $refCol = $fk['refColumn'];

            $this->addBlankLine();
            if ($fk['isSelf']) {
                $this->addLine(ESP.'public function set_'.$rel.'(?'.$refClass.' $object)');
                $this->addLine(ESP.'{');
                $this->addLine(ESP.ESP.'if ($object !== null && $object->'.$refCol.' === $this->'.$this->keyColumnName.' && $this->'.$this->keyColumnName.' !== null) {');
                $this->addLine(ESP.ESP.ESP.'throw new Exception(\'Um registro não pode referenciar a si mesmo.\');');
                $this->addLine(ESP.ESP.'}');
                $this->addLine(ESP.ESP.'$this->'.$rel.' = $object;');
                $this->addLine(ESP.ESP.'$this->'.$col.' = $object ? $object->'.$refCol.' : null;');
                $this->addLine(ESP.'}');
                $this->addBlankLine();
                $this->addLine(ESP.'public function get_'.$rel.'()');
                $this->addLine(ESP.'{');
                $this->addLine(ESP.ESP.'if (empty($this->'.$rel.') && !empty($this->'.$col.')) {');
                $this->addLine(ESP.ESP.ESP.'$this->'.$rel.' = new '.$refClass.'($this->'.$col.');');
                $this->addLine(ESP.ESP.'}');
                $this->addLine(ESP.ESP.'return $this->'.$rel.';');
                $this->addLine(ESP.'}');
            } else {
                $this->addLine(ESP.'public function set_'.$rel.'('.$refClass.' $object)');
                $this->addLine(ESP.'{');
                $this->addLine(ESP.ESP.'$this->'.$rel.' = $object;');
                $this->addLine(ESP.ESP.'$this->'.$col.' = $object->'.$refCol.';');
                $this->addLine(ESP.'}');
                $this->addBlankLine();
                $this->addLine(ESP.'public function get_'.$rel.'()');
                $this->addLine(ESP.'{');
                $this->addLine(ESP.ESP.'if (empty($this->'.$rel.')) {');
                $this->addLine(ESP.ESP.ESP.'$this->'.$rel.' = new '.$refClass.'($this->'.$col.');');
                $this->addLine(ESP.ESP.'}');
                $this->addLine(ESP.ESP.'return $this->'.$rel.';');
                $this->addLine(ESP.'}');
            }
        }
    }

    private function addInverseCollectionMethods($inverseFks)
    {
        foreach ($inverseFks as $inv) {
            $childClass = TGeneratorHelper::toPascalCase($inv['TABLE_NAME']);
            $childCol = $inv['COLUMN_NAME'];
            $pk = $this->keyColumnName;

            $this->addBlankLine();
            $this->addLine(ESP.'public function get'.$childClass.'s()');
            $this->addLine(ESP.'{');
            $this->addLine(ESP.ESP.'$criteria = new TCriteria;');
            $this->addLine(ESP.ESP.'$criteria->add(new TFilter(\''.$childCol.'\', \'=\', $this->'.$pk.'));');
            $this->addLine(ESP.ESP.'return '.$childClass.'::getObjects($criteria);');
            $this->addLine(ESP.'}');
        }
    }

    private function addDeleteDependenciesMethod($inverseFks)
    {
        if (empty($inverseFks) || $this->isView()) {
            return;
        }
        $pk = $this->keyColumnName;
        $this->addBlankLine();
        $this->addLine(ESP.'public function delete($id = NULL)');
        $this->addLine(ESP.'{');
        $this->addLine(ESP.ESP.'$id = isset($id) ? $id : $this->'.$pk.';');
        foreach ($inverseFks as $inv) {
            $childClass = TGeneratorHelper::toPascalCase($inv['TABLE_NAME']);
            $childCol = $inv['COLUMN_NAME'];
            $this->addLine(ESP.ESP.'parent::checkDependencies(\''.$childClass.'\', \''.$childCol.'\', $id, \''.$childClass.'\');');
        }
        $this->addLine(ESP.ESP.'parent::delete($id);');
        $this->addLine(ESP.'}');
    }

    //--------------------------------------------------------------------------------------
    public function addFieldRecord($esp, $orderedCols = null)
    {
        $cols = is_array($orderedCols) ? $orderedCols : $this->getColumnsWithOutPkTable();
        foreach ($cols as $v) {
            $this->addLine($esp."parent::addAttribute('".$v."');");
        }
    }
    //--------------------------------------------------------------------------------------
    public function show($print = false)
    {
        $isView = $this->isView();
        $auditCols = $isView ? [] : $this->detectAuditColumns();
        $fks = $this->extractForeignKeys();
        $inverseFks = $isView ? [] : $this->getListInverseFks();
        $orderedCols = $this->getOrderedAttributes($auditCols, $fks);

        $this->setLinesArrayBranco();
        $this->addLine('<?php');
        $this->addSysGenHeaderNote();
        $this->addLine('class '.$this->getClassName().' extends TRecord');
        $this->addLine('{');
        $this->addLine(ESP.'const TABLENAME  = \''.$this->getTableName().'\';');
        $this->addLine(ESP.'const PRIMARYKEY = \''.$this->keyColumnName.'\';');
        $this->addLine(ESP.'const IDPOLICY   = \''.$this->detectIdPolicy().'\'; // {max, serial, uuid, uuid7}');

        if (!$isView) {
            $this->addAuditConstants($auditCols);
            $this->addBlankLine();
            if (TCreateConfigDataBase::isAuditLogsEnabled()) {
                $this->addLine(ESP.'use SystemChangeLogTrait; // Registra INSERT, UPDATE e DELETE/Soft Delete em system_change_log');
            } else {
                $this->addLine(ESP.'//use SystemChangeLogTrait; // Registra INSERT, UPDATE e DELETE/Soft Delete em system_change_log');
            }
        }

        $this->addForeignKeyProperties($fks);

        $this->addBlankLine();
        $this->addLine(ESP.'public function __construct($id = NULL, $callObjectLoad = TRUE)');
        $this->addLine(ESP.'{');
        $this->addLine(ESP.ESP.'parent::__construct($id, $callObjectLoad);');
        $this->addFieldRecord(ESP.ESP, $orderedCols);
        $this->addLine(ESP.'}');

        $this->addForeignKeyMethods($fks);
        $this->addInverseCollectionMethods($inverseFks);
        $this->addDeleteDependenciesMethod($inverseFks);

        $this->addLine('}');
        return $this->showContent($print);
    }
    //--------------------------------------------------------------------------------------
    /**
     * Returns the number of parameters
     *
     * @return string
     */
    public function getParams()
    {
        $cols = $this->getColumns();
        $qtd = count($cols);
        $result = '';
        for ($i = 1; $i <= $qtd; $i++) {
            if ($cols[$i-1] != strtolower($this->keyColumnName)) {
                $result .= ($result=='') ? '' : ',';
                $result.='?';
            }
        }
        return $result;
    }
    //--------------------------------------------------------------------------------------
    public function removeUnderline($txt)
    {
        $len = strlen((string) $txt);
        for ($i = $len-1; $i >= 0; $i--) {
            if ($txt[$i] === '_') {
                $len--;
                $txt = substr_replace($txt, '', $i, 1);
                if ($i != $len) {
                    $txt[$i] = strtoupper($txt[$i]);
                }
            }
        }
        return $txt;
    }
}
