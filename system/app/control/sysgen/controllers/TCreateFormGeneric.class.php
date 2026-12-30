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

class TCreateFormGeneric extends TCreateFileContent
{
    private $formId;
    private $formTitle;
    private $primaryKeyTable;
    private $tableRef;
    private $tableRefClass;
    private $tableRefClassForm;
    private $tableRefDAO;
    private $tableRefVO;
    private $listColumnsName;
    private $lines;
    private $gridType;
    private $gridTypeFormList;
    private $listColumnsProperties;
    private $tableType = null;
    private $databaseManagementSystem  = null;
    private $dtView;
    private $dtDb;
    private $formStyle = null;
    private $referencedTablesColumns = [];
    
    const FORMDIN_TYPE_DATE = 'DATE';
    const FORMDIN_TYPE_DATETIME = 'DATETIME';
    const FORMDIN_TYPE_TEXT = 'TEXT';
    const FORMDIN_TYPE_NUMBER = 'NUMBER';
    const FORMDIN_TYPE_COLUMN_NAME = 'FORMDIN_TYPE';    
    
    const FORM_FKTYPE_SELECT = 'SELECT';
    const FORM_FKTYPE_AUTOCOMPLETE = 'AUTOCOMPLETE';
    const FORM_FKTYPE_ONSEARCH = 'ONSEARCH';
    const FORM_FKTYPE_AUTOSEARCH = 'AUTOSEARCH';
    const FORM_FKTYPE_SELECTCRUD = 'SELECTCRUD';

    const CHAR_MAX_TEXT_FIELD = 101;

    /**
     * Create file FROM form a table info
     * @param string $pathFolder   - folder path to create file
     * @param string $tableName    - table name
     * @param array $listColumnsProperties
     */
    public function __construct($pathFolder ,$tableName ,$listColumnsProperties)
    {
        $tableName = strtolower($tableName);
        $this->setFormTitle($tableName);
        $this->setTableRef($tableName);
        $this->setFileName($this->getTableRefClassForm().'.php');
        $this->setFilePath($pathFolder);
        $this->setListColumnsProperties($listColumnsProperties);
        $this->configArrayColumns();
        
    }
    //--------------------------------------------------------------------------------------
    public function setFormTitle($formTitle)
    {
        $formTitle = ( !empty($formTitle) ) ? $formTitle : "titulo";
        $this->formTitle    = $formTitle;
    }
    //--------------------------------------------------------------------------------------
    public function getFormTitle()
    {
        return $this->formTitle;
    }
    //--------------------------------------------------------------------------------------
    public function getFormFileName()
    {
        return $this->getFileName();
    }
    //--------------------------------------------------------------------------------------
    public function setPrimaryKeyTable($primaryKeyTable)
    {
        $primaryKeyTable = ( !empty($primaryKeyTable) ) ?$primaryKeyTable : "id";
        $this->primaryKeyTable    = $primaryKeyTable;
    }
    //--------------------------------------------------------------------------------------
    public function getPrimaryKeyTable()
    {
        return strtoupper($this->primaryKeyTable);
    }
    //--------------------------------------------------------------------------------------
    public function getTableRefCC($tableRef)
    {
        return TGeneratorHelper::toPascalCase($tableRef);
    }
    //--------------------------------------------------------------------------------------
    public function getTableRefClassForm()
    {
        return $this->tableRefClassForm;
    }
    public function setTableRefClassForm($tableRefClassForm)
    {
        $this->tableRefClassForm = $tableRefClassForm;
    }
    //--------------------------------------------------------------------------------------
    public function getTableRefClass()
    {
        return $this->tableRefClass;
    }
    public function getTableRefVO()
    {
        return $this->tableRefVO;
    }
    public function getTableRef()
    {
        return $this->tableRef;
    }
    public function setTableRef($tableRef)
    {
        $this->tableRef      = strtolower($tableRef);
        $this->tableRefClass = $this->getTableRefCC($tableRef);
        $this->setTableRefClassForm( $this->getTableRefCC($tableRef).'Form' );
        $this->tableRefDAO   = $this->getTableRefCC($tableRef).'DAO';
        $this->tableRefVO    = $this->getTableRefCC($tableRef).'VO';
    }
    //--------------------------------------------------------------------------------------
    public function getFormId()
    {
        $this->formId    = 'form_'.$this->getTableRefClassForm();
        return $this->formId;
    }
    //--------------------------------------------------------------------------------------
    public function getListColunnsName()
    {
        return $this->listColumnsName;
    }
    public function setListColunnsName($listColumnsName)
    {
        array_shift($listColumnsName);
        //$this->listColumnsName = array_map('strtoupper', $listColumnsName); //FormDin4
        $this->listColumnsName = $listColumnsName; //FormDin5, Adianti é case sensitive
    }
    //--------------------------------------------------------------------------------------
    public function validateListColumnsName()
    {
        return isset($this->listColumnsName) && !empty($this->listColumnsName);
    }
    //--------------------------------------------------------------------------------------
    public function setGridType($gridType)
    {
        $gridType = ( !empty($gridType) ) ?$gridType : FormDinHelper::GRID_SIMPLE;
        $this->gridType = $gridType;
    }
    public function getGridType()
    {
        return $this->gridType;
    }
    //--------------------------------------------------------------------------------------
    public function setGridTypeFormList($gridTypeFormList)
    {
        $gridTypeFormList = ( !empty($gridTypeFormList) ) ?$gridTypeFormList : TableInfo::TP_GRID_FROM_LIST_AD;
        $this->gridTypeFormList = $gridTypeFormList;
    }
    public function getGridTypeFormList()
    {
        return $this->gridTypeFormList;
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
        $columnPrimaryKey = $listColumns[0];
        $this->setListColunnsName($listColumns);
        $this->setPrimaryKeyTable($columnPrimaryKey);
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
    public function setDatabaseManagementSystem($databaseManagementSystem)
    {
        return $this->databaseManagementSystem = $databaseManagementSystem;
    }
    public function getDatabaseManagementSystem()
    {
        return $this->databaseManagementSystem;
    }
    //------------------------------------------------------------------------------------
    public function setDtView($dtView)
    {
        return $this->dtView = $dtView;
    }
    public function getDtView()
    {
        $dtView = empty($this->dtView)?Message::MASK_DT_BR:$this->dtView;
        return $dtView;
    }
    //------------------------------------------------------------------------------------
    public function setDtDb($dtDb)
    {
        return $this->dtDb = $dtDb;
    }
    public function getDtDb()
    {
        $dtView = empty($this->dtDb)?Message::MASK_DT_ISO:$this->dtDb;
        return $dtView;
    }
    //--------------------------------------------------------------------------------------
    public function setFormStyle($formStyle)
    {
        $this->formStyle = $formStyle;
    }
    public function getFormStyle()
    {
        if (!empty($this->formStyle)) {
            return $this->formStyle;
        }
        $sessionStyle = TSysgenSession::getValue(TableInfo::TP_FORM_STYLE);
        return !empty($sessionStyle) ? $sessionStyle : TableInfo::TP_FORM_STYLE_FORMDIN;
    }
    public function isAdiantiFormStyle()
    {
        return $this->getFormStyle() === TableInfo::TP_FORM_STYLE_ADIANTI;
    }
    //--------------------------------------------------------------------------------------
    public static function isAutoAuditColumn($columnName)
    {
        $auditCols = [
            'created_at', 'updated_at', 'deleted_at',
            'created_by', 'updated_by', 'deleted_by',
            'created_by_user_id', 'updated_by_user_id', 'deleted_by_user_id',
            'system_unit_id', 'created_by_unit_id',
        ];
        return in_array(strtolower((string) $columnName), $auditCols, true);
    }
    //--------------------------------------------------------------------------------------
    protected function isBooleanColumn($key)
    {
        $dataType = strtolower((string) $this->getColumnsPropertieDataType($key));
        return in_array($dataType, ['bool', 'boolean', 'bit', 'tinyint(1)'], true);
    }
    //--------------------------------------------------------------------------------------
    public static function isImageColumn($columnName)
    {
        $lower = strtolower((string) $columnName);
        return (bool) preg_match('/(^|_)(foto|fotos|imagem|imagens|img|avatar|logo|banner|capa|icone|thumb|photo|photos|image|images)($|_)/', $lower);
    }
    //--------------------------------------------------------------------------------------
    public static function isMultiFileColumn($columnName)
    {
        $lower = strtolower((string) $columnName);
        return (bool) preg_match('/(^|_)(arquivos|anexos|fotos|imagens|documentos|images|files|attachments)($|_)/', $lower);
    }
    //--------------------------------------------------------------------------------------
    public static function isFileColumn($columnName)
    {
        $lower = strtolower((string) $columnName);
        if (self::isImageColumn($lower) || self::isMultiFileColumn($lower)) {
            return true;
        }
        return (bool) preg_match('/(^|_)(arquivo|anexo|documento|comprovante|pdf|path|file|url_arquivo)($|_)/', $lower);
    }
    //--------------------------------------------------------------------------------------
    public function getUploadColumns($omitAudit = true)
    {
        $uploadCols = [];
        if (!$this->validateListColumnsName()) {
            return $uploadCols;
        }
        foreach ($this->getListColunnsName() as $key => $colName) {
            if ($omitAudit && self::isAutoAuditColumn($colName)) {
                continue;
            }
            $colIdx      = $key + 1;
            $keyType     = $this->getColumnsPropertieKeyType($colIdx);
            $formDinType = $this->getColumnsPropertieFormDinType($colIdx);
            if ($keyType === TableInfo::KEY_TYPE_FK || $keyType === TableInfo::KEY_TYPE_PK) {
                continue;
            }
            if ($formDinType === self::FORMDIN_TYPE_TEXT && !$this->isBooleanColumn($colIdx) && self::isFileColumn($colName)) {
                $uploadCols[] = $colName;
            }
        }
        return $uploadCols;
    }
    //--------------------------------------------------------------------------------------
    protected function isDecimalColumn($key)
    {
        $dataType = strtolower((string) $this->getColumnsPropertieDataType($key));
        return in_array($dataType, ['decimal', 'numeric', 'float', 'double', 'real', 'money', 'smallmoney'], true);
    }
    //--------------------------------------------------------------------------------------
    protected function isRequiredColumn($key)
    {
        return strtolower((string) $this->getColumnsPropertieRequired($key)) === 'true';
    }
    //--------------------------------------------------------------------------------------
    protected function getRelationNameFromFk($colName, $refTable)
    {
        $lowerCol = strtolower((string) $colName);
        if (preg_match('/_id$/', $lowerCol)) {
            return preg_replace('/_id$/', '', $lowerCol);
        }
        return strtolower((string) $refTable);
    }
    //--------------------------------------------------------------------------------------
    protected function buildLabelExpression($label, $required = false)
    {
        $safeLabel = addslashes($label);
        if ($this->isAdiantiFormStyle()) {
            return "new TLabel('".$safeLabel."', null, '14px', null, '100%')";
        }
        $reqStr = $required ? 'true' : 'false';
        return "TFormDinLabelField::getObjTLabel('".$safeLabel."', ".$reqStr.")";
    }
    //--------------------------------------------------------------------------------------
    public function setReferencedTablesColumns(array $referencedTablesColumns)
    {
        $this->referencedTablesColumns = $referencedTablesColumns;
    }
    //--------------------------------------------------------------------------------------
    protected function getColumnsPropertieReferencedColumn($key)
    {
        $list = $this->getListColumnsProperties();
        if (isset($list['REFERENCED_COLUMN_NAME'][$key]) && !empty($list['REFERENCED_COLUMN_NAME'][$key])) {
            return $list['REFERENCED_COLUMN_NAME'][$key];
        }
        return 'id';
    }
    //--------------------------------------------------------------------------------------
    /**
     * Detecta automaticamente a melhor coluna descritiva da tabela referenciada para exibição
     * em TDBUniqueSearch / TDBCombo / TDataGridColumn, evitando hardcode de 'nome'.
     *
     * @param string     $refTable
     * @param array|null $refTableColumns
     * @return string
     */
    public function detectDisplayColumn($refTable, $refTableColumns = null)
    {
        $refLower = strtolower((string) $refTable);
        $tableCols = $refTableColumns;

        if ($tableCols === null && !empty($this->referencedTablesColumns)) {
            foreach ($this->referencedTablesColumns as $tblName => $cols) {
                if (strtolower((string) $tblName) === $refLower) {
                    $tableCols = $cols;
                    break;
                }
            }
        }

        if ($tableCols === null) {
            $sessionTables = TSysgenSession::getValue('FieldsTableSelected');
            if (is_array($sessionTables)) {
                foreach ($sessionTables as $tblMeta) {
                    $metaTableName = $tblMeta['TABLE_NAME'][0] ?? null;
                    if ($metaTableName !== null && strtolower((string) $metaTableName) === $refLower) {
                        $tableCols = $tblMeta;
                        break;
                    }
                }
            }
        }

        if (!is_array($tableCols) || empty($tableCols['COLUMN_NAME']) || !is_array($tableCols['COLUMN_NAME'])) {
            return 'nome';
        }

        $columns   = $tableCols['COLUMN_NAME'];
        $dataTypes = $tableCols['DATA_TYPE'] ?? [];

        // 1. Prioridade por nomes descritivos canônicos
        $priorityNames = [
            'nome', 'name', 'descricao', 'description', 'titulo', 'title',
            'razao_social', 'nome_fantasia', 'sigla', 'label',
        ];
        foreach ($priorityNames as $preferred) {
            foreach ($columns as $col) {
                if (strtolower((string) $col) === $preferred) {
                    return $col;
                }
            }
        }

        // 2. Prioridade por prefixos descritivos comuns (FormDin/legado)
        foreach ($columns as $col) {
            $lower = strtolower((string) $col);
            if (!self::isAutoAuditColumn($lower) && preg_match('/^(nm_|no_|ds_|de_|tx_)/', $lower)) {
                return $col;
            }
        }

        // 3. Primeira coluna textual (varchar/char/text) não-auditoria
        $textTypes = ['varchar', 'nvarchar', 'char', 'nchar', 'character varying', 'character', 'text', 'tinytext', 'mediumtext', 'string'];
        foreach ($columns as $idx => $col) {
            $lower = strtolower((string) $col);
            if (self::isAutoAuditColumn($lower)) {
                continue;
            }
            $type = strtolower((string) ($dataTypes[$idx] ?? ''));
            $baseType = preg_replace('/\(.*/', '', trim($type));
            if (in_array($baseType, $textTypes, true)) {
                return $col;
            }
        }

        return 'nome';
    }
    //--------------------------------------------------------------------------------------
    protected function buildFieldSpec($key, $columnName, $isSearchForm = false)
    {
        $varName     = '$'.strtolower($columnName);
        $formDinType = $this->getColumnsPropertieFormDinType($key);
        $charMax     = $this->getColumnsPropertieCharMax($key);
        $required    = !$isSearchForm && $this->isRequiredColumn($key);
        $label       = EasyLabel::convertLabel($columnName, $formDinType);
        $keyType     = $this->getColumnsPropertieKeyType($key);
        $refTable    = $this->getColumnsPropertieReferencedTable($key);

        $configs = [];
        $size = "'100%'";

        if ($keyType === TableInfo::KEY_TYPE_FK && !empty($refTable)) {
            $refClass   = $this->getTableRefCC($refTable);
            $refPk      = $this->getColumnsPropertieReferencedColumn($key);
            $refDisplay = $this->detectDisplayColumn($refTable);
            $fkScreen   = $this->getFkTypeScreenReferenced($key);
            if ($fkScreen === self::FORM_FKTYPE_SELECT) {
                $instantiation = $varName." = new TDBCombo('".$columnName."', 'maindatabase', '".$refClass."', '".$refPk."', '".$refDisplay."');";
                $configs[] = $varName.'->enableSearch();';
            } else {
                $instantiation = $varName." = new TDBUniqueSearch('".$columnName."', 'maindatabase', '".$refClass."', '".$refPk."', '".$refDisplay."');";
                $configs[] = $varName.'->setMinLength(2);';
                $configs[] = $varName."->setMask('{".$refPk."} - {".$refDisplay."}');";
            }
        } elseif ($this->isBooleanColumn($key)) {
            $instantiation = $varName." = new TRadioGroup('".$columnName."');";
            $configs[] = $varName."->addItems(['1' => 'Sim', '0' => 'Não']);";
            $configs[] = $varName."->setLayout('horizontal');";
            $configs[] = $varName.'->setUseSwitch(true);';
        } elseif ($formDinType === self::FORMDIN_TYPE_DATE) {
            $instantiation = $varName." = new TDate('".$columnName."');";
            $configs[] = $varName."->setMask('".$this->getDtView()."');";
            $configs[] = $varName."->setDatabaseMask('".$this->getDtDb()."');";
        } elseif ($formDinType === self::FORMDIN_TYPE_DATETIME) {
            $instantiation = $varName." = new TDateTime('".$columnName."');";
            $configs[] = $varName."->setMask('".$this->getDtView()." hh:ii');";
            $configs[] = $varName."->setDatabaseMask('".$this->getDtDb()." hh:ii');";
        } elseif ($this->isDecimalColumn($key)) {
            $instantiation = $varName." = new TNumeric('".$columnName."', 2, ',', '.');";
            $configs[] = $varName."->setNumericMask(2, ',', '.', true);";
        } elseif (!$isSearchForm && $formDinType === self::FORMDIN_TYPE_TEXT && self::isFileColumn($columnName)) {
            $widgetClass = self::isMultiFileColumn($columnName) ? 'TMultiFile' : 'TFile';
            $instantiation = $varName." = new ".$widgetClass."('".$columnName."');";
            $configs[] = $varName.'->enableFileHandling();';
            if (self::isImageColumn($columnName)) {
                $configs[] = $varName."->setAllowedExtensions(['png', 'jpg', 'jpeg', 'webp']);";
                $configs[] = $varName."->enableImageGallery('160', 120);";
            } else {
                $configs[] = $varName."->setAllowedExtensions(['pdf', 'doc', 'docx', 'xls', 'xlsx', 'png', 'jpg', 'jpeg']);";
            }
        } elseif ($formDinType === self::FORMDIN_TYPE_TEXT && $charMax >= self::CHAR_MAX_TEXT_FIELD) {
            $instantiation = $varName." = new TText('".$columnName."');";
            $size = "'100%', 80";
        } else {
            $instantiation = $varName." = new TEntry('".$columnName."');";
            if (!empty($charMax) && is_numeric($charMax)) {
                $configs[] = $varName.'->setMaxLength('.(int) $charMax.');';
            }
        }

        $validations = [];
        if ($required) {
            $validations[] = $varName."->addValidation('".addslashes($label)."', new TRequiredValidator());";
        }

        return [
            'var'           => $varName,
            'name'          => $columnName,
            'label'         => $label,
            'required'      => $required,
            'instantiation' => $instantiation,
            'validations'   => $validations,
            'configs'       => $configs,
            'size'          => $varName.'->setSize('.$size.');',
        ];
    }
    //--------------------------------------------------------------------------------------
    public function addBootstrapFormFields($qtdTab, $omitAudit = true, $isSearchForm = false)
    {
        $specs = [];

        if (!$isSearchForm && $this->getTableType() !== TableInfo::TB_TYPE_PROCEDURE) {
            $pkCol = $this->listColumnsProperties['COLUMN_NAME'][0] ?? $this->getPrimaryKeyTable();
            $specs[] = [
                'var'           => '$'.strtolower($pkCol),
                'name'          => $pkCol,
                'label'         => 'ID',
                'required'      => false,
                'isHidden'      => true,
                'instantiation' => '$'.strtolower($pkCol)." = new THidden('".$pkCol."');",
                'validations'   => [],
                'configs'       => [],
                'size'          => null,
            ];
        }

        if ($this->validateListColumnsName()) {
            foreach ($this->listColumnsName as $key => $colName) {
                if ($omitAudit && self::isAutoAuditColumn($colName)) {
                    continue;
                }
                $colIdx = $key + 1;
                $formDinType = $this->getColumnsPropertieFormDinType($colIdx);

                if ($isSearchForm && in_array($formDinType, [self::FORMDIN_TYPE_DATE, self::FORMDIN_TYPE_DATETIME], true)) {
                    $labelBase = EasyLabel::convertLabel($colName, $formDinType);
                    foreach (['ini' => 'De', 'fim' => 'Até'] as $suffix => $suffixLabel) {
                        $rangeCol = $colName.'_'.$suffix;
                        $varName  = '$'.strtolower($rangeCol);
                        $cls      = ($formDinType === self::FORMDIN_TYPE_DATETIME) ? 'TDateTime' : 'TDate';
                        $maskView = ($formDinType === self::FORMDIN_TYPE_DATETIME) ? $this->getDtView().' hh:ii' : $this->getDtView();
                        $maskDb   = ($formDinType === self::FORMDIN_TYPE_DATETIME) ? $this->getDtDb().' hh:ii' : $this->getDtDb();
                        $specs[] = [
                            'var'           => $varName,
                            'name'          => $rangeCol,
                            'label'         => $labelBase.' ('.$suffixLabel.')',
                            'required'      => false,
                            'isHidden'      => false,
                            'instantiation' => $varName." = new ".$cls."('".$rangeCol."');",
                            'validations'   => [],
                            'configs'       => [
                                $varName."->setMask('".$maskView."');",
                                $varName."->setDatabaseMask('".$maskDb."');",
                            ],
                            'size'          => $varName."->setSize('100%');",
                        ];
                    }
                    continue;
                }

                $spec = $this->buildFieldSpec($colIdx, $colName, $isSearchForm);
                $spec['isHidden'] = false;
                $specs[] = $spec;
            }
        }

        if ($this->isAdiantiFormStyle()) {
            foreach ($specs as $spec) {
                $this->addLine($qtdTab.$spec['instantiation']);
            }
            $this->addBlankLine();
            foreach ($specs as $spec) {
                foreach ($spec['validations'] as $line) {
                    $this->addLine($qtdTab.$line);
                }
            }
            foreach ($specs as $spec) {
                foreach ($spec['configs'] as $line) {
                    $this->addLine($qtdTab.$line);
                }
            }
            foreach ($specs as $spec) {
                if (!empty($spec['size'])) {
                    $this->addLine($qtdTab.$spec['size']);
                }
            }
        } else {
            foreach ($specs as $spec) {
                $this->addLine($qtdTab.$spec['instantiation']);
                foreach ($spec['validations'] as $line) {
                    $this->addLine($qtdTab.$line);
                }
                foreach ($spec['configs'] as $line) {
                    $this->addLine($qtdTab.$line);
                }
                if (!empty($spec['size'])) {
                    $this->addLine($qtdTab.$spec['size']);
                }
                $this->addBlankLine();
            }
        }

        foreach ($specs as $spec) {
            if (!empty($spec['isHidden'])) {
                $this->addLine($qtdTab.'$this->form->addFields(['.$spec['var'].']);');
            } else {
                $labelExpr = $this->buildLabelExpression($spec['label'], $spec['required']);
                $this->addLine($qtdTab.'$row = $this->form->addFields(['.$labelExpr.', '.$spec['var'].']);');
                $this->addLine($qtdTab."\$row->layout = ['col-sm-12'];");
            }
        }
    }    
    //--------------------------------------------------------------------------------------
    /***
     * Create variable with string sql basica
     **/
    public static function convertDataType2FormDinType($dataType,$DBMS_TYPE=null)
    {
        $dataType = strtoupper((string) $dataType);
        $result = 'TEXT';
        switch ($dataType) {
            case 'DATETIME':
                if($DBMS_TYPE == TFormDinPdoConnection::DBMS_MYSQL){
                    $result = self::FORMDIN_TYPE_DATETIME;
                }else{
                    $result = self::FORMDIN_TYPE_DATE;
                }
            break;
            case 'DATETIME2':
                if($DBMS_TYPE == TFormDinPdoConnection::DBMS_SQLSERVER){
                    $result = self::FORMDIN_TYPE_DATETIME;
                }else{
                    $result = self::FORMDIN_TYPE_DATE;
                }
            break;
            case 'DATE':
            case 'TIMESTAMP':
                if($DBMS_TYPE == TFormDinPdoConnection::DBMS_MYSQL){
                    $result = self::FORMDIN_TYPE_DATETIME;
                }else{
                    $result = self::FORMDIN_TYPE_DATE;
                }
            break;
            case 'BIGINT':
            case 'DECIMAL':
            case 'DOUBLE':
            case 'FLOAT':
            case 'INT':
            case 'INT64':
            case 'INTEGER':
            case 'NUMERIC':
            case 'NUMBER':
            case 'REAL':
            case 'SMALLINT':
            case 'TINYINT':
                //case preg_match( '/decimal|real|float|numeric|number|int|int64|integer|double|smallint|bigint|tinyint/i', $DATA_TYPE ):
                $result = self::FORMDIN_TYPE_NUMBER;
            break;
            default:
                $result = self::FORMDIN_TYPE_TEXT;
        }
        return $result;
    }
    //--------------------------------------------------------------------------------------
    protected function getColumnsPropertieRequired($key)
    {
        $result = true;
        if (ArrayHelper::has('REQUIRED', $this->listColumnsProperties)) {
            $result = $this->listColumnsProperties['REQUIRED'][$key];
        }
        return strtolower((string) $result);
    }
    //--------------------------------------------------------------------------------------
    protected function getColumnsPropertieDataType($key)
    {
        $result = null;
        if (ArrayHelper::has('DATA_TYPE', $this->listColumnsProperties)) {
            //$result = strtolower($this->listColumnsProperties['DATA_TYPE'][$key]);
            $result = strtoupper((string) $this->listColumnsProperties['DATA_TYPE'][$key]);
        }
        return $result;
    }
    //--------------------------------------------------------------------------------------
    protected function getColumnsPropertieFormDinType($key)
    {
        $result = null;
        if (ArrayHelper::has(self::FORMDIN_TYPE_COLUMN_NAME, $this->listColumnsProperties)) {
            $result = strtoupper((string) $this->listColumnsProperties[self::FORMDIN_TYPE_COLUMN_NAME][$key]);
        }
        return $result;
    }
    //--------------------------------------------------------------------------------------
    protected function addFieldTypeToolTip($qtdTab,$key, $fieldName)
    {
        $COLUMN_COMMENT = null;
        if (ArrayHelper::has('COLUMN_COMMENT', $this->listColumnsProperties)) {
            $COLUMN_COMMENT = $this->listColumnsProperties['COLUMN_COMMENT'][$key];
            if (!empty($COLUMN_COMMENT)) {
                $COLUMN_COMMENT = str_replace("'","",$COLUMN_COMMENT);
                $this->addLine($qtdTab.'//$frm->getLabel(\''.$fieldName.'\')->setToolTip(\''.$COLUMN_COMMENT.'\');');
            }
        }
    }
    //--------------------------------------------------------------------------------------
    protected function getColumnsPropertieCharMax($key)
    {
        $result = null;
        if (ArrayHelper::has('CHAR_MAX', $this->listColumnsProperties)) {
            $result = $this->listColumnsProperties['CHAR_MAX'][$key];
        }
        $result = empty($result) ? 50 : $result;
        return $result;
    }
    //--------------------------------------------------------------------------------------
    protected function getColumnsPropertieNumLength($key)
    {
        $result = null;
        if (ArrayHelper::has('NUM_LENGTH', $this->listColumnsProperties)) {
            $result = $this->listColumnsProperties['NUM_LENGTH'][$key];
        }
        $result = empty($result) ? 4 : $result;
        return $result;
    }
    //--------------------------------------------------------------------------------------
    protected function getColumnsPropertieNumScale($key)
    {
        $result = null;
        if (ArrayHelper::has('NUM_SCALE', $this->listColumnsProperties)) {
            $result = $this->listColumnsProperties['NUM_SCALE'][$key];
        }
        $result = empty($result) ? 0 : $result;
        return $result;
    }
    //--------------------------------------------------------------------------------------
    protected function getColumnsPropertieKeyType($key)
    {
        $result = null;
        if (ArrayHelper::has('KEY_TYPE', $this->listColumnsProperties)) {
            $result = $this->listColumnsProperties['KEY_TYPE'][$key];
        }
        $result = empty($result) ? false : $result;
        return $result;
    }
    //--------------------------------------------------------------------------------------
    protected function getColumnsPropertieReferencedTable($key)
    {
        $result = null;
        if (ArrayHelper::has('REFERENCED_TABLE_NAME', $this->listColumnsProperties)) {
            $result = $this->listColumnsProperties['REFERENCED_TABLE_NAME'][$key];
        }
        $result = empty($result) ? false : $result;
        return $result;
    }
    //--------------------------------------------------------------------------------------
    protected function getFkTypeScreenReferenced($key)
    {        
        $result = null;
        if (ArrayHelper::has(TableInfo::FK_TYPE_SCREEN_REFERENCED, $this->listColumnsProperties)) {
            $result = $this->listColumnsProperties[TableInfo::FK_TYPE_SCREEN_REFERENCED][$key];
        }
        $result = empty($result) ? false : $result;
        return $result;
    }
    //--------------------------------------------------------------------------------------
    protected function addFieldNumber($qtdTab,$key, $fieldName, $REQUIRED)
    {
        $NUM_LENGTH = $this->getColumnsPropertieNumLength($key);
        $NUM_SCALE  = $this->getColumnsPropertieNumScale($key);
        $fieldLabel = EasyLabel::convertLabel($fieldName, self::FORMDIN_TYPE_NUMBER);
        
        $this->addLine($qtdTab.'$frm->addNumberField(\''.$fieldName.'\', \''.$fieldLabel.'\','.$NUM_LENGTH.','.$REQUIRED.','.$NUM_SCALE.');');
        $this->addFieldTypeToolTip($qtdTab,$key, $fieldName);
    }
    //--------------------------------------------------------------------------------------
    protected function addFieldForenAutoComplete($key, $fieldName, $REQUIRED)
    {
        $NUM_LENGTH = $this->getColumnsPropertieNumLength($key);
        $REFERENCED_TABLE_NAME = $this->getColumnsPropertieReferencedTable($key);
        $mixUpDatefields = $fieldName.'|'.$fieldName.','.$fieldName.'TEXT|'.$fieldName.'TEXT';
            
        $this->addLine('$frm->addGroupField(\'gpx1'.$fieldName.'\',\''.$fieldName.'\');');
        $this->addLine(ESP.'$frm->addNumberField(\''.$fieldName.'\',\''.$fieldName.'\','.$NUM_LENGTH.',true,0);');
        $this->addBlankLine();
        $this->addLine(ESP.'//ALTERE O CAMPO '.$fieldName.'TEXT para o nome correto da tabela ou view');
        $this->addLine(ESP.'$frm->addTextField(\''.$fieldName.'TEXT\',\''.$fieldName.'TEXT\',150,true,70,null,false);');
        $this->addLine(ESP.'//setAutoComplete SEMPRE deve ficar depois da definição dos campos de pesquisa e que serão carregados'); 
        $this->addLine(ESP.'$frm->setAutoComplete(\''.$fieldName.'TEXT\'  // 1: nome do campo na tela que será feita a pesquisa');
        $this->addLine(ESP.ESP.ESP.ESP.ESP.ESP.',\''.$REFERENCED_TABLE_NAME.'\' // Tabela ou View que é a fonte da pesquisa');
        $this->addLine(ESP.ESP.ESP.ESP.ESP.ESP.',\''.$fieldName.'TEXT\'	 		// campo de pesquisa');
        $this->addLine(ESP.ESP.ESP.ESP.ESP.ESP.',\''.$mixUpDatefields.'\' // 4: campos que serão atualizados ao selecionar o texto <campo_tabela> | <campo_formulario>');
        $this->addLine(ESP.ESP.ESP.ESP.ESP.ESP.',true'); 
        $this->addLine(ESP.ESP.ESP.ESP.ESP.ESP.',null 		        // 6: campo do formulário que será adicionado como filtro');
        $this->addLine(ESP.ESP.ESP.ESP.ESP.ESP.',null				// 7: função javascript de callback');
        $this->addLine(ESP.ESP.ESP.ESP.ESP.ESP.',3					// 8: Default 3, numero de caracteres minimos para disparar a pesquisa');
        $this->addLine(ESP.ESP.ESP.ESP.ESP.ESP.',500				// 9: Default 1000, tempo após a digitação para disparar a consulta');
        $this->addLine(ESP.ESP.ESP.ESP.ESP.ESP.',50					//10: máximo de registros que deverá ser retornado');
        $this->addLine(ESP.ESP.ESP.ESP.ESP.ESP.', null, null, null, null');
        $this->addLine(ESP.ESP.ESP.ESP.ESP.ESP.', true, null, null, true');
        $this->addLine(ESP.ESP.ESP.ESP.ESP.ESP.');');
        $this->addLine('$frm->closeGroup();');
    }
    //--------------------------------------------------------------------------------------
    protected function addFieldForenKeySelectField($qtdTab,$key, $fieldName, $REQUIRED)
    {
        $REFERENCED_TABLE_NAME = $this->getColumnsPropertieReferencedTable($key);
        $REFERENCED_TABLE_NAME = $this->getTableRefCC($REFERENCED_TABLE_NAME);
        
        $this->addLine($qtdTab.'$controller'.$REFERENCED_TABLE_NAME.' = new '.$REFERENCED_TABLE_NAME.'Controller();');
        $this->addLine($qtdTab.'$list'.$REFERENCED_TABLE_NAME.' = $controller'.$REFERENCED_TABLE_NAME.'->selectAll();');
        $fieldLabel = EasyLabel::convertLabel($fieldName, self::FORMDIN_TYPE_NUMBER);
        $this->addLine($qtdTab.'$'.$fieldName.' = $frm->addSelectField(\''.$fieldName.'\', \''.$fieldLabel.'\','.$REQUIRED.',$list'.$REFERENCED_TABLE_NAME.',null,null,null,null,null,null,\' \',null);');
        $this->addLine($qtdTab.'$'.$fieldName.'->enableSearch();');
        $this->addFieldTypeToolTip($qtdTab,$key, $fieldName);
    }
    //--------------------------------------------------------------------------------------
    protected function addFieldNumberOrForeignKey($qtdTab,$key, $fieldName, $REQUIRED)
    {        
        $KEY_TYPE   = $this->getColumnsPropertieKeyType($key);
        if ($KEY_TYPE != TableInfo::KEY_TYPE_FK) {
            $this->addFieldNumber($qtdTab,$key, $fieldName, $REQUIRED);
        } else {
            $fkTypeScreenReferenced = $this->getFkTypeScreenReferenced($key);
            switch ($fkTypeScreenReferenced) {
                case self::FORM_FKTYPE_AUTOCOMPLETE:
                    $this->addFieldForenAutoComplete($key, $fieldName, $REQUIRED);
                break;
                default:
                    $this->addFieldForenKeySelectField($qtdTab,$key, $fieldName, $REQUIRED);
            }
        }
    }
    //--------------------------------------------------------------------------------------
    protected function addFieldType($qtdTab,$key, $fieldName, $notPK = true)
    {
        /**
         * Esse ajuste do $key acontece em função do setListColunnsName descarta o primeiro
         * registro que assume ser a chave primaria.
         */
        if($notPK){
            $key = $key+1;
        }
        $CHAR_MAX    = $this->getColumnsPropertieCharMax($key);
        $REQUIRED    = $this->getColumnsPropertieRequired($key);
        //$DATA_TYPE   = self::getColumnsPropertieDataType($key);
        $formDinType = $this->getColumnsPropertieFormDinType($key);
        $fieldName   = strtoupper($fieldName);

        switch ($formDinType) {
            case self::FORMDIN_TYPE_DATE:
                $fieldLabel = EasyLabel::convertLabel($fieldName, $formDinType);
                $this->addLine($qtdTab.'$frm->addDateField(\''.$fieldName.'\', \''.$fieldLabel.'\','.$REQUIRED.',null,null,null,null,\''.$this->getDtView().'\',null,null,null,null,\''.$this->getDtDb().'\');');
                $this->addFieldTypeToolTip($qtdTab,$key, $fieldName);
            break;
            case self::FORMDIN_TYPE_DATETIME:
                $fieldLabel = EasyLabel::convertLabel($fieldName, $formDinType);
                $this->addLine($qtdTab.'$frm->addDateTimeField(\''.$fieldName.'\', \''.$fieldLabel.'\','.$REQUIRED.',null,null,null,null,\''.$this->getDtView().' hh:ii\',null,null,null,null,\''.$this->getDtDb().' hh:ii\');');
                $this->addFieldTypeToolTip($qtdTab,$key, $fieldName);
            break;
            case self::FORMDIN_TYPE_NUMBER:
                $this->addFieldNumberOrForeignKey($qtdTab,$key, $fieldName, $REQUIRED);
            break;
            default:
                $fieldLabel = EasyLabel::convertLabel($fieldName, $formDinType);
                if ($CHAR_MAX < self::CHAR_MAX_TEXT_FIELD) {
                    $this->addLine($qtdTab.'$frm->addTextField(\''.$fieldName.'\', \''.$fieldLabel.'\','.$CHAR_MAX.','.$REQUIRED.','.$CHAR_MAX.');');
                } else {
                    $this->addLine($qtdTab.'$frm->addMemoField(\''.$fieldName.'\', \''.$fieldLabel.'\','.$CHAR_MAX.','.$REQUIRED.',\'95%\',8);');
                }
                $this->addFieldTypeToolTip($qtdTab,$key, $fieldName);
        }
    }
    
    //--------------------------------------------------------------------------------------
    protected function addFields($qtdTab)
    {
        if( $this->getTableType() != TableInfo::TB_TYPE_PROCEDURE ){            
            $this->addLine($qtdTab.'$frm->addHiddenField( self::$primaryKey );   // coluna chave da tabela');
        }else{
            $this->addFieldType($qtdTab,0, $this->getPrimaryKeyTable(),false);
        }
        if ($this->validateListColumnsName()) {
            foreach ($this->listColumnsName as $key => $value) {
                $this->addFieldType($qtdTab,$key, $value);
            }
        }
    }
    //--------------------------------------------------------------------------------------
    protected function addBasicViewController_logCatch($qtdTab)
    {
        $logType = TSysgenSession::getValue('logType');
        $logType = empty($logType)?2:$logType;;
        if ($logType == 2) {
            $this->addLine($qtdTab.'catch (DomainException $e) {');
            $this->addLine($qtdTab.ESP.'$frm->addMessage( $e->getMessage() ); //addMessage evita o problema do setMessage');
            $this->addLine($qtdTab.'}');
        }
        $this->addLine($qtdTab.'catch (Exception $e) {');
        if (($logType == 1) || ($logType == 2)) {
            $this->addLine($qtdTab.ESP.'MessageHelper::logRecord($e);');
        }
        $this->addLine($qtdTab.ESP.'$frm->addMessage( $e->getMessage() ); //addMessage evita o problema do setMessage');
        $this->addLine($qtdTab.'}');
    }
    //--------------------------------------------------------------------------------------
    public function addMethod_onClear($qtdTab)
    {
        $this->addBlankLine();
        $this->addLine();
        $this->addLine($qtdTab.'/**');
        $this->addLine($qtdTab.' * Clear filters');
        $this->addLine($qtdTab.' */');
        $this->addLine($qtdTab.'public function onClear()');
        $this->addLine($qtdTab.'{');
        $this->addLine($qtdTab.ESP.'$this->clearFilters();');
        $this->addLine($qtdTab.ESP.'$this->onReload();');
        $this->addLine($qtdTab.'} //END onClear');
    }
}
