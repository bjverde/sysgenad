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

class TCreateFormList extends TCreateFormGeneric
{
    private $extraRowActions = [];
    private $useActionGroup = null;
    private $enableQuickSearch = true;

    /**
     * Create file FormList from a table info
     * @param string $pathFolder   - folder path to create file
     * @param string $tableName    - table name
     * @param array $listColumnsProperties
     */
    public function __construct($pathFolder, $tableName, $listColumnsProperties)
    {
        parent::__construct($pathFolder, $tableName, $listColumnsProperties);
        $this->setTableRefClassForm($this->getTableRefCC($tableName).'FormList');
        $this->setFileName($this->getTableRefClassForm().'.php');
    }
    //--------------------------------------------------------------------------------------
    public function addRowAction($varName, $targetClass, $targetMethod, $label, $icon, $keyParam = 'key')
    {
        $this->extraRowActions[] = [
            'var'    => $varName,
            'class'  => $targetClass,
            'method' => $targetMethod,
            'label'  => $label,
            'icon'   => $icon,
            'param'  => $keyParam,
        ];
    }
    //--------------------------------------------------------------------------------------
    public function setUseActionGroup($useActionGroup)
    {
        $this->useActionGroup = (bool) $useActionGroup;
    }
    //--------------------------------------------------------------------------------------
    public function setEnableQuickSearch($enableQuickSearch)
    {
        $this->enableQuickSearch = (bool) $enableQuickSearch;
    }
    //--------------------------------------------------------------------------------------
    public function getSearchableColumns()
    {
        $pkCol = $this->listColumnsProperties['COLUMN_NAME'][0] ?? $this->getPrimaryKeyTable();
        $cols = [$pkCol];
        if ($this->validateListColumnsName()) {
            foreach ($this->getListColunnsName() as $key => $colName) {
                $colIdx   = $key + 1;
                $keyType  = $this->getColumnsPropertieKeyType($colIdx);
                $refTable = $this->getColumnsPropertieReferencedTable($colIdx);
                if ($keyType === TableInfo::KEY_TYPE_FK && !empty($refTable)) {
                    $relName = $this->getRelationNameFromFk($colName, $refTable);
                    $cols[] = $relName.'->'.$this->detectDisplayColumn($refTable);
                } else {
                    $cols[] = $colName;
                }
            }
        }
        return $cols;
    }
    //--------------------------------------------------------------------------------------
    public function getSqlOperatorsByType($formDinType)
    {
        switch ($formDinType) {
            case TCreateFormGeneric::FORMDIN_TYPE_DATE:
            case TCreateFormGeneric::FORMDIN_TYPE_DATETIME:
            case TCreateFormGeneric::FORMDIN_TYPE_NUMBER:
                return '=';
            case TCreateFormGeneric::FORMDIN_TYPE_TEXT:
                return 'like';
            default:
                return '=';
        }
    }
    //--------------------------------------------------------------------------------------
    public function addFilterFieldType($qtdTabs, $key, $fieldName, $notPK = true)
    {
        $colIdx      = $notPK ? ($key + 1) : $key;
        $formDinType = $this->getColumnsPropertieFormDinType($colIdx);

        if (in_array($formDinType, [self::FORMDIN_TYPE_DATE, self::FORMDIN_TYPE_DATETIME], true)) {
            $this->addLine($qtdTabs."\$this->addFilterField('".$fieldName."', '>=', '".$fieldName."_ini');");
            $this->addLine($qtdTabs."\$this->addFilterField('".$fieldName."', '<=', '".$fieldName."_fim');");
            return;
        }

        $conector = $this->getSqlOperatorsByType($formDinType);
        $this->addLine($qtdTabs."\$this->addFilterField('".$fieldName."', '".$conector."', '".$fieldName."');");
    }
    //--------------------------------------------------------------------------------------
    public function addFilterFields($qtdTabs)
    {
        $this->addLine($qtdTabs.'$this->filter_criteria = new TCriteria;');
        $this->addLine($qtdTabs.'$this->addFilterField(self::$primaryKey, \'=\', self::$primaryKey);');
        if ($this->validateListColumnsName()) {
            foreach ($this->getListColunnsName() as $key => $value) {
                if (self::isAutoAuditColumn($value)) {
                    continue;
                }
                $this->addFilterFieldType($qtdTabs, $key, $value, true);
            }
        }
    }
    //--------------------------------------------------------------------------------------
    public function addColumnsGrid($qtdTab)
    {
        $pkCol = $this->listColumnsProperties['COLUMN_NAME'][0] ?? $this->getPrimaryKeyTable();

        // Coluna PK ordenável
        $this->addLine($qtdTab.'$column_id = new TDataGridColumn(\''.$pkCol.'\', \'ID\', \'center\', \'70px\');');
        $this->addLine($qtdTab.'$order_id = new TAction([$this, \'onReload\']);');
        $this->addLine($qtdTab.'$order_id->setParameter(\'order\', \''.$pkCol.'\');');
        $this->addLine($qtdTab.'$column_id->setAction($order_id);');
        $this->addLine($qtdTab.'$this->datagrid->addColumn($column_id);');
        $this->addBlankLine();

        if ($this->validateListColumnsName()) {
            foreach ($this->getListColunnsName() as $key => $colName) {
                $colIdx      = $key + 1;
                $formDinType = $this->getColumnsPropertieFormDinType($colIdx);
                $fieldLabel  = addslashes(EasyLabel::convertLabel($colName, $formDinType));
                $varCol      = '$column_'.strtolower($colName);
                $varOrder    = '$order_'.strtolower($colName);
                $keyType     = $this->getColumnsPropertieKeyType($colIdx);
                $refTable    = $this->getColumnsPropertieReferencedTable($colIdx);

                $align = 'left';
                if ($this->isDecimalColumn($colIdx) || $formDinType === self::FORMDIN_TYPE_NUMBER) {
                    $align = 'right';
                } elseif ($this->isBooleanColumn($colIdx)) {
                    $align = 'center';
                }

                $displayField = $colName;
                if ($keyType === TableInfo::KEY_TYPE_FK && !empty($refTable)) {
                    $relName = $this->getRelationNameFromFk($colName, $refTable);
                    $displayField = $relName.'->'.$this->detectDisplayColumn($refTable);
                    $align = 'left';
                }

                $this->addLine($qtdTab.$varCol." = new TDataGridColumn('".$displayField."', '".$fieldLabel."', '".$align."');");

                if ($formDinType === self::FORMDIN_TYPE_DATE) {
                    $this->addLine($qtdTab.$varCol.'->setTransformer(function ($value, $object, $row) {');
                    $this->addLine($qtdTab.ESP.'return TFormDinGridTransformer::gridDate($value, $object, $row);');
                    $this->addLine($qtdTab.'});');
                } elseif ($formDinType === self::FORMDIN_TYPE_DATETIME) {
                    $this->addLine($qtdTab.$varCol.'->setTransformer(function ($value, $object, $row) {');
                    $this->addLine($qtdTab.ESP.'return TFormDinGridTransformer::gridDateTime($value, $object, $row);');
                    $this->addLine($qtdTab.'});');
                } elseif ($this->isDecimalColumn($colIdx)) {
                    $this->addLine($qtdTab.$varCol.'->setTransformer(function ($value, $object, $row) {');
                    $this->addLine($qtdTab.ESP.'return is_numeric($value) ? \'R$ \' . number_format((float) $value, 2, \',\', \'.\') : $value;');
                    $this->addLine($qtdTab.'});');
                } elseif ($this->isBooleanColumn($colIdx)) {
                    $this->addLine($qtdTab.$varCol.'->setTransformer(function ($value, $object, $row) {');
                    $this->addLine($qtdTab.ESP.'$lbl = new TElement(\'span\');');
                    $this->addLine($qtdTab.ESP.'$lbl->class = $value ? \'badge bg-success\' : \'badge bg-secondary\';');
                    $this->addLine($qtdTab.ESP.'$lbl->add($value ? \'Sim\' : \'Não\');');
                    $this->addLine($qtdTab.ESP.'return $lbl;');
                    $this->addLine($qtdTab.'});');
                } elseif ($keyType !== TableInfo::KEY_TYPE_FK && $formDinType === self::FORMDIN_TYPE_TEXT && self::isImageColumn($colName)) {
                    $this->addLine($qtdTab.$varCol.'->setTransformer(function ($value, $object, $row) {');
                    $this->addLine($qtdTab.ESP.'if (!empty($value)) {');
                    $this->addLine($qtdTab.ESP.ESP.'$img = new TImage($value);');
                    $this->addLine($qtdTab.ESP.ESP.'$img->style = \'max-width: 60px; max-height: 60px; border-radius: 4px;\';');
                    $this->addLine($qtdTab.ESP.ESP.'return $img;');
                    $this->addLine($qtdTab.ESP.'}');
                    $this->addLine($qtdTab.ESP.'return \'\';');
                    $this->addLine($qtdTab.'});');
                } elseif ($keyType !== TableInfo::KEY_TYPE_FK && $formDinType === self::FORMDIN_TYPE_TEXT && self::isFileColumn($colName)) {
                    $this->addLine($qtdTab.$varCol.'->setTransformer(function ($value, $object, $row) {');
                    $this->addLine($qtdTab.ESP.'if (!empty($value)) {');
                    $this->addLine($qtdTab.ESP.ESP.'$a = new TElement(\'a\');');
                    $this->addLine($qtdTab.ESP.ESP.'$a->href = \'download.php?file=\' . urlencode($value);');
                    $this->addLine($qtdTab.ESP.ESP.'$a->target = \'_blank\';');
                    $this->addLine($qtdTab.ESP.ESP.'$a->add(\'<i class="fas fa-download"></i> \' . basename($value));');
                    $this->addLine($qtdTab.ESP.ESP.'return $a;');
                    $this->addLine($qtdTab.ESP.'}');
                    $this->addLine($qtdTab.ESP.'return \'\';');
                    $this->addLine($qtdTab.'});');
                }

                $this->addLine($qtdTab.$varOrder.' = new TAction([$this, \'onReload\']);');
                $this->addLine($qtdTab.$varOrder.'->setParameter(\'order\', \''.$colName.'\');');
                $this->addLine($qtdTab.$varCol.'->setAction('.$varOrder.');');
                $this->addLine($qtdTab.'$this->datagrid->addColumn('.$varCol.');');
                $this->addBlankLine();
            }
        }
    }
    //--------------------------------------------------------------------------------------
    public function addRowActions($qtdTab, $pkCol)
    {
        if ($this->getTableType() === TableInfo::TB_TYPE_VIEW) {
            return;
        }

        $totalActions = 2 + count($this->extraRowActions);
        $shouldGroup  = ($this->useActionGroup !== null) ? $this->useActionGroup : ($totalActions > 2);

        $this->addLine($qtdTab.'$action_edit = new TDataGridAction([\''.$this->getTableRefClass().'Form\', \'onEdit\'], [\'key\' => \'{'.$pkCol.'}\']);');
        foreach ($this->extraRowActions as $extra) {
            $target = ($extra['class'] === '$this') ? '$this' : '\''.$extra['class'].'\'';
            $this->addLine($qtdTab.'$'.$extra['var'].' = new TDataGridAction(['.$target.', \''.$extra['method'].'\'], [\''.$extra['param'].'\' => \'{'.$pkCol.'}\']);');
        }
        $this->addLine($qtdTab.'$action_del  = new TDataGridAction([$this, \'onDelete\'], [\'key\' => \'{'.$pkCol.'}\']);');

        if ($shouldGroup) {
            $this->addLine($qtdTab.'$action_edit->setLabel(_t(\'Edit\'));');
            $this->addLine($qtdTab.'$action_edit->setImage(\'far:edit #478fca\');');
            foreach ($this->extraRowActions as $extra) {
                $this->addLine($qtdTab.'$'.$extra['var'].'->setLabel(\''.addslashes($extra['label']).'\');');
                $this->addLine($qtdTab.'$'.$extra['var'].'->setImage(\''.$extra['icon'].'\');');
            }
            $this->addLine($qtdTab.'$action_del->setLabel(_t(\'Delete\'));');
            $this->addLine($qtdTab.'$action_del->setImage(\'fas:trash-alt #dd5a43\');');
            $this->addBlankLine();
            $this->addLine($qtdTab.'$action_group = new TDataGridActionGroup(_t(\'Actions\'), \'fas:th\');');
            $this->addLine($qtdTab.'$action_group->addHeader(_t(\'Options\'));');
            $this->addLine($qtdTab.'$action_group->addAction($action_edit);');
            foreach ($this->extraRowActions as $extra) {
                $this->addLine($qtdTab.'$action_group->addAction($'.$extra['var'].');');
            }
            $this->addLine($qtdTab.'$action_group->addSeparator();');
            $this->addLine($qtdTab.'$action_group->addAction($action_del);');
            $this->addLine($qtdTab.'$this->datagrid->addActionGroup($action_group);');
        } else {
            $this->addLine($qtdTab.'$this->datagrid->addAction($action_edit, _t(\'Edit\'), \'far:edit #478fca\');');
            $this->addLine($qtdTab.'$this->datagrid->addAction($action_del, _t(\'Delete\'), \'fas:trash-alt #dd5a43\');');
        }
        $this->addBlankLine();
    }
    //--------------------------------------------------------------------------------------
    public function addGrid($qtdTab)
    {
        if ($this->getTableType() === TableInfo::TB_TYPE_PROCEDURE) {
            return;
        }
        $pkCol = $this->listColumnsProperties['COLUMN_NAME'][0] ?? $this->getPrimaryKeyTable();

        $this->addLine($qtdTab.'$this->datagrid = new BootstrapDatagridWrapper(new TDataGrid);');
        $this->addLine($qtdTab.'$this->datagrid->style = \'width: 100%\';');
        $this->addLine($qtdTab.'$this->datagrid->disableDefaultClick();');
        $this->addBlankLine();

        $this->addColumnsGrid($qtdTab);

        $this->addRowActions($qtdTab, $pkCol);

        if ($this->enableQuickSearch) {
            $searchCols = implode(', ', $this->getSearchableColumns());
            $this->addLine($qtdTab.'$input_search = new TEntry(\'input_search\');');
            $this->addLine($qtdTab.'$input_search->placeholder = _t(\'Search\');');
            $this->addLine($qtdTab.'$input_search->setSize(\'100%\');');
            $this->addLine($qtdTab.'$this->datagrid->enableSearch($input_search, \''.$searchCols.'\');');
            $this->addBlankLine();
        }

        $this->addLine($qtdTab.'$this->datagrid->createModel();');
        $this->addBlankLine();

        $this->addLine($qtdTab.'$this->pageNavigation = new TPageNavigation;');
        $this->addLine($qtdTab.'$this->pageNavigation->setAction(new TAction([$this, \'onReload\']));');
        $this->addLine($qtdTab.'$this->pageNavigation->enableCounters();');
        $this->addBlankLine();

        $this->addLine($qtdTab.'$panel = new TPanelGroup;');
        if ($this->enableQuickSearch) {
            $this->addLine($qtdTab.'$panel->addHeaderWidget($input_search);');
        }
        $this->addLine($qtdTab.'$panel->add($this->datagrid)->style = \'overflow-x:auto\';');
        $this->addLine($qtdTab.'$panel->addFooter($this->pageNavigation);');
        $this->addLine($qtdTab.'$panel->addHeaderActionLink(\'CSV\', new TAction([$this, \'exportAsCSV\'], [\'register_state\' => \'false\']), \'fas:file-csv #4CAF50\');');
        $this->addLine($qtdTab.'$panel->addHeaderActionLink(\'PDF\', new TAction([$this, \'exportAsPDF\'], [\'register_state\' => \'false\']), \'far:file-pdf #E53935\');');
    }
    //--------------------------------------------------------------------------------------
    public function addButtons($qtdTab)
    {
        $this->addLine($qtdTab.'$btnSearch = $this->form->addAction(_t(\'Search\'), new TAction([$this, \'onSearch\']), \'fas:search\');');
        $this->addLine($qtdTab.'$btnSearch->addStyleClass(\'btn-primary\');');
        $this->addLine($qtdTab.'$this->form->addActionLink(_t(\'Clear\'), new TAction([$this, \'onClear\']), \'fas:eraser #dd5a43\');');
        if ($this->getTableType() !== TableInfo::TB_TYPE_VIEW) {
            $this->addLine($qtdTab.'$this->form->addActionLink(_t(\'Register\'), new TAction([\''.$this->getTableRefClass().'Form\', \'onReload\']), \'fas:plus #4CAF50\');');
        }
    }
    //--------------------------------------------------------------------------------------
    public function addVbox($qtdTab)
    {
        $this->addLine($qtdTab.'$container = new TVBox;');
        $this->addLine($qtdTab.'$container->style = \'width: 100%\';');
        $this->addLine($qtdTab.'$container->add(new TXMLBreadCrumb(\'menu.xml\', __CLASS__));');
        $this->addLine($qtdTab.'$container->add($this->form);');
        if ($this->getTableType() !== TableInfo::TB_TYPE_PROCEDURE) {
            $this->addLine($qtdTab.'$container->add($panel);');
        }
        $this->addBlankLine();
        $this->addLine($qtdTab.'parent::add($container);');
    }
    //--------------------------------------------------------------------------------------
    public function show($print = false)
    {
        $pkCol = $this->listColumnsProperties['COLUMN_NAME'][0] ?? $this->getPrimaryKeyTable();

        $this->setLinesArrayBranco();
        $this->addLine('<?php');
        $this->addSysGenHeaderNote();
        $this->addBlankLine();
        $this->addLine('class '.$this->getTableRefClassForm().' extends TPage');
        $this->addLine('{');
        $this->addLine(ESP.'private static $formId     = \''.$this->getFormId().'\';');
        $this->addLine(ESP.'private static $primaryKey = \''.$pkCol.'\';');
        $this->addLine(ESP.'protected $form;');
        $this->addLine(ESP.'protected $datagrid;');
        $this->addLine(ESP.'protected $pageNavigation;');
        $this->addLine(ESP.'protected $filter_criteria;');
        $this->addBlankLine();
        $this->addLine(ESP.'use Adianti\Base\AdiantiStandardListTrait;');
        $this->addLine(ESP.'use Adianti\Base\AdiantiStandardListExportTrait;');
        $this->addBlankLine();
        $this->addLine(ESP.'public function __construct($param = null)');
        $this->addLine(ESP.'{');
        $this->addLine(ESP.ESP.'parent::__construct();');
        $this->addLine(ESP.ESP.'$this->setDatabase(\'maindatabase\');');
        $this->addLine(ESP.ESP.'$this->setActiveRecord(\''.$this->getTableRefClass().'\');');
        $this->addLine(ESP.ESP.'$this->setDefaultOrder(self::$primaryKey, \'desc\');');
        $this->addLine(ESP.ESP.'$this->setLimit(20);');
        $this->addBlankLine();
        $this->addFilterFields(ESP.ESP);
        $this->addBlankLine();
        $this->addLine(ESP.ESP.'$this->form = new BootstrapFormBuilder(self::$formId);');
        $this->addLine(ESP.ESP.'$this->form->setFormTitle(_t(\'List\').\' '.$this->getTableRefClass().'\');');
        $this->addLine(ESP.ESP.'$this->form->setFieldSizes(\'100%\');');
        $this->addLine(ESP.ESP.'$this->form->generateAria();');
        $this->addBlankLine();
        $this->addBootstrapFormFields(ESP.ESP, true, true);
        $this->addBlankLine();
        $this->addButtons(ESP.ESP);
        $this->addBlankLine();
        $this->addLine(ESP.ESP.'$this->form->setData(TSession::getValue(__CLASS__.\'_filter_data\'));');
        $this->addBlankLine();
        $this->addGrid(ESP.ESP);
        $this->addBlankLine();
        $this->addVbox(ESP.ESP);
        $this->addLine(ESP.'}');
        $this->addMethod_onClear(ESP);
        $this->addLine('}');
        return $this->showContent($print);
    }
}
