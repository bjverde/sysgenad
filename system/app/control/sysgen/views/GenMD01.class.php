<?php
/**
 * SysGen - Wizard Dedicado de Mestre-Detalhe — Passo 1
 * Seleciona Tabela Mestre e 1 ou mais Tabelas Detalhe (auto-filtradas pelas FKs reversas).
 *
 * @codeCoverageIgnore
 */
class GenMD01 extends TPage
{
    protected $form;

    public function __construct($param = null)
    {
        parent::__construct();

        try {
            TPage::include_css('app/resources/sysgen.css');
            $pagestep = GenStepHelper::getMasterDetailStepPage(GenStepHelper::MD_STEP01);

            $this->form = new BootstrapFormBuilder('form_GenMD01');
            $this->form->setFormTitle('Wizard Mestre-Detalhe — Passo 1: Seleção de Tabelas');
            $this->form->setFieldSizes('100%');

            $dbms = TSysgenSession::getValue('DBMS');
            if (empty($dbms['DATABASE'])) {
                $alert = new TAlert('warning', 'Conecte-se primeiro a um banco de dados pelo <b>Wizard Principal (Gen00 → Gen02)</b> para carregar as tabelas e chaves estrangeiras.');
                $this->form->addContent([$alert]);
                $this->form->addActionLink('Ir para Wizard Principal', new TAction(['Gen00', 'onReload']), 'fas:magic #f0db4f');
            } else {
                $listFks = TGeneratorHelper::listFKFieldsTablesSelected();
                $allOptions = TGeneratorHelper::buildMasterDetailOptionsFromFks($listFks);

                $masters = [];
                foreach ($allOptions as $relKey => $label) {
                    $parts = explode('|', $relKey);
                    $masterTbl = $parts[0];
                    $masters[$masterTbl] = TGeneratorHelper::toPascalCase($masterTbl).' ('.$masterTbl.')';
                }

                if (empty($masters)) {
                    $alert = new TAlert('info', 'Nenhuma relação 1:N (Chave Estrangeira) foi detectada entre as tabelas selecionadas no banco atual.');
                    $this->form->addContent([$alert]);
                    $this->form->addActionLink('Selecionar Tabelas (Gen02)', new TAction(['Gen02', 'onReload']), 'fas:table #3B82F6');
                } else {
                    $selectedMaster = $param['MD_MASTER_TABLE']
                        ?? TSysgenSession::getValue('MD_MASTER_TABLE')
                        ?? array_key_first($masters);

                    $masterCombo = new TCombo('MD_MASTER_TABLE');
                    $masterCombo->addItems($masters);
                    $masterCombo->setValue($selectedMaster);
                    $masterCombo->setChangeAction(new TAction([$this, 'onMasterChange']));
                    $masterCombo->addValidation('Tabela Mestre', new TRequiredValidator);

                    $detailOptions = [];
                    foreach ($allOptions as $relKey => $label) {
                        $parts = explode('|', $relKey);
                        if ($parts[0] === $selectedMaster) {
                            $detailOptions[$relKey] = $label;
                        }
                    }

                    $detailsCheck = new TCheckGroup('MD_DETAIL_RELATIONS');
                    $detailsCheck->addItems($detailOptions);
                    $detailsCheck->setLayout('vertical');
                    $savedDetails = TSysgenSession::getValue('MD_DETAIL_RELATIONS');
                    if (is_array($savedDetails)) {
                        $detailsCheck->setValue($savedDetails);
                    }

                    $versionEntry = new TEntry('MD_MIGRATION_VERSION');
                    $versionEntry->setValue(TSysgenSession::getValue('MD_MIGRATION_VERSION') ?: 'V003');

                    $this->form->addFields([new TLabel('Tabela Mestre (Pai): *')], [$masterCombo]);
                    $this->form->addFields([new TLabel('Tabelas Detalhe (Filhas — 1:N): *')], [$detailsCheck]);
                    $this->form->addFields([new TLabel('Versão da Migration Incremental:')], [$versionEntry]);

                    $btnNext = $this->form->addAction('Configurar Detalhes', new TAction([$this, 'onNext']), 'fas:chevron-circle-right');
                    $btnNext->addStyleClass('btn-primary');
                }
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

    public function onMasterChange($param)
    {
        TSession::setValue('MD_MASTER_TABLE', $param['MD_MASTER_TABLE'] ?? null);
        TSession::setValue('MD_DETAIL_RELATIONS', null);
        AdiantiCoreApplication::loadPage('GenMD01', 'onReload', ['MD_MASTER_TABLE' => $param['MD_MASTER_TABLE'] ?? null]);
    }

    public function onNext($param)
    {
        try {
            $data = $this->form->getData();
            $this->form->validate();

            if (empty($data->MD_DETAIL_RELATIONS) || !is_array($data->MD_DETAIL_RELATIONS)) {
                throw new Exception('Selecione ao menos uma tabela Detalhe (filha).');
            }

            TSession::setValue('MD_MASTER_TABLE', $data->MD_MASTER_TABLE);
            TSession::setValue('MD_DETAIL_RELATIONS', $data->MD_DETAIL_RELATIONS);
            TSession::setValue('MD_MIGRATION_VERSION', !empty($data->MD_MIGRATION_VERSION) ? $data->MD_MIGRATION_VERSION : 'V003');
            AdiantiCoreApplication::loadPage('GenMD02');
        } catch (Exception $e) {
            new TMessage('error', $e->getMessage());
        }
    }

    public function onReload($param = null)
    {
    }
}
