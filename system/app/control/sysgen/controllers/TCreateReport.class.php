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
 * Gera telas de relatório tabular multiformato (PDF, HTML, XLS, RTF) usando TTableWriter,
 * seguindo a skill adianti-report (ideal para Tabelas e Views SQL).
 */
class TCreateReport extends TCreateFormGeneric
{
    public function __construct($pathFolder, $tableName, $listColumnsProperties)
    {
        parent::__construct($pathFolder, $tableName, $listColumnsProperties);
        $className = $this->getTableRefClass().'Report';
        $this->setTableRefClassForm($className);
        $this->setFileName($className.'.php');
    }
    //--------------------------------------------------------------------------------------
    public function show($print = false)
    {
        $modelClass = $this->getTableRefClass();
        $reportClass = $this->getTableRefClassForm();
        $allColumns = $this->listColumnsProperties['COLUMN_NAME'] ?? [];
        $visibleCols = [];
        foreach ($allColumns as $col) {
            if (!self::isAutoAuditColumn($col)) {
                $visibleCols[] = $col;
            }
        }
        if (empty($visibleCols)) {
            $visibleCols = $allColumns;
        }
        $colCount = max(1, count($visibleCols));
        $widths = array_fill(0, $colCount, 120);
        if ($colCount > 0) {
            $widths[0] = 60;
        }

        $this->setLinesArrayBranco();
        $this->addLine('<?php');
        $this->addSysGenHeaderNote();
        $this->addBlankLine();
        $this->addLine('class '.$reportClass.' extends TPage');
        $this->addLine('{');
        $this->addLine(ESP.'private static $database     = \'maindatabase\';');
        $this->addLine(ESP.'private static $activeRecord = \''.$modelClass.'\';');
        $this->addLine(ESP.'protected $form;');
        $this->addBlankLine();
        $this->addLine(ESP.'public function __construct()');
        $this->addLine(ESP.'{');
        $this->addLine(ESP.ESP.'parent::__construct();');
        $this->addBlankLine();
        $this->addLine(ESP.ESP.'$this->form = new BootstrapFormBuilder(\'form_'.$reportClass.'\');');
        $this->addLine(ESP.ESP.'$this->form->setFormTitle(\'Relatório de '.$modelClass.'\');');
        $this->addLine(ESP.ESP.'$this->form->setFieldSizes(\'100%\');');
        $this->addBlankLine();
        $this->addBootstrapFormFields(ESP.ESP, true, true);
        $this->addBlankLine();
        $this->addLine(ESP.ESP.'$output_type = new TRadioGroup(\'output_type\');');
        $this->addLine(ESP.ESP.'$output_type->addItems([\'pdf\' => \'PDF (A4)\', \'html\' => \'HTML\', \'xls\' => \'Excel (XLS)\', \'rtf\' => \'Word (RTF)\']);');
        $this->addLine(ESP.ESP.'$output_type->setValue(\'pdf\');');
        $this->addLine(ESP.ESP.'$output_type->setLayout(\'horizontal\');');
        $this->addLine(ESP.ESP.'$output_type->setUseButton();');
        $this->addLine(ESP.ESP.'$this->form->addFields(['.$this->buildLabelExpression('Formato de Saída', false).', $output_type]);');
        $this->addBlankLine();
        $this->addLine(ESP.ESP.'$btn = $this->form->addAction(\'Gerar Relatório\', new TAction([$this, \'onGenerate\']), \'fas:download\');');
        $this->addLine(ESP.ESP.'$btn->addStyleClass(\'btn-primary\');');
        $this->addBlankLine();
        $this->addLine(ESP.ESP.'$container = new TVBox;');
        $this->addLine(ESP.ESP.'$container->style = \'width: 100%\';');
        $this->addLine(ESP.ESP.'$container->add(new TXMLBreadCrumb(\'menu.xml\', __CLASS__));');
        $this->addLine(ESP.ESP.'$container->add($this->form);');
        $this->addLine(ESP.ESP.'parent::add($container);');
        $this->addLine(ESP.'}');
        $this->addBlankLine();

        // onGenerate
        $this->addLine(ESP.'public function onGenerate($param)');
        $this->addLine(ESP.'{');
        $this->addLine(ESP.ESP.'try {');
        $this->addLine(ESP.ESP.ESP.'$data = $this->form->getData();');
        $this->addLine(ESP.ESP.ESP.'$this->form->setData($data);');
        $this->addBlankLine();
        $this->addLine(ESP.ESP.ESP.'TTransaction::openFake(self::$database);');
        $this->addLine(ESP.ESP.ESP.'$repository = new TRepository(self::$activeRecord);');
        $this->addLine(ESP.ESP.ESP.'$criteria = new TCriteria;');
        $this->addLine(ESP.ESP.ESP.'$objects = $repository->load($criteria);');
        $this->addBlankLine();
        $this->addLine(ESP.ESP.ESP.'if (!$objects) {');
        $this->addLine(ESP.ESP.ESP.ESP.'new TMessage(\'info\', _t(\'No records found\'));');
        $this->addLine(ESP.ESP.ESP.ESP.'TTransaction::close();');
        $this->addLine(ESP.ESP.ESP.ESP.'return;');
        $this->addLine(ESP.ESP.ESP.'}');
        $this->addBlankLine();
        $this->addLine(ESP.ESP.ESP.'$widths = ['.implode(', ', $widths).'];');
        $this->addLine(ESP.ESP.ESP.'$format = $data->output_type ?? \'pdf\';');
        $this->addLine(ESP.ESP.ESP.'switch ($format) {');
        $this->addLine(ESP.ESP.ESP.ESP.'case \'html\': $tr = new TTableWriterHTML($widths); break;');
        $this->addLine(ESP.ESP.ESP.ESP.'case \'xls\':  $tr = new TTableWriterXLS($widths); break;');
        $this->addLine(ESP.ESP.ESP.ESP.'case \'rtf\':  $tr = new TTableWriterRTF($widths, \'P\', \'A4\'); break;');
        $this->addLine(ESP.ESP.ESP.ESP.'case \'pdf\':');
        $this->addLine(ESP.ESP.ESP.ESP.'default:     $tr = new TTableWriterPDF($widths, \'P\', \'A4\'); break;');
        $this->addLine(ESP.ESP.ESP.'}');
        $this->addBlankLine();
        $this->addLine(ESP.ESP.ESP.'$tr->addStyle(\'title\',  \'Helvetica\', \'10\', \'B\', \'#ffffff\', \'#2c3e50\');');
        $this->addLine(ESP.ESP.ESP.'$tr->addStyle(\'datap\',  \'Arial\',     \'9\',  \'\',  \'#000000\', \'#f8f9fa\');');
        $this->addLine(ESP.ESP.ESP.'$tr->addStyle(\'datai\',  \'Arial\',     \'9\',  \'\',  \'#000000\', \'#ffffff\');');
        $this->addLine(ESP.ESP.ESP.'$tr->addStyle(\'header\', \'Helvetica\', \'14\', \'B\', \'#2c3e50\', \'#eaeded\');');
        $this->addLine(ESP.ESP.ESP.'$tr->addStyle(\'footer\', \'Helvetica\', \'8\',  \'I\', \'#7f8c8d\', \'#f8f9fa\');');
        $this->addLine(ESP.ESP.ESP.'$tr->addStyle(\'total\',  \'Helvetica\', \'9\',  \'B\', \'#000000\', \'#d5dbdb\');');
        $this->addBlankLine();
        $this->addLine(ESP.ESP.ESP.'$tr->setHeaderCallback(function ($table) {');
        $this->addLine(ESP.ESP.ESP.ESP.'$table->addRow();');
        $this->addLine(ESP.ESP.ESP.ESP.'$table->addCell(\'Relatório de '.$modelClass.'\', \'center\', \'header\', '.$colCount.');');
        $this->addLine(ESP.ESP.ESP.ESP.'$table->addRow();');
        foreach ($visibleCols as $col) {
            $lbl = addslashes(EasyLabel::convertLabel($col, null));
            $this->addLine(ESP.ESP.ESP.ESP.'$table->addCell(\''.$lbl.'\', \'left\', \'title\');');
        }
        $this->addLine(ESP.ESP.ESP.'});');
        $this->addBlankLine();
        $this->addLine(ESP.ESP.ESP.'$tr->setFooterCallback(function ($table) {');
        $this->addLine(ESP.ESP.ESP.ESP.'$table->addRow();');
        $this->addLine(ESP.ESP.ESP.ESP.'$table->addCell(date(\'d/m/Y H:i:s\'), \'right\', \'footer\', '.$colCount.');');
        $this->addLine(ESP.ESP.ESP.'});');
        $this->addBlankLine();
        $this->addLine(ESP.ESP.ESP.'$colour = false;');
        $this->addLine(ESP.ESP.ESP.'foreach ($objects as $object) {');
        $this->addLine(ESP.ESP.ESP.ESP.'$style = $colour ? \'datap\' : \'datai\';');
        $this->addLine(ESP.ESP.ESP.ESP.'$tr->addRow();');
        foreach ($visibleCols as $col) {
            $this->addLine(ESP.ESP.ESP.ESP.'$tr->addCell($object->'.$col.', \'left\', $style);');
        }
        $this->addLine(ESP.ESP.ESP.ESP.'$colour = !$colour;');
        $this->addLine(ESP.ESP.ESP.'}');
        $this->addBlankLine();
        $this->addLine(ESP.ESP.ESP.'$file = \'app/output/'.strtolower($modelClass).'_report.\'.$format;');
        $this->addLine(ESP.ESP.ESP.'$tr->save($file);');
        $this->addLine(ESP.ESP.ESP.'parent::openFile($file);');
        $this->addLine(ESP.ESP.ESP.'TTransaction::close();');
        $this->addLine(ESP.ESP.'} catch (Exception $e) {');
        $this->addLine(ESP.ESP.ESP.'new TMessage(\'error\', $e->getMessage());');
        $this->addLine(ESP.ESP.ESP.'TTransaction::rollback();');
        $this->addLine(ESP.ESP.'}');
        $this->addLine(ESP.'}');
        $this->addLine('}');

        return $this->showContent($print);
    }
}
