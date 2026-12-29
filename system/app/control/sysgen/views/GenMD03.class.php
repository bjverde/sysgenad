<?php
/**
 * SysGen - Wizard Dedicado de Mestre-Detalhe — Passo 3
 * Gera o arquivo <Master>MasterDetailForm.php, exibe prévia do código com botão Copiar,
 * trecho de menu.xml e migration incremental de permissão.
 *
 * @codeCoverageIgnore
 */
class GenMD03 extends TPage
{
    protected $form;

    public function __construct($param = null)
    {
        parent::__construct();

        try {
            TPage::include_css('app/resources/sysgen.css');
            $pagestep = GenStepHelper::getMasterDetailStepPage(GenStepHelper::MD_STEP03);

            $masterTable   = TSysgenSession::getValue('MD_MASTER_TABLE');
            $relations     = TSysgenSession::getValue('MD_DETAIL_RELATIONS');
            $detailOptions = TSysgenSession::getValue('MD_DETAIL_OPTIONS') ?: [];
            $migVersion    = TSysgenSession::getValue('MD_MIGRATION_VERSION') ?: 'V003';

            $this->form = new BootstrapFormBuilder('form_GenMD03');
            $this->form->setFormTitle('Wizard Mestre-Detalhe — Passo 3: Resultado e Prévia');
            $this->form->setFieldSizes('100%');

            if (empty($masterTable) || empty($relations) || !is_array($relations)) {
                $this->form->addContent([new TAlert('warning', 'Nenhuma configuração de Mestre-Detalhe encontrada. Inicie pelo Passo 1.')]);
                $this->form->addActionLink('Ir ao Passo 1', new TAction(['GenMD01', 'onReload']), 'fas:chevron-circle-left');
            } else {
                $pathFolder = TGeneratorHelper::getPathNewSystem().DS.'app'.DS.'control'.DS.'maindatabase'.DS.'views';
                $masterCols = TGeneratorHelper::loadFieldsTablesSelectedWithFormDin($masterTable, TableInfo::TB_TYPE_TABLE, null);

                $generator = new TCreateMasterDetailForm($pathFolder, $masterTable, $masterCols);
                foreach ($relations as $idx => $relKey) {
                    $parts = explode('|', (string) $relKey);
                    if (count($parts) !== 3) {
                        continue;
                    }
                    list($mTbl, $dTbl, $fkCol) = $parts;
                    $detailCols = TGeneratorHelper::loadFieldsTablesSelectedWithFormDin($dTbl, TableInfo::TB_TYPE_TABLE, null);
                    $opt = $detailOptions[$idx] ?? [];
                    $generator->addDetail(
                        $dTbl,
                        $fkCol,
                        $detailCols,
                        $opt['mode'] ?? TCreateMasterDetailForm::MODE_DATAGRID,
                        $opt
                    );
                }

                $phpCode       = $generator->show(false);
                $menuSnippet   = $generator->buildMenuXmlSnippet();
                $migrationCode = $generator->buildIncrementalPermissionMigration($migVersion);

                if (!is_dir($pathFolder)) {
                    @mkdir($pathFolder, 0777, true);
                }
                if (is_dir($pathFolder)) {
                    $generator->saveFile();
                    $this->form->addContent([new TAlert('success', 'Arquivo salvo em: <b>'.$pathFolder.DS.$generator->getFileName().'</b>')]);
                }

                $this->form->appendPage($generator->getFileName());
                $this->form->addContent([$this->buildCodePreviewBlock('md_php_code', $phpCode)]);

                $this->form->appendPage('menu.xml');
                $this->form->addContent([$this->buildCodePreviewBlock('md_menu_xml', $menuSnippet)]);

                $this->form->appendPage($migVersion.' Permission Migration');
                $this->form->addContent([$this->buildCodePreviewBlock('md_migration', $migrationCode)]);

                $this->form->addActionLink('Voltar (Passo 2)', new TAction(['GenMD02', 'onReload']), 'fas:chevron-circle-left');
                $this->form->addActionLink('Novo Mestre-Detalhe', new TAction(['GenMD01', 'onReload']), 'fas:plus #4CAF50');
            }

            $vbox = new TVBox;
            $vbox->style = 'width: 100%';
            $vbox->add($pagestep);
            $vbox->add($this->form);
            parent::add($vbox);
        } catch (Exception $e) {
            new TMessage('error', $e->getMessage());
        }
    }

    private function buildCodePreviewBlock($id, $code)
    {
        $wrapper = new TElement('div');
        $btn = new TElement('button');
        $btn->type = 'button';
        $btn->class = 'btn btn-sm btn-outline-primary mb-2';
        $btn->onclick = "navigator.clipboard.writeText(document.getElementById('{$id}').innerText);";
        $btn->add('Copiar código');

        $pre = new TElement('pre');
        $pre->id = $id;
        $pre->style = 'max-height: 480px; overflow: auto; background: #1e1e1e; color: #f8f8f2; padding: 12px; border-radius: 6px; font-size: 12px;';
        $pre->add(htmlspecialchars($code, ENT_QUOTES, 'UTF-8'));

        $wrapper->add($btn);
        $wrapper->add($pre);
        return $wrapper;
    }

    public function onReload($param = null)
    {
    }
}
