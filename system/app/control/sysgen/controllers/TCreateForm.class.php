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

class TCreateForm extends TCreateFormGeneric
{
    /**
     * Create file Form from a table info
     * @param string $pathFolder   - folder path to create file
     * @param string $tableName    - table name
     * @param array $listColumnsProperties
     */
    public function __construct($pathFolder, $tableName, $listColumnsProperties)
    {
        parent::__construct($pathFolder, $tableName, $listColumnsProperties);
    }
    //--------------------------------------------------------------------------------------
    public function addMethod_onSave($qtdTab)
    {
        $this->addBlankLine();
        $this->addLine();
        $this->addLine($qtdTab.'public function onSave($param = null)');
        $this->addLine($qtdTab.'{');
        if (TGeneratorHelper::isLegacyDaoVoMode()) {
            $this->addLine($qtdTab.ESP.'$data = $this->form->getData();');
            $this->addLine($qtdTab.ESP.'try {');
            $this->addLine($qtdTab.ESP.ESP.'$this->form->validate();');
            $this->addLine($qtdTab.ESP.ESP.'$this->form->setData($data);');
            $this->addLine($qtdTab.ESP.ESP.'$vo = new '.$this->getTableRefVO().'();');
            $this->addLine($qtdTab.ESP.ESP.'$controller = new '.$this->getTableRefClass().'Controller();');
            $this->addLine($qtdTab.ESP.ESP.'$resultado = $controller->save($vo);');
            $this->addLine($qtdTab.ESP.ESP.'new TMessage(\'info\', _t(\'Record saved\'), new TAction([\''.$this->getTableRefClass().'FormList\', \'onReload\']));');
            $this->addLine($qtdTab.ESP.'} catch (Exception $e) {');
            $this->addLine($qtdTab.ESP.ESP.'new TMessage(\'error\', $e->getMessage());');
            $this->addLine($qtdTab.ESP.ESP.'$this->form->setData($this->form->getData());');
            $this->addLine($qtdTab.ESP.'}');
        } else {
            $this->addLine($qtdTab.ESP.'try {');
            $this->addLine($qtdTab.ESP.ESP.'TTransaction::open(self::$database);');
            $this->addLine($qtdTab.ESP.ESP.'$this->form->validate();');
            $this->addLine($qtdTab.ESP.ESP.'$data = $this->form->getData();');
            $this->addBlankLine();
            $this->addLine($qtdTab.ESP.ESP.'$object = new '.$this->getTableRefClass().';');
            $this->addLine($qtdTab.ESP.ESP.'$object->fromArray((array) $data);');
            $this->addLine($qtdTab.ESP.ESP.'$object->store();');
            $uploadCols = $this->getUploadColumns();
            if (!empty($uploadCols)) {
                $uploadDir = 'app/output/uploads/'.$this->getTableRef();
                foreach ($uploadCols as $uploadCol) {
                    if (self::isMultiFileColumn($uploadCol)) {
                        $this->addLine($qtdTab.ESP.ESP.'$this->saveFilesByComma($object, $data, \''.$uploadCol.'\', \''.$uploadDir.'\');');
                    } else {
                        $this->addLine($qtdTab.ESP.ESP.'$this->saveFile($object, $data, \''.$uploadCol.'\', \''.$uploadDir.'\');');
                    }
                }
            }
            $this->addBlankLine();
            $this->addLine($qtdTab.ESP.ESP.'$data->{self::$primaryKey} = $object->{self::$primaryKey};');
            $this->addLine($qtdTab.ESP.ESP.'$this->form->setData($data);');
            $this->addBlankLine();
            $this->addLine($qtdTab.ESP.ESP.'TTransaction::close();');
            $this->addLine($qtdTab.ESP.ESP.'new TMessage(\'info\', _t(\'Record saved\'), new TAction([\''.$this->getTableRefClass().'FormList\', \'onReload\']));');
            $this->addLine($qtdTab.ESP.'} catch (Exception $e) {');
            $this->addLine($qtdTab.ESP.ESP.'new TMessage(\'error\', $e->getMessage());');
            $this->addLine($qtdTab.ESP.ESP.'$this->form->setData($this->form->getData());');
            $this->addLine($qtdTab.ESP.ESP.'TTransaction::rollback();');
            $this->addLine($qtdTab.ESP.'}');
        }
        $this->addLine($qtdTab.'}');
    }
    //--------------------------------------------------------------------------------------
    public function addMethod_onEdit($qtdTab)
    {
        $this->addBlankLine();
        $this->addLine();
        $this->addLine($qtdTab.'public function onEdit($param)');
        $this->addLine($qtdTab.'{');
        $this->addLine($qtdTab.ESP.'try {');
        $this->addLine($qtdTab.ESP.ESP.'if (isset($param[\'key\'])) {');
        $this->addLine($qtdTab.ESP.ESP.ESP.'TTransaction::open(self::$database);');
        $this->addLine($qtdTab.ESP.ESP.ESP.'$object = new '.$this->getTableRefClass().'($param[\'key\']);');
        $this->addLine($qtdTab.ESP.ESP.ESP.'$this->form->setData($object);');
        $this->addLine($qtdTab.ESP.ESP.ESP.'TTransaction::close();');
        $this->addLine($qtdTab.ESP.ESP.'} else {');
        $this->addLine($qtdTab.ESP.ESP.ESP.'$this->form->clear(true);');
        $this->addLine($qtdTab.ESP.ESP.'}');
        $this->addLine($qtdTab.ESP.'} catch (Exception $e) {');
        $this->addLine($qtdTab.ESP.ESP.'new TMessage(\'error\', $e->getMessage());');
        $this->addLine($qtdTab.ESP.ESP.'TTransaction::rollback();');
        $this->addLine($qtdTab.ESP.'}');
        $this->addLine($qtdTab.'}');
    }
    //--------------------------------------------------------------------------------------
    public function addMethod_onExecute($qtdTab)
    {
        $this->addBlankLine();
        $this->addLine();
        $this->addLine($qtdTab.'public function onExecute($param)');
        $this->addLine($qtdTab.'{');
        $this->addLine($qtdTab.ESP.'$data = $this->form->getData();');
        $this->addLine($qtdTab.ESP.'try {');
        $this->addLine($qtdTab.ESP.ESP.'$this->form->validate();');
        $this->addLine($qtdTab.ESP.ESP.'$this->form->setData($data);');
        $this->addLine($qtdTab.ESP.ESP.'$vo = new '.$this->getTableRefVO().'();');
        $this->addLine($qtdTab.ESP.ESP.'$controller = new '.$this->getTableRefClass().'Controller();');
        $this->addLine($qtdTab.ESP.ESP.'$resultado = $controller->execProcedure($vo);');
        $this->addLine($qtdTab.ESP.ESP.'new TMessage(\'info\', _t(\'Record saved\'));');
        $this->addLine($qtdTab.ESP.'} catch (Exception $e) {');
        $this->addLine($qtdTab.ESP.ESP.'new TMessage(\'error\', $e->getMessage());');
        $this->addLine($qtdTab.ESP.'}');
        $this->addLine($qtdTab.'}');
    }
    //--------------------------------------------------------------------------------------
    public function addMethod_onClose($qtdTab)
    {
        $this->addBlankLine();
        $this->addLine();
        $this->addLine($qtdTab.'/**');
        $this->addLine($qtdTab.' * Close right panel');
        $this->addLine($qtdTab.' */');
        $this->addLine($qtdTab.' /*');
        $this->addLine($qtdTab.'public function onClose()');
        $this->addLine($qtdTab.'{');
        $this->addLine($qtdTab.ESP.'TScript::create("Template.closeRightPanel()");');
        $this->addLine($qtdTab.'}');
        $this->addLine($qtdTab.' */');
    }
    //--------------------------------------------------------------------------------------
    public function addMethod_onClear($qtdTab)
    {
        $this->addBlankLine();
        $this->addLine();
        $this->addLine($qtdTab.'public function onClear($param = null)');
        $this->addLine($qtdTab.'{');
        $this->addLine($qtdTab.ESP.'$this->form->clear(true);');
        $this->addLine($qtdTab.'}');
    }
    //--------------------------------------------------------------------------------------
    protected function addBasicViewController($qtdTab)
    {
        $this->addMethod_onClose($qtdTab);
        $this->addMethod_onClear($qtdTab);
        if ($this->getTableType() == TableInfo::TB_TYPE_TABLE) {
            $this->addMethod_onSave($qtdTab);
            $this->addMethod_onEdit($qtdTab);
        } elseif ($this->getTableType() == TableInfo::TB_TYPE_PROCEDURE) {
            $this->addMethod_onExecute($qtdTab);
        }
        $this->addBlankLine();
    }
    //--------------------------------------------------------------------------------------
    public function addButtons($qtdTab)
    {
        if ($this->getTableType() == TableInfo::TB_TYPE_TABLE) {
            $this->addLine($qtdTab.'$btnSave = $this->form->addAction(_t(\'Save\'), new TAction([$this, \'onSave\']), \'fas:save\');');
            $this->addLine($qtdTab.'$btnSave->addStyleClass(\'btn-primary\');');
        } elseif ($this->getTableType() == TableInfo::TB_TYPE_PROCEDURE) {
            $this->addLine($qtdTab.'$btnExec = $this->form->addAction(_t(\'Execute\'), new TAction([$this, \'onExecute\']), \'fas:play\');');
            $this->addLine($qtdTab.'$btnExec->addStyleClass(\'btn-primary\');');
        }
        $this->addLine($qtdTab.'$this->form->addActionLink(_t(\'Clear\'), new TAction([$this, \'onClear\']), \'fas:eraser #dd5a43\');');
        $this->addLine($qtdTab.'$this->form->addActionLink(_t(\'Back\'), new TAction([\''.$this->getTableRefClass().'FormList\', \'onReload\']), \'fas:arrow-left #000000\');');
    }
    //--------------------------------------------------------------------------------------
    public function addVbox($qtdTab)
    {
        $this->addLine($qtdTab.'$container = new TVBox;');
        $this->addLine($qtdTab.'$container->style = \'width: 100%\';');
        $this->addLine($qtdTab.'$container->add(new TXMLBreadCrumb(\'menu.xml\', __CLASS__));');
        $this->addLine($qtdTab.'$container->add($this->form);');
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
        $this->addLine(ESP.'private static $database   = \'maindatabase\';');
        $this->addLine(ESP.'private static $activeRecord = \''.$this->getTableRefClass().'\';');
        $this->addLine(ESP.'private static $primaryKey = \''.$pkCol.'\';');
        $this->addLine(ESP.'private static $formId     = \''.$this->getFormId().'\';');
        $this->addLine(ESP.'protected $form;');
        if ($this->getTableType() == TableInfo::TB_TYPE_TABLE && !TGeneratorHelper::isLegacyDaoVoMode() && !empty($this->getUploadColumns())) {
            $this->addBlankLine();
            $this->addLine(ESP.'use Adianti\Base\AdiantiFileSaveTrait;');
        }
        $this->addBlankLine();
        $this->addLine(ESP.'public function __construct($param = null)');
        $this->addLine(ESP.'{');
        $this->addLine(ESP.ESP.'parent::__construct();');
        $this->addBlankLine();
        $this->addLine(ESP.ESP.'$this->form = new BootstrapFormBuilder(self::$formId);');
        $this->addLine(ESP.ESP.'$this->form->setFormTitle(_t(\'Register\').\' '.$this->getTableRefClass().'\');');
        $this->addLine(ESP.ESP.'$this->form->setFieldSizes(\'100%\');');
        $this->addLine(ESP.ESP.'$this->form->generateAria();');
        $this->addLine(ESP.ESP.'$this->form->enableCSRFProtection();');
        $this->addBlankLine();
        $this->addBootstrapFormFields(ESP.ESP, true, false);
        $this->addBlankLine();
        $this->addButtons(ESP.ESP);
        $this->addBlankLine();
        $this->addVbox(ESP.ESP);
        $this->addLine(ESP.'}');
        $this->addBasicViewController(ESP);
        $this->addLine('}');
        return $this->showContent($print);
    }
}
