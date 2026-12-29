<?php
/**
 * SysGen - Wizard Dedicado de Mestre-Detalhe — Passo 2
 * Configura padrão (DataGrid vs TFieldList), colunas visíveis e cálculos/totais por detalhe.
 *
 * @codeCoverageIgnore
 */
class GenMD02 extends TPage
{
    protected $form;

    public function __construct($param = null)
    {
        parent::__construct();

        try {
            TPage::include_css('app/resources/sysgen.css');
            $pagestep = GenStepHelper::getMasterDetailStepPage(GenStepHelper::MD_STEP02);

            $masterTable = TSysgenSession::getValue('MD_MASTER_TABLE');
            $relations   = TSysgenSession::getValue('MD_DETAIL_RELATIONS');

            $this->form = new BootstrapFormBuilder('form_GenMD02');
            $this->form->setFormTitle('Wizard Mestre-Detalhe — Passo 2: Padrão e Cálculos ('.TGeneratorHelper::toPascalCase((string) $masterTable).')');
            $this->form->setFieldSizes('100%');

            if (empty($masterTable) || empty($relations) || !is_array($relations)) {
                $this->form->addContent([new TAlert('warning', 'Selecione primeiro a tabela Mestre e os Detalhes no Passo 1.')]);
                $this->form->addActionLink('Voltar ao Passo 1', new TAction(['GenMD01', 'onReload']), 'fas:chevron-circle-left');
            } else {
                $masterCols = TGeneratorHelper::loadFieldsTablesSelectedWithFormDin($masterTable, TableInfo::TB_TYPE_TABLE, null);
                $masterColList = [];
                foreach ($masterCols['COLUMN_NAME'] ?? [] as $c) {
                    $masterColList[$c] = $c;
                }

                $modes = [
                    TCreateMasterDetailForm::MODE_DATAGRID  => 'Padrão A: DataGrid + HiddenFields',
                    TCreateMasterDetailForm::MODE_FIELDLIST => 'Padrão B: TFieldList (Inline)',
                ];

                foreach ($relations as $idx => $relKey) {
                    $parts = explode('|', (string) $relKey);
                    if (count($parts) !== 3) {
                        continue;
                    }
                    list($mTbl, $dTbl, $fkCol) = $parts;
                    $detailCols = TGeneratorHelper::loadFieldsTablesSelectedWithFormDin($dTbl, TableInfo::TB_TYPE_TABLE, null);
                    $editableCols = [];
                    $pk = $detailCols['COLUMN_NAME'][0] ?? 'id';
                    foreach ($detailCols['COLUMN_NAME'] ?? [] as $c) {
                        if (strtolower($c) === strtolower($pk) || strtolower($c) === strtolower($fkCol) || TCreateFormGeneric::isAutoAuditColumn($c)) {
                            continue;
                        }
                        $editableCols[$c] = $c;
                    }

                    $this->form->addContent([new TFormSeparator('Detalhe: '.TGeneratorHelper::toPascalCase($dTbl).' (FK: '.$fkCol.')')]);

                    $modeField = new TRadioGroup('md_mode_'.$idx);
                    $modeField->addItems($modes);
                    $modeField->setLayout('horizontal');
                    $modeField->setValue(TCreateMasterDetailForm::MODE_DATAGRID);

                    $visField = new TCheckGroup('md_cols_'.$idx);
                    $visField->addItems($editableCols);
                    $visField->setLayout('horizontal');
                    $visField->setValue(array_keys($editableCols));

                    $qtyField = new TCombo('md_qty_'.$idx);
                    $qtyField->addItems($editableCols);

                    $priceField = new TCombo('md_price_'.$idx);
                    $priceField->addItems($editableCols);

                    $totalField = new TCombo('md_total_'.$idx);
                    $totalField->addItems($masterColList);

                    $chgField = new TCombo('md_change_'.$idx);
                    $chgField->addItems($editableCols);

                    $this->form->addFields([new TLabel('Padrão do Detalhe:')], [$modeField]);
                    $this->form->addFields([new TLabel('Colunas Visíveis:')], [$visField]);
                    $this->form->addFields(
                        [new TLabel('Coluna Qtd (opcional):')], [$qtyField],
                        [new TLabel('Coluna Preço Unit. (opcional):')], [$priceField]
                    );
                    $this->form->addFields(
                        [new TLabel('Coluna Total no Mestre (opcional):')], [$totalField],
                        [new TLabel('Coluna setChangeAction (opcional):')], [$chgField]
                    );
                }

                $this->form->addActionLink('Voltar', new TAction(['GenMD01', 'onReload']), 'fas:chevron-circle-left');
                $btnGen = $this->form->addAction('Gerar Mestre-Detalhe', new TAction([$this, 'onGenerate']), 'fas:cogs');
                $btnGen->addStyleClass('btn-success');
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

    public function onGenerate($param)
    {
        try {
            $relations = TSysgenSession::getValue('MD_DETAIL_RELATIONS') ?: [];
            $detailOptions = [];
            foreach ($relations as $idx => $relKey) {
                $detailOptions[$idx] = [
                    'mode'                 => $param['md_mode_'.$idx] ?? TCreateMasterDetailForm::MODE_DATAGRID,
                    'visible_columns'      => $param['md_cols_'.$idx] ?? [],
                    'qty_column'           => $param['md_qty_'.$idx] ?? null,
                    'price_column'         => $param['md_price_'.$idx] ?? null,
                    'total_column'         => $param['md_total_'.$idx] ?? null,
                    'change_action_column' => $param['md_change_'.$idx] ?? null,
                ];
            }
            TSession::setValue('MD_DETAIL_OPTIONS', $detailOptions);
            AdiantiCoreApplication::loadPage('GenMD03');
        } catch (Exception $e) {
            new TMessage('error', $e->getMessage());
        }
    }

    public function onReload($param = null)
    {
    }
}
