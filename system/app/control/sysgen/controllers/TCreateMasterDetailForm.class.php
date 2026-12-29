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
 * seguindo a skill adianti-master-detail:
 *  - Suporte a 1 tabela Pai + 1 ou N tabelas Filhas (abas appendPage quando N > 1);
 *  - Padrão A (DataGrid + generateHiddenFields) e Padrão B (TFieldList inline) por detalhe;
 *  - Colunas calculadas (={qtd} * {preco}), totalização e setChangeAction opcionais;
 *  - Persistência atômica (mestre + todos os detalhes) em transação única.
 */
class TCreateMasterDetailForm extends TCreateFormGeneric
{
    const MODE_DATAGRID  = 'datagrid';
    const MODE_FIELDLIST = 'fieldlist';

    /** @var array<int, array<string, mixed>> */
    private $details = [];

    public function __construct(
        $pathFolder,
        $masterTableName,
        $masterColumnsProperties,
        $detailTableName = null,
        $detailFkColumn = null,
        $detailColumnsProperties = null
    ) {
        parent::__construct($pathFolder, $masterTableName, $masterColumnsProperties);

        $className = $this->getTableRefClass().'MasterDetailForm';
        $this->setTableRefClassForm($className);
        $this->setFileName($className.'.php');

        if (!empty($detailTableName) && !empty($detailColumnsProperties)) {
            $this->addDetail($detailTableName, (string) $detailFkColumn, $detailColumnsProperties, self::MODE_DATAGRID);
        }
    }
    //--------------------------------------------------------------------------------------
    /**
     * Adiciona uma tabela detalhe ao formulário Mestre-Detalhe.
     *
     * @param string $detailTableName
     * @param string $detailFkColumn
     * @param array  $detailColumnsProperties
     * @param string $mode    MODE_DATAGRID | MODE_FIELDLIST
     * @param array  $options ['visible_columns'=>[], 'qty_column'=>..., 'price_column'=>..., 'total_column'=>..., 'change_action_column'=>...]
     * @return self
     */
    public function addDetail(
        $detailTableName,
        $detailFkColumn,
        $detailColumnsProperties,
        $mode = self::MODE_DATAGRID,
        array $options = []
    ) {
        TGeneratorHelper::validateListColumnsProperties($detailColumnsProperties);
        $this->details[] = [
            'table'   => strtolower((string) $detailTableName),
            'class'   => TGeneratorHelper::toPascalCase($detailTableName),
            'fk'      => (string) $detailFkColumn,
            'columns' => $detailColumnsProperties,
            'mode'    => ($mode === self::MODE_FIELDLIST) ? self::MODE_FIELDLIST : self::MODE_DATAGRID,
            'options' => $options,
        ];
        return $this;
    }
    //--------------------------------------------------------------------------------------
    public function getDetails()
    {
        return $this->details;
    }
    //--------------------------------------------------------------------------------------
    public function isMultiDetail()
    {
        return count($this->details) > 1;
    }
    //--------------------------------------------------------------------------------------
    public function setMode($mode)
    {
        $normalized = ($mode === self::MODE_FIELDLIST) ? self::MODE_FIELDLIST : self::MODE_DATAGRID;
        if (!empty($this->details)) {
            $this->details[0]['mode'] = $normalized;
        }
    }
    public function getMode()
    {
        return $this->details[0]['mode'] ?? self::MODE_DATAGRID;
    }
    public function getDetailClassName()
    {
        return $this->details[0]['class'] ?? '';
    }
    public function getDetailTableName()
    {
        return $this->details[0]['table'] ?? '';
    }
    public function getDetailFkColumn()
    {
        return $this->details[0]['fk'] ?? '';
    }
    //--------------------------------------------------------------------------------------
    /**
     * Configura cálculo de subtotal/total para um detalhe (por índice ou nome da tabela).
     */
    public function setDetailCalculation($indexOrTable, $qtyColumn, $priceColumn, $totalColumn = null, $changeActionColumn = null)
    {
        $idx = $this->resolveDetailIndex($indexOrTable);
        if ($idx !== null) {
            $this->details[$idx]['options']['qty_column']   = $qtyColumn;
            $this->details[$idx]['options']['price_column'] = $priceColumn;
            if (!empty($totalColumn)) {
                $this->details[$idx]['options']['total_column'] = $totalColumn;
            }
            if (!empty($changeActionColumn)) {
                $this->details[$idx]['options']['change_action_column'] = $changeActionColumn;
            }
        }
        return $this;
    }
    //--------------------------------------------------------------------------------------
    private function resolveDetailIndex($indexOrTable)
    {
        if (is_int($indexOrTable) && isset($this->details[$indexOrTable])) {
            return $indexOrTable;
        }
        $target = strtolower((string) $indexOrTable);
        foreach ($this->details as $idx => $detail) {
            if ($detail['table'] === $target) {
                return $idx;
            }
        }
        return null;
    }
    //--------------------------------------------------------------------------------------
    protected function getDetailContext(array $detail)
    {
        $multi = $this->isMultiDetail();
        $slug  = $detail['table'];
        $cls   = $detail['class'];

        return [
            'prop'       => $multi ? 'detail_list_'.$slug : 'detail_list',
            'gridId'     => $multi ? 'detail_list_'.$slug : 'detail_list',
            'prefix'     => $multi ? 'detail_'.$slug.'_' : 'detail_',
            'methodAdd'  => $multi ? 'onDetailAdd'.$cls : 'onDetailAdd',
            'methodEdit' => $multi ? 'onDetailEdit'.$cls : 'onDetailEdit',
            'methodDel'  => $multi ? 'onDetailDelete'.$cls : 'onDetailDelete',
            'methodChg'  => $multi ? 'onDetailChange'.$cls : 'onDetailChange',
            'methodTot'  => $multi ? 'onTotalUpdate'.$cls : 'onTotalUpdate',
            'btnName'    => $multi ? 'add_detail_'.$slug : 'add_detail',
        ];
    }
    //--------------------------------------------------------------------------------------
    protected function getDetailEditableColumnsFor(array $detail)
    {
        $cols = $detail['columns']['COLUMN_NAME'] ?? [];
        $pk = $cols[0] ?? 'id';
        $visibleFilter = $detail['options']['visible_columns'] ?? null;
        $result = [];

        foreach ($cols as $col) {
            if (strtolower($col) === strtolower($pk)) {
                continue;
            }
            if (strtolower($col) === strtolower($detail['fk'])) {
                continue;
            }
            if (self::isAutoAuditColumn($col)) {
                continue;
            }
            if (is_array($visibleFilter) && !empty($visibleFilter) && !in_array($col, $visibleFilter, true)) {
                continue;
            }
            $result[] = $col;
        }
        return $result;
    }
    //--------------------------------------------------------------------------------------
    private function isNumericDetailColumn(array $detail, $colName)
    {
        $cols  = $detail['columns']['COLUMN_NAME'] ?? [];
        $types = $detail['columns']['DATA_TYPE'] ?? [];
        $idx   = array_search($colName, $cols, true);
        if ($idx === false) {
            return false;
        }
        $type = strtolower((string) ($types[$idx] ?? ''));
        $base = preg_replace('/\(.*/', '', trim($type));
        return in_array($base, ['decimal', 'numeric', 'float', 'double', 'real', 'money', 'smallmoney'], true);
    }
    //--------------------------------------------------------------------------------------
    private function addDetailSectionDataGrid($qtdTab, array $detail)
    {
        $detailCols  = $this->getDetailEditableColumnsFor($detail);
        $detailClass = $detail['class'];
        $ctx         = $this->getDetailContext($detail);
        $opts        = $detail['options'];
        $qtyCol      = $opts['qty_column'] ?? null;
        $priceCol    = $opts['price_column'] ?? null;
        $changeCol   = $opts['change_action_column'] ?? null;
        $hasCalc     = !empty($qtyCol) && !empty($priceCol);

        $this->addLine($qtdTab.'// Seção de Detalhes ('.$detailClass.') — Padrão DataGrid + generateHiddenFields');
        if (!$this->isMultiDetail()) {
            $this->addLine($qtdTab.'$this->form->addContent([new TFormSeparator(\'Itens de '.$detailClass.'\')]);');
        }
        $this->addBlankLine();
        $this->addLine($qtdTab.'$'.$ctx['prefix'].'uniqid = new THidden(\''.$ctx['prefix'].'uniqid\');');
        $this->addLine($qtdTab.'$'.$ctx['prefix'].'id     = new THidden(\''.$ctx['prefix'].'id\');');
        $this->addLine($qtdTab.'$this->form->addFields([$'.$ctx['prefix'].'uniqid], [$'.$ctx['prefix'].'id]);');
        $this->addBlankLine();

        foreach ($detailCols as $col) {
            $fieldName = $ctx['prefix'].$col;
            $var       = '$'.strtolower($fieldName);
            $label     = EasyLabel::convertLabel($col, null);
            $labelExpr = $this->buildLabelExpression($label, false);

            if ($this->isNumericDetailColumn($detail, $col) || $col === $qtyCol || $col === $priceCol) {
                $this->addLine($qtdTab.$var." = new TNumeric('".$fieldName."', 2, ',', '.');");
                $this->addLine($qtdTab.$var."->setNumericMask(2, ',', '.', true);");
            } else {
                $this->addLine($qtdTab.$var." = new TEntry('".$fieldName."');");
            }
            if (!empty($changeCol) && $col === $changeCol) {
                $this->addLine($qtdTab.$var.'->setChangeAction(new TAction([$this, \''.$ctx['methodChg'].'\']));');
            }
            $this->addLine($qtdTab.$var."->setSize('100%');");
            $this->addLine($qtdTab.'$this->form->addFields(['.$labelExpr.', '.$var.']);');
        }

        $this->addBlankLine();
        $this->addLine($qtdTab.'$'.$ctx['btnName'].' = TButton::create(\''.$ctx['btnName'].'\', [$this, \''.$ctx['methodAdd'].'\'], \'Adicionar Item\', \'fa:plus-circle green\');');
        $this->addLine($qtdTab.'$'.$ctx['btnName'].'->getAction()->setParameter(\'static\', \'1\');');
        $this->addLine($qtdTab.'$this->form->addFields([], [$'.$ctx['btnName'].']);');
        $this->addBlankLine();

        $prop = '$this->'.$ctx['prop'];
        $this->addLine($qtdTab.$prop.' = new BootstrapDatagridWrapper(new TDataGrid);');
        $this->addLine($qtdTab.$prop.'->setId(\''.$ctx['gridId'].'\');');
        $this->addLine($qtdTab.$prop.'->setHeight(200);');
        $this->addLine($qtdTab.$prop.'->makeScrollable();');
        $this->addLine($qtdTab.$prop.'->generateHiddenFields();');
        $this->addBlankLine();
        $this->addLine($qtdTab.'$col_uniq = new TDataGridColumn(\'uniqid\', \'Uniqid\', \'center\', \'5%\');');
        $this->addLine($qtdTab.'$col_id   = new TDataGridColumn(\'id\', \'ID\', \'center\', \'5%\');');
        $this->addLine($qtdTab.'$col_uniq->setVisibility(false);');
        $this->addLine($qtdTab.'$col_id->setVisibility(false);');
        $this->addLine($qtdTab.$prop.'->addColumn($col_uniq);');
        $this->addLine($qtdTab.$prop.'->addColumn($col_id);');

        foreach ($detailCols as $col) {
            $label = addslashes(EasyLabel::convertLabel($col, null));
            $align = ($this->isNumericDetailColumn($detail, $col) || $col === $qtyCol || $col === $priceCol) ? 'right' : 'left';
            $this->addLine($qtdTab.$prop.'->addColumn(new TDataGridColumn(\''.$col.'\', \''.$label.'\', \''.$align.'\'));');
        }

        if ($hasCalc) {
            $this->addLine($qtdTab.'$col_subt = new TDataGridColumn(\'={'.$qtyCol.'} * {'.$priceCol.'}\', \'Subtotal\', \'right\');');
            $this->addLine($qtdTab.'$col_subt->setTransformer(function ($value) {');
            $this->addLine($qtdTab.ESP.'return is_numeric($value) ? \'R$ \' . number_format((float) $value, 2, \',\', \'.\') : $value;');
            $this->addLine($qtdTab.'});');
            $this->addLine($qtdTab.'$col_subt->enableTotal(\'sum\', \'R$ \', 2, \',\', \'.\');');
            $this->addLine($qtdTab.$prop.'->addColumn($col_subt);');
        }

        $this->addBlankLine();
        $this->addLine($qtdTab.'$act_edit = new TDataGridAction([$this, \''.$ctx['methodEdit'].'\']);');
        $this->addLine($qtdTab.'$act_edit->setFields([\'uniqid\', \'*\']);');
        $this->addLine($qtdTab.$prop.'->addAction($act_edit, _t(\'Edit\'), \'far:edit #478fca\');');
        $this->addLine($qtdTab.'$act_del = new TDataGridAction([$this, \''.$ctx['methodDel'].'\']);');
        $this->addLine($qtdTab.'$act_del->setField(\'uniqid\');');
        $this->addLine($qtdTab.$prop.'->addAction($act_del, _t(\'Delete\'), \'fas:trash-alt #dd5a43\');');
        $this->addLine($qtdTab.$prop.'->createModel();');
        $this->addBlankLine();
        $this->addLine($qtdTab.'$panel_'.$ctx['gridId'].' = new TPanelGroup;');
        $this->addLine($qtdTab.'$panel_'.$ctx['gridId'].'->add('.$prop.');');
        $this->addLine($qtdTab.'$this->form->addContent([$panel_'.$ctx['gridId'].']);');
    }
    //--------------------------------------------------------------------------------------
    private function addDetailSectionFieldList($qtdTab, array $detail)
    {
        $detailCols  = $this->getDetailEditableColumnsFor($detail);
        $detailClass = $detail['class'];
        $ctx         = $this->getDetailContext($detail);
        $opts        = $detail['options'];
        $qtyCol      = $opts['qty_column'] ?? null;
        $priceCol    = $opts['price_column'] ?? null;
        $changeCol   = $opts['change_action_column'] ?? null;
        $hasCalc     = !empty($qtyCol) && !empty($priceCol);
        $prop        = '$this->'.$ctx['prop'];

        $this->addLine($qtdTab.'// Seção de Detalhes ('.$detailClass.') — Padrão TFieldList Inline');
        $this->addLine($qtdTab.$prop.' = new TFieldList;');
        $this->addLine($qtdTab.$prop.'->generateAria();');
        $this->addLine($qtdTab.$prop.'->width = \'100%\';');
        $this->addLine($qtdTab.$prop.'->name = \''.$ctx['gridId'].'\';');
        $this->addLine($qtdTab.$prop.'->addHeader();');

        foreach ($detailCols as $col) {
            $fieldName = $ctx['prefix'].$col;
            $var       = '$'.strtolower($fieldName);
            $label     = addslashes(EasyLabel::convertLabel($col, null));
            $isCalcCol = ($col === $qtyCol || $col === $priceCol);

            if ($this->isNumericDetailColumn($detail, $col) || $isCalcCol) {
                $this->addLine($qtdTab.$var." = new TNumeric('".$fieldName."[]', 2, ',', '.');");
                $this->addLine($qtdTab.$var."->setNumericMask(2, ',', '.', true);");
            } else {
                $this->addLine($qtdTab.$var." = new TEntry('".$fieldName."[]');");
            }
            if (!empty($changeCol) && $col === $changeCol) {
                $this->addLine($qtdTab.$var.'->setChangeAction(new TAction([$this, \''.$ctx['methodChg'].'\']));');
            }
            $this->addLine($qtdTab.$var."->setSize('100%');");
            if ($hasCalc && $isCalcCol) {
                $this->addLine($qtdTab.$prop.'->addField(\''.$label.'\', '.$var.', [\'sum\' => true]);');
            } else {
                $this->addLine($qtdTab.$prop.'->addField(\''.$label.'\', '.$var.');');
            }
        }

        if ($hasCalc) {
            $this->addLine($qtdTab.$prop.'->setTotalUpdateAction(new TAction([$this, \''.$ctx['methodTot'].'\']));');
        }
        $this->addLine($qtdTab.$prop.'->enableSorting();');
        $this->addLine($qtdTab.$prop.'->addDetail(new stdClass);');
        $this->addLine($qtdTab.$prop.'->addCloneAction();');
        if (!$this->isMultiDetail()) {
            $this->addLine($qtdTab.'$this->form->addContent([new TFormSeparator(\'Itens de '.$detailClass.'\')]);');
        }
        $this->addLine($qtdTab.'$this->form->addContent(['.$prop.']);');
    }
    //--------------------------------------------------------------------------------------
    private function addDataGridDetailHandlers($qtdTab, array $detail)
    {
        $detailCols = $this->getDetailEditableColumnsFor($detail);
        $ctx        = $this->getDetailContext($detail);
        $prop       = '$this->'.$ctx['prop'];

        $this->addBlankLine();
        $this->addLine($qtdTab.'public function '.$ctx['methodAdd'].'($param)');
        $this->addLine($qtdTab.'{');
        $this->addLine($qtdTab.ESP.'$uniqid = !empty($param[\''.$ctx['prefix'].'uniqid\']) ? $param[\''.$ctx['prefix'].'uniqid\'] : uniqid();');
        $this->addLine($qtdTab.ESP.'$grid_data = [\'uniqid\' => $uniqid, \'id\' => $param[\''.$ctx['prefix'].'id\'] ?? null];');
        foreach ($detailCols as $col) {
            $this->addLine($qtdTab.ESP.'$grid_data[\''.$col.'\'] = $param[\''.$ctx['prefix'].$col.'\'] ?? null;');
        }
        $this->addLine($qtdTab.ESP.'$row = '.$prop.'->addItem((object) $grid_data);');
        $this->addLine($qtdTab.ESP.'$row->id = $uniqid;');
        $this->addLine($qtdTab.ESP.'TDataGrid::replaceRowById(\''.$ctx['gridId'].'\', $uniqid, $row);');
        $this->addLine($qtdTab.'}');

        $this->addBlankLine();
        $this->addLine($qtdTab.'public static function '.$ctx['methodEdit'].'($param)');
        $this->addLine($qtdTab.'{');
        $this->addLine($qtdTab.ESP.'$data = new stdClass;');
        $this->addLine($qtdTab.ESP.'$data->'.$ctx['prefix'].'uniqid = $param[\'uniqid\'] ?? null;');
        $this->addLine($qtdTab.ESP.'$data->'.$ctx['prefix'].'id     = $param[\'id\'] ?? null;');
        foreach ($detailCols as $col) {
            $this->addLine($qtdTab.ESP.'$data->'.$ctx['prefix'].$col.' = $param[\''.$col.'\'] ?? null;');
        }
        $this->addLine($qtdTab.ESP.'TForm::sendData(self::$formId, $data, false, false);');
        $this->addLine($qtdTab.'}');

        $this->addBlankLine();
        $this->addLine($qtdTab.'public static function '.$ctx['methodDel'].'($param)');
        $this->addLine($qtdTab.'{');
        $this->addLine($qtdTab.ESP.'TDataGrid::removeRowById(\''.$ctx['gridId'].'\', $param[\'uniqid\']);');
        $this->addLine($qtdTab.'}');
    }
    //--------------------------------------------------------------------------------------
    private function addOptionalDetailCallbacks($qtdTab, array $detail)
    {
        $ctx       = $this->getDetailContext($detail);
        $opts      = $detail['options'];
        $qtyCol    = $opts['qty_column'] ?? null;
        $priceCol  = $opts['price_column'] ?? null;
        $totalCol  = $opts['total_column'] ?? null;
        $changeCol = $opts['change_action_column'] ?? null;

        if (!empty($changeCol)) {
            $this->addBlankLine();
            $this->addLine($qtdTab.'public static function '.$ctx['methodChg'].'($param)');
            $this->addLine($qtdTab.'{');
            $this->addLine($qtdTab.ESP.'try {');
            $this->addLine($qtdTab.ESP.ESP.'TTransaction::openFake(self::$database);');
            $this->addLine($qtdTab.ESP.ESP.'$data = new stdClass;');
            $this->addLine($qtdTab.ESP.ESP.'// Preencha aqui a busca dinâmica ao alterar '.$changeCol);
            $this->addLine($qtdTab.ESP.ESP.'TForm::sendData(self::$formId, $data, false, false);');
            $this->addLine($qtdTab.ESP.ESP.'TTransaction::close();');
            $this->addLine($qtdTab.ESP.'} catch (Exception $e) {');
            $this->addLine($qtdTab.ESP.ESP.'TTransaction::rollback();');
            $this->addLine($qtdTab.ESP.'}');
            $this->addLine($qtdTab.'}');
        }

        if ($detail['mode'] === self::MODE_FIELDLIST && !empty($qtyCol) && !empty($priceCol)) {
            $this->addBlankLine();
            $this->addLine($qtdTab.'public static function '.$ctx['methodTot'].'($param)');
            $this->addLine($qtdTab.'{');
            $this->addLine($qtdTab.ESP.'$total = 0;');
            $this->addLine($qtdTab.ESP.'$qtys   = $param[\''.$ctx['prefix'].$qtyCol.'\'] ?? [];');
            $this->addLine($qtdTab.ESP.'$prices = $param[\''.$ctx['prefix'].$priceCol.'\'] ?? [];');
            $this->addLine($qtdTab.ESP.'foreach ($qtys as $idx => $qty) {');
            $this->addLine($qtdTab.ESP.ESP.'$q = (float) str_replace([\'.\', \',\'], [\'\', \'.\'], (string) $qty);');
            $this->addLine($qtdTab.ESP.ESP.'$p = (float) str_replace([\'.\', \',\'], [\'\', \'.\'], (string) ($prices[$idx] ?? 0));');
            $this->addLine($qtdTab.ESP.ESP.'$total += ($q * $p);');
            $this->addLine($qtdTab.ESP.'}');
            if (!empty($totalCol)) {
                $this->addLine($qtdTab.ESP.'$data = new stdClass;');
                $this->addLine($qtdTab.ESP.'$data->'.$totalCol.' = number_format($total, 2, \',\', \'.\');');
                $this->addLine($qtdTab.ESP.'TForm::sendData(self::$formId, $data, false, false);');
            }
            $this->addLine($qtdTab.'}');
        }
    }
    //--------------------------------------------------------------------------------------
    private function addMasterDetailOnSave($qtdTab)
    {
        $masterClass = $this->getTableRefClass();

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

        $hasMasterTotalUpdate = false;

        foreach ($this->details as $detail) {
            $detailClass = $detail['class'];
            $fkCol       = $detail['fk'];
            $detailCols  = $this->getDetailEditableColumnsFor($detail);
            $ctx         = $this->getDetailContext($detail);
            $opts        = $detail['options'];
            $qtyCol      = $opts['qty_column'] ?? null;
            $priceCol    = $opts['price_column'] ?? null;
            $totalCol    = $opts['total_column'] ?? null;
            $hasCalc     = !empty($qtyCol) && !empty($priceCol);

            $this->addBlankLine();
            $this->addLine($qtdTab.ESP.ESP.$detailClass.'::where(\''.$fkCol.'\', \'=\', $master->{self::$primaryKey})->delete();');
            if ($hasCalc && !empty($totalCol)) {
                $this->addLine($qtdTab.ESP.ESP.'$total_'.$detail['table'].' = 0;');
            }

            if ($detail['mode'] === self::MODE_FIELDLIST) {
                $this->addLine($qtdTab.ESP.ESP.'$items = $this->'.$ctx['prop'].'->getPostData();');
                $this->addLine($qtdTab.ESP.ESP.'if (!empty($items)) {');
                $this->addLine($qtdTab.ESP.ESP.ESP.'foreach ($items as $row) {');
                $this->addLine($qtdTab.ESP.ESP.ESP.ESP.'$detail = new '.$detailClass.';');
                $this->addLine($qtdTab.ESP.ESP.ESP.ESP.'$detail->'.$fkCol.' = $master->{self::$primaryKey};');
                foreach ($detailCols as $col) {
                    $this->addLine($qtdTab.ESP.ESP.ESP.ESP.'$detail->'.$col.' = $row->'.$ctx['prefix'].$col.' ?? null;');
                }
                if ($hasCalc && !empty($totalCol)) {
                    $this->addLine($qtdTab.ESP.ESP.ESP.ESP.'$total_'.$detail['table'].' += ((float) $detail->'.$qtyCol.' * (float) $detail->'.$priceCol.');');
                }
                $this->addLine($qtdTab.ESP.ESP.ESP.ESP.'$detail->store();');
                $this->addLine($qtdTab.ESP.ESP.ESP.'}');
                $this->addLine($qtdTab.ESP.ESP.'}');
            } else {
                $firstCol = $detailCols[0] ?? 'id';
                $this->addLine($qtdTab.ESP.ESP.'if (!empty($param[\''.$ctx['gridId'].'_'.$firstCol.'\'])) {');
                $this->addLine($qtdTab.ESP.ESP.ESP.'foreach ($param[\''.$ctx['gridId'].'_'.$firstCol.'\'] as $key => $value) {');
                $this->addLine($qtdTab.ESP.ESP.ESP.ESP.'$detail = new '.$detailClass.';');
                $this->addLine($qtdTab.ESP.ESP.ESP.ESP.'$detail->'.$fkCol.' = $master->{self::$primaryKey};');
                foreach ($detailCols as $col) {
                    $this->addLine($qtdTab.ESP.ESP.ESP.ESP.'$detail->'.$col.' = $param[\''.$ctx['gridId'].'_'.$col.'\'][$key] ?? null;');
                }
                if ($hasCalc && !empty($totalCol)) {
                    $this->addLine($qtdTab.ESP.ESP.ESP.ESP.'$total_'.$detail['table'].' += ((float) $detail->'.$qtyCol.' * (float) $detail->'.$priceCol.');');
                }
                $this->addLine($qtdTab.ESP.ESP.ESP.ESP.'$detail->store();');
                $this->addLine($qtdTab.ESP.ESP.ESP.'}');
                $this->addLine($qtdTab.ESP.ESP.'}');
            }

            if ($hasCalc && !empty($totalCol)) {
                $this->addLine($qtdTab.ESP.ESP.'$master->'.$totalCol.' = $total_'.$detail['table'].';');
                $hasMasterTotalUpdate = true;
            }
        }

        if ($hasMasterTotalUpdate) {
            $this->addLine($qtdTab.ESP.ESP.'$master->store();');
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
    /**
     * Gera trecho pronto para colar no menu.xml (padrão adianti-menuxml).
     *
     * @return string
     */
    public function buildMenuXmlSnippet()
    {
        $className = $this->getTableRefClassForm();
        $label     = $this->getTableRefClass().' (Mestre-Detalhe)';
        $lines = [
            "<menuitem label='".$label."'>",
            ESP.'<icon>fas:layer-group fa-fw #10B981</icon>',
            ESP.'<action>'.$className.'</action>',
            '</menuitem>',
        ];
        return implode(EOL, $lines);
    }
    //--------------------------------------------------------------------------------------
    /**
     * Gera Migration incremental (FormDinMigration) de permissão para esta tela Mestre-Detalhe.
     *
     * @param string $version Ex.: 'V003'
     * @return string
     */
    public function buildIncrementalPermissionMigration($version = 'V003')
    {
        $controller = $this->getTableRefClassForm();
        $className  = $version.'Create'.$controller.'Permission';
        $label      = $this->getTableRefClass().' (Mestre-Detalhe)';
        $sysVersion = (string) TSysgenSession::getValue('GEN_SYSTEM_VERSION');
        if (empty($sysVersion)) {
            $sysVersion = '1.0.0';
        }

        $lines = [
            '<?php',
            '/**',
            ' * Migration incremental de permissão gerada pelo SysGenAd.',
            ' */',
            'class '.$className.' extends FormDinMigration',
            '{',
            ESP.'public function getVersion(): string',
            ESP.'{',
            ESP.ESP."return '".$version."';",
            ESP.'}',
            '',
            ESP.'public function getDescription(): string',
            ESP.'{',
            ESP.ESP."return 'Registra permissão da tela Mestre-Detalhe ".$controller."';",
            ESP.'}',
            '',
            ESP.'public function getDatabase(): string',
            ESP.'{',
            ESP.ESP."return 'permission';",
            ESP.'}',
            '',
            ESP.'public function getSystemVersion(): string',
            ESP.'{',
            ESP.ESP."return '".$sysVersion."';",
            ESP.'}',
            '',
            ESP.'public function up(): void',
            ESP.'{',
            ESP.ESP."\$this->execute(\"INSERT INTO system_program (id, name, controller) SELECT COALESCE(MAX(id), 0) + 1, '".$label."', '".$controller."' FROM system_program WHERE NOT EXISTS (SELECT 1 FROM system_program WHERE controller = '".$controller."')\");",
            ESP.ESP."\$this->execute(\"INSERT INTO system_group_program (id, system_group_id, system_program_id) SELECT COALESCE(MAX(id), 0) + 1, 1, (SELECT id FROM system_program WHERE controller = '".$controller."') FROM system_group_program WHERE NOT EXISTS (SELECT 1 FROM system_group_program WHERE system_group_id = 1 AND system_program_id = (SELECT id FROM system_program WHERE controller = '".$controller."'))\");",
            ESP.'}',
            '',
            ESP.'public function down(): void',
            ESP.'{',
            ESP.ESP."\$this->execute(\"DELETE FROM system_program_method_role WHERE system_program_id IN (SELECT id FROM system_program WHERE controller = '".$controller."')\");",
            ESP.ESP."\$this->execute(\"DELETE FROM system_user_program WHERE system_program_id IN (SELECT id FROM system_program WHERE controller = '".$controller."')\");",
            ESP.ESP."\$this->execute(\"DELETE FROM system_group_program WHERE system_program_id IN (SELECT id FROM system_program WHERE controller = '".$controller."')\");",
            ESP.ESP."\$this->execute(\"DELETE FROM system_program WHERE controller = '".$controller."'\");",
            ESP.'}',
            '}',
        ];
        return implode(EOL, $lines);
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

        foreach ($this->details as $detail) {
            $ctx = $this->getDetailContext($detail);
            $this->addLine(ESP.'protected $'.$ctx['prop'].';');
        }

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

        if ($this->isMultiDetail()) {
            $this->addLine(ESP.ESP.'$this->form->appendPage(\'Dados Principais\');');
        }
        $this->addBootstrapFormFields(ESP.ESP, true, false);
        $this->addBlankLine();

        foreach ($this->details as $detail) {
            if ($this->isMultiDetail()) {
                $this->addLine(ESP.ESP.'$this->form->appendPage(\''.$detail['class'].'\');');
            }
            if ($detail['mode'] === self::MODE_FIELDLIST) {
                $this->addDetailSectionFieldList(ESP.ESP, $detail);
            } else {
                $this->addDetailSectionDataGrid(ESP.ESP, $detail);
            }
            $this->addBlankLine();
        }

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

        foreach ($this->details as $detail) {
            if ($detail['mode'] === self::MODE_DATAGRID) {
                $this->addDataGridDetailHandlers(ESP, $detail);
            }
            $this->addOptionalDetailCallbacks(ESP, $detail);
        }
        $this->addMasterDetailOnSave(ESP);

        $this->addLine('}');
        return $this->showContent($print);
    }
}
