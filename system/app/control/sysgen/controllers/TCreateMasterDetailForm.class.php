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
 * Gera formulários Mestre-Detalhe no padrão Adianti Framework 8.7+
 * seguindo a skill adianti-master-detail (Padrão A: DataGrid + generateHiddenFields
 * e Padrão B: TFieldList inline) com persistência atômica em transação.
 */
class TCreateMasterDetailForm extends TCreateFormGeneric
{
    const MODE_DATAGRID  = 'datagrid';
    const MODE_FIELDLIST = 'fieldlist';

    private $detailTableName;
    private $detailFkColumn;
    private $detailColumnsProperties;
    private $mode = self::MODE_DATAGRID;

    public function __construct(
        $pathFolder,
        $masterTableName,
        $masterColumnsProperties,
        $detailTableName,
        $detailFkColumn,
        $detailColumnsProperties
    ) {
        parent::__construct($pathFolder, $masterTableName, $masterColumnsProperties);
        $this->detailTableName = strtolower((string) $detailTableName);
        $this->detailFkColumn  = (string) $detailFkColumn;
        TGeneratorHelper::validateListColumnsProperties($detailColumnsProperties);
        $this->detailColumnsProperties = $detailColumnsProperties;

        $className = $this->getTableRefClass().'MasterDetailForm';
        $this->setTableRefClassForm($className);
        $this->setFileName($className.'.php');
    }
    //--------------------------------------------------------------------------------------
    public function setMode($mode)
    {
        $this->mode = ($mode === self::MODE_FIELDLIST) ? self::MODE_FIELDLIST : self::MODE_DATAGRID;
    }
    public function getMode()
    {
        return $this->mode;
    }
    public function getDetailClassName()
    {
        return TGeneratorHelper::toPascalCase($this->detailTableName);
    }
    public function getDetailTableName()
    {
        return $this->detailTableName;
    }
    public function getDetailFkColumn()
    {
        return $this->detailFkColumn;
    }
    //--------------------------------------------------------------------------------------
    protected function getDetailEditableColumns()
    {
        $cols = $this->detailColumnsProperties['COLUMN_NAME'] ?? [];
        $pk = $cols[0] ?? 'id';
        $result = [];
        foreach ($cols as $col) {
            if (strtolower($col) === strtolower($pk)) {
                continue;
            }
            if (strtolower($col) === strtolower($this->detailFkColumn)) {
                continue;
            }
            if (self::isAutoAuditColumn($col)) {
                continue;
            }
            $result[] = $col;
        }
        return $result;
    }
    //--------------------------------------------------------------------------------------
    private function addDetailSectionDataGrid($qtdTab)
    {
        $detailCols = $this->getDetailEditableColumns();
        $detailClass = $this->getDetailClassName();

        $this->addLine($qtdTab.'// Seção de Detalhes ('.$detailClass.') — Padrão DataGrid + generateHiddenFields');
        $this->addLine($qtdTab.'$this->form->addContent([new TFormSeparator(\'Itens de '.$detailClass.'\')]);');
        $this->addBlankLine();
        $this->addLine($qtdTab.'$detail_uniqid = new THidden(\'detail_uniqid\');');
        $this->addLine($qtdTab.'$detail_id     = new THidden(\'detail_id\');');
        $this->addLine($qtdTab.'$this->form->addFields([$detail_uniqid], [$detail_id]);');
        $this->addBlankLine();

        foreach ($detailCols as $col) {
            $var = '$detail_'.strtolower($col);
            $label = EasyLabel::convertLabel($col, null);
            $labelExpr = $this->buildLabelExpression($label, false);
            $this->addLine($qtdTab.$var." = new TEntry('detail_".$col."');");
            $this->addLine($qtdTab.$var."->setSize('100%');");
            $this->addLine($qtdTab.'$this->form->addFields(['.$labelExpr.', '.$var.']);');
        }

        $this->addBlankLine();
        $this->addLine($qtdTab.'$add_detail = TButton::create(\'add_detail\', [$this, \'onDetailAdd\'], \'Adicionar Item\', \'fa:plus-circle green\');');
        $this->addLine($qtdTab.'$add_detail->getAction()->setParameter(\'static\', \'1\');');
        $this->addLine($qtdTab.'$this->form->addFields([], [$add_detail]);');
        $this->addBlankLine();

        $this->addLine($qtdTab.'$this->detail_list = new BootstrapDatagridWrapper(new TDataGrid);');
        $this->addLine($qtdTab.'$this->detail_list->setId(\'detail_list\');');
        $this->addLine($qtdTab.'$this->detail_list->setHeight(200);');
        $this->addLine($qtdTab.'$this->detail_list->makeScrollable();');
        $this->addLine($qtdTab.'$this->detail_list->generateHiddenFields();');
        $this->addBlankLine();
        $this->addLine($qtdTab.'$col_uniq = new TDataGridColumn(\'uniqid\', \'Uniqid\', \'center\', \'5%\');');
        $this->addLine($qtdTab.'$col_id   = new TDataGridColumn(\'id\', \'ID\', \'center\', \'5%\');');
        $this->addLine($qtdTab.'$col_uniq->setVisibility(false);');
        $this->addLine($qtdTab.'$col_id->setVisibility(false);');
        $this->addLine($qtdTab.'$this->detail_list->addColumn($col_uniq);');
        $this->addLine($qtdTab.'$this->detail_list->addColumn($col_id);');

        foreach ($detailCols as $col) {
            $label = addslashes(EasyLabel::convertLabel($col, null));
            $this->addLine($qtdTab.'$this->detail_list->addColumn(new TDataGridColumn(\''.$col.'\', \''.$label.'\', \'left\'));');
        }

        $this->addBlankLine();
        $this->addLine($qtdTab.'$act_edit = new TDataGridAction([$this, \'onDetailEdit\']);');
        $this->addLine($qtdTab.'$act_edit->setFields([\'uniqid\', \'*\']);');
        $this->addLine($qtdTab.'$this->detail_list->addAction($act_edit, _t(\'Edit\'), \'far:edit #478fca\');');
        $this->addLine($qtdTab.'$act_del = new TDataGridAction([$this, \'onDetailDelete\']);');
        $this->addLine($qtdTab.'$act_del->setField(\'uniqid\');');
        $this->addLine($qtdTab.'$this->detail_list->addAction($act_del, _t(\'Delete\'), \'fas:trash-alt #dd5a43\');');
        $this->addLine($qtdTab.'$this->detail_list->createModel();');
        $this->addBlankLine();
        $this->addLine($qtdTab.'$panel_detail = new TPanelGroup;');
        $this->addLine($qtdTab.'$panel_detail->add($this->detail_list);');
        $this->addLine($qtdTab.'$this->form->addContent([$panel_detail]);');
    }
    //--------------------------------------------------------------------------------------
    private function addDetailSectionFieldList($qtdTab)
    {
        $detailCols = $this->getDetailEditableColumns();
        $detailClass = $this->getDetailClassName();

        $this->addLine($qtdTab.'// Seção de Detalhes ('.$detailClass.') — Padrão TFieldList Inline');
        $this->addLine($qtdTab.'$this->detail_list = new TFieldList;');
        $this->addLine($qtdTab.'$this->detail_list->generateAria();');
        $this->addLine($qtdTab.'$this->detail_list->width = \'100%\';');
        $this->addLine($qtdTab.'$this->detail_list->name = \'detail_list\';');
        $this->addLine($qtdTab.'$this->detail_list->addHeader();');

        foreach ($detailCols as $col) {
            $var = '$detail_'.strtolower($col);
            $label = addslashes(EasyLabel::convertLabel($col, null));
            $this->addLine($qtdTab.$var." = new TEntry('detail_".$col."[]');");
            $this->addLine($qtdTab.$var."->setSize('100%');");
            $this->addLine($qtdTab.'$this->detail_list->addField(\''.$label.'\', '.$var.');');
        }

        $this->addLine($qtdTab.'$this->detail_list->enableSorting();');
        $this->addLine($qtdTab.'$this->detail_list->addDetail(new stdClass);');
        $this->addLine($qtdTab.'$this->detail_list->addCloneAction();');
        $this->addLine($qtdTab.'$this->form->addContent([new TFormSeparator(\'Itens de '.$detailClass.'\')]);');
        $this->addLine($qtdTab.'$this->form->addContent([$this->detail_list]);');
    }
    //--------------------------------------------------------------------------------------
    private function addDataGridDetailHandlers($qtdTab)
    {
        $detailCols = $this->getDetailEditableColumns();

        $this->addBlankLine();
        $this->addLine($qtdTab.'public function onDetailAdd($param)');
        $this->addLine($qtdTab.'{');
        $this->addLine($qtdTab.ESP.'$uniqid = !empty($param[\'detail_uniqid\']) ? $param[\'detail_uniqid\'] : uniqid();');
        $this->addLine($qtdTab.ESP.'$grid_data = [\'uniqid\' => $uniqid, \'id\' => $param[\'detail_id\'] ?? null];');
        foreach ($detailCols as $col) {
            $this->addLine($qtdTab.ESP.'$grid_data[\''.$col.'\'] = $param[\'detail_'.$col.'\'] ?? null;');
        }
        $this->addLine($qtdTab.ESP.'$row = $this->detail_list->addItem((object) $grid_data);');
        $this->addLine($qtdTab.ESP.'$row->id = $uniqid;');
        $this->addLine($qtdTab.ESP.'TDataGrid::replaceRowById(\'detail_list\', $uniqid, $row);');
        $this->addLine($qtdTab.'}');

        $this->addBlankLine();
        $this->addLine($qtdTab.'public static function onDetailEdit($param)');
        $this->addLine($qtdTab.'{');
        $this->addLine($qtdTab.ESP.'$data = new stdClass;');
        $this->addLine($qtdTab.ESP.'$data->detail_uniqid = $param[\'uniqid\'] ?? null;');
        $this->addLine($qtdTab.ESP.'$data->detail_id     = $param[\'id\'] ?? null;');
        foreach ($detailCols as $col) {
            $this->addLine($qtdTab.ESP.'$data->detail_'.$col.' = $param[\''.$col.'\'] ?? null;');
        }
        $this->addLine($qtdTab.ESP.'TForm::sendData(self::$formId, $data, false, false);');
        $this->addLine($qtdTab.'}');

        $this->addBlankLine();
        $this->addLine($qtdTab.'public static function onDetailDelete($param)');
        $this->addLine($qtdTab.'{');
        $this->addLine($qtdTab.ESP.'TDataGrid::removeRowById(\'detail_list\', $param[\'uniqid\']);');
        $this->addLine($qtdTab.'}');
    }
    //--------------------------------------------------------------------------------------
    private function addMasterDetailOnSave($qtdTab)
    {
        $masterClass = $this->getTableRefClass();
        $detailClass = $this->getDetailClassName();
        $fkCol       = $this->detailFkColumn;
        $detailCols  = $this->getDetailEditableColumns();

        $this->addBlankLine();
        $this->addLine($qtdTab.'public function onSave($param = null)');
        $this->addLine($qtdTab.'{');
        $this->addLine($qtdTab.ESP.'try {');
        $this->addLine($qtdTab.ESP.ESP.'TTransaction::open(self::$database);');
        $this->addLine($qtdTab.ESP.ESP.'$this->form->validate();');
        $this->addLine($qtdTab.ESP.ESP.'$data = $this->form->getData();');
        $this->addBlankLine();
        $this->addLine($qtdTab.ESP.ESP.'$master = new '.$masterClass.';');
        $this->addLine($qtdTab.ESP.ESP.'$master->fromArray((array) $data);');
        $this->addLine($qtdTab.ESP.ESP.'$master->store();');
        $this->addBlankLine();
        $this->addLine($qtdTab.ESP.ESP.$detailClass.'::where(\''.$fkCol.'\', \'=\', $master->{self::$primaryKey})->delete();');
        $this->addBlankLine();

        if ($this->mode === self::MODE_FIELDLIST) {
            $this->addLine($qtdTab.ESP.ESP.'$items = $this->detail_list->getPostData();');
            $this->addLine($qtdTab.ESP.ESP.'if (!empty($items)) {');
            $this->addLine($qtdTab.ESP.ESP.ESP.'foreach ($items as $row) {');
            $this->addLine($qtdTab.ESP.ESP.ESP.ESP.'$detail = new '.$detailClass.';');
            $this->addLine($qtdTab.ESP.ESP.ESP.ESP.'$detail->'.$fkCol.' = $master->{self::$primaryKey};');
            foreach ($detailCols as $col) {
                $this->addLine($qtdTab.ESP.ESP.ESP.ESP.'$detail->'.$col.' = $row->detail_'.$col.' ?? null;');
            }
            $this->addLine($qtdTab.ESP.ESP.ESP.ESP.'$detail->store();');
            $this->addLine($qtdTab.ESP.ESP.ESP.'}');
            $this->addLine($qtdTab.ESP.ESP.'}');
        } else {
            $firstCol = $detailCols[0] ?? 'id';
            $this->addLine($qtdTab.ESP.ESP.'if (!empty($param[\'detail_list_'.$firstCol.'\'])) {');
            $this->addLine($qtdTab.ESP.ESP.ESP.'foreach ($param[\'detail_list_'.$firstCol.'\'] as $key => $value) {');
            $this->addLine($qtdTab.ESP.ESP.ESP.ESP.'$detail = new '.$detailClass.';');
            $this->addLine($qtdTab.ESP.ESP.ESP.ESP.'$detail->'.$fkCol.' = $master->{self::$primaryKey};');
            foreach ($detailCols as $col) {
                $this->addLine($qtdTab.ESP.ESP.ESP.ESP.'$detail->'.$col.' = $param[\'detail_list_'.$col.'\'][$key] ?? null;');
            }
            $this->addLine($qtdTab.ESP.ESP.ESP.ESP.'$detail->store();');
            $this->addLine($qtdTab.ESP.ESP.ESP.'}');
            $this->addLine($qtdTab.ESP.ESP.'}');
        }

        $this->addBlankLine();
        $this->addLine($qtdTab.ESP.ESP.'$data->{self::$primaryKey} = $master->{self::$primaryKey};');
        $this->addLine($qtdTab.ESP.ESP.'$this->form->setData($data);');
        $this->addLine($qtdTab.ESP.ESP.'TTransaction::close();');
        $this->addLine($qtdTab.ESP.ESP.'new TMessage(\'info\', _t(\'Record saved\'), new TAction([\''.$masterClass.'FormList\', \'onReload\']));');
        $this->addLine($qtdTab.ESP.'} catch (Exception $e) {');
        $this->addLine($qtdTab.ESP.ESP.'new TMessage(\'error\', $e->getMessage());');
        $this->addLine($qtdTab.ESP.ESP.'$this->form->setData($this->form->getData());');
        $this->addLine($qtdTab.ESP.ESP.'TTransaction::rollback();');
        $this->addLine($qtdTab.ESP.'}');
        $this->addLine($qtdTab.'}');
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
        $this->addLine(ESP.'private static $database     = \'maindatabase\';');
        $this->addLine(ESP.'private static $activeRecord = \''.$this->getTableRefClass().'\';');
        $this->addLine(ESP.'private static $primaryKey   = \''.$pkCol.'\';');
        $this->addLine(ESP.'private static $formId       = \''.$this->getFormId().'\';');
        $this->addLine(ESP.'protected $form;');
        $this->addLine(ESP.'protected $detail_list;');
        $this->addBlankLine();
        $this->addLine(ESP.'public function __construct($param = null)');
        $this->addLine(ESP.'{');
        $this->addLine(ESP.ESP.'parent::__construct();');
        $this->addBlankLine();
        $this->addLine(ESP.ESP.'$this->form = new BootstrapFormBuilder(self::$formId);');
        $this->addLine(ESP.ESP.'$this->form->setFormTitle(\''.$this->getTableRefClass().' (Mestre-Detalhe)\');');
        $this->addLine(ESP.ESP.'$this->form->setFieldSizes(\'100%\');');
        $this->addLine(ESP.ESP.'$this->form->generateAria();');
        $this->addLine(ESP.ESP.'$this->form->enableCSRFProtection();');
        $this->addBlankLine();
        $this->addBootstrapFormFields(ESP.ESP, true, false);
        $this->addBlankLine();

        if ($this->mode === self::MODE_FIELDLIST) {
            $this->addDetailSectionFieldList(ESP.ESP);
        } else {
            $this->addDetailSectionDataGrid(ESP.ESP);
        }

        $this->addBlankLine();
        $this->addLine(ESP.ESP.'$btnSave = $this->form->addAction(_t(\'Save\'), new TAction([$this, \'onSave\']), \'fas:save\');');
        $this->addLine(ESP.ESP.'$btnSave->addStyleClass(\'btn-primary\');');
        $this->addLine(ESP.ESP.'$this->form->addActionLink(_t(\'Back\'), new TAction([\''.$this->getTableRefClass().'FormList\', \'onReload\']), \'fas:arrow-left #000000\');');
        $this->addBlankLine();
        $this->addLine(ESP.ESP.'$container = new TVBox;');
        $this->addLine(ESP.ESP.'$container->style = \'width: 100%\';');
        $this->addLine(ESP.ESP.'$container->add(new TXMLBreadCrumb(\'menu.xml\', __CLASS__));');
        $this->addLine(ESP.ESP.'$container->add($this->form);');
        $this->addLine(ESP.ESP.'parent::add($container);');
        $this->addLine(ESP.'}');

        if ($this->mode === self::MODE_DATAGRID) {
            $this->addDataGridDetailHandlers(ESP);
        }
        $this->addMasterDetailOnSave(ESP);

        $this->addLine('}');
        return $this->showContent($print);
    }
}
