<?php
/**
 * SysGen - System Generator with Formdin Framework
 *
 * @author  Bjverde <bjverde@yahoo.com.br>
 * @license https://github.com/bjverde/sysgen/blob/master/LICENSE GPL-3.0
 */

use PHPUnit\Framework\TestCase;

class TCreateMasterDetailFormTest extends TestCase
{
    private $masterCols;
    private $detailCols;

    protected function setUp(): void
    {
        parent::setUp();
        TSysgenSession::setValue(TGeneratorHelper::GEN_SYSTEM_ACRONYM, 'test');
        TSysgenSession::setValue(TableInfo::TP_FORM_STYLE, TableInfo::TP_FORM_STYLE_FORMDIN);

        $this->masterCols = [
            'COLUMN_NAME'  => ['id', 'dt_venda', 'cliente_id', 'created_at'],
            'DATA_TYPE'    => ['int', 'date', 'int', 'datetime'],
            'FORMDIN_TYPE' => [
                TCreateFormGeneric::FORMDIN_TYPE_NUMBER,
                TCreateFormGeneric::FORMDIN_TYPE_DATE,
                TCreateFormGeneric::FORMDIN_TYPE_NUMBER,
                TCreateFormGeneric::FORMDIN_TYPE_DATETIME,
            ],
            'REQUIRED'              => ['true', 'true', 'true', 'false'],
            TableInfo::KEY_TYPE     => [TableInfo::KEY_TYPE_PK, null, TableInfo::KEY_TYPE_FK, null],
            'REFERENCED_TABLE_NAME' => [null, null, 'cliente', null],
        ];

        $this->detailCols = [
            'COLUMN_NAME' => ['id', 'venda_id', 'produto_id', 'quantidade', 'preco_unitario', 'created_at'],
            'DATA_TYPE'   => ['int', 'int', 'int', 'decimal', 'decimal', 'datetime'],
        ];
    }

    public function testShowDataGridModeGeneratesHiddenFieldsAndAtomicSave()
    {
        $gen = new TCreateMasterDetailForm('views', 'venda', $this->masterCols, 'venda_item', 'venda_id', $this->detailCols);
        $this->assertSame('VendaMasterDetailForm.php', $gen->getFileName());
        $this->assertSame('VendaItem', $gen->getDetailClassName());

        $output = $gen->show(false);
        $this->assertStringContainsString('class VendaMasterDetailForm extends TPage', $output);
        $this->assertStringContainsString('$this->detail_list->generateHiddenFields();', $output);
        $this->assertStringContainsString('TDataGrid::replaceRowById(\'detail_list\', $uniqid, $row);', $output);
        $this->assertStringContainsString('TDataGrid::removeRowById(\'detail_list\', $param[\'uniqid\']);', $output);
        $this->assertStringContainsString("VendaItem::where('venda_id', '=', \$master->{self::\$primaryKey})->delete();", $output);
        $this->assertStringContainsString('TTransaction::rollback();', $output);
        $this->assertStringNotContainsString("'created_at'", $output);
        $this->assertStringNotContainsString('?>', $output);
    }

    public function testShowFieldListModeGeneratesTFieldList()
    {
        $gen = new TCreateMasterDetailForm('views', 'venda', $this->masterCols, 'venda_item', 'venda_id', $this->detailCols);
        $gen->setMode(TCreateMasterDetailForm::MODE_FIELDLIST);

        $output = $gen->show(false);
        $this->assertStringContainsString('$this->detail_list = new TFieldList;', $output);
        $this->assertStringContainsString('$this->detail_list->addCloneAction();', $output);
        $this->assertStringContainsString('$items = $this->detail_list->getPostData();', $output);
        $this->assertStringNotContainsString('generateHiddenFields()', $output);
    }
}
