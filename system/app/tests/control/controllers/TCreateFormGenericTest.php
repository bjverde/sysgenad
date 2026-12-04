<?php
/**
 * SysGen - System Generator with Formdin Framework
 *
 * @author  Bjverde <bjverde@yahoo.com.br>
 * @license https://github.com/bjverde/sysgen/blob/master/LICENSE GPL-3.0
 */

use PHPUnit\Framework\TestCase;

class TCreateFormGenericTest extends TestCase
{
    private $create;

    protected function setUp(): void
    {
        parent::setUp();
        $listColumnsProperties = [
            'COLUMN_NAME' => ['id_teste', 'nm_teste', 'dt_teste'],
            'DATA_TYPE'   => ['int', 'varchar', 'date'],
        ];
        $this->create = new TCreateFormGeneric('modulos', 'Teste', $listColumnsProperties);
    }

    protected function tearDown(): void
    {
        $this->create = null;
        parent::tearDown();
    }

    public function testPrimaryKeyAndTableRefGetters()
    {
        $this->assertSame('ID_TESTE', $this->create->getPrimaryKeyTable());
        $this->assertSame('teste', $this->create->getTableRef());
        $this->assertSame('Teste', $this->create->getTableRefClass());
        $this->assertSame('TesteForm', $this->create->getTableRefClassForm());
        $this->assertSame('form_TesteForm', $this->create->getFormId());
        $this->assertSame('TesteForm.class.php', $this->create->getFormFileName());
        $this->assertSame('TipoCliente', $this->create->getTableRefCC('tipo_cliente'));
    }

    public function testGridTypeAndDateFormatsDefaults()
    {
        $this->create->setGridType(null);
        $this->assertSame(FormDinHelper::GRID_SIMPLE, $this->create->getGridType());

        $this->create->setGridTypeFormList(null);
        $this->assertSame(TableInfo::TP_GRID_FROM_LIST_AD, $this->create->getGridTypeFormList());

        $this->assertSame(Message::MASK_DT_BR, $this->create->getDtView());
        $this->assertSame(Message::MASK_DT_ISO, $this->create->getDtDb());
    }

    public function testConvertDataType2FormDinTypeWithNull()
    {
        $this->assertSame(TCreateFormGeneric::FORMDIN_TYPE_TEXT, TCreateFormGeneric::convertDataType2FormDinType(null));
        $this->assertSame(TCreateFormGeneric::FORMDIN_TYPE_NUMBER, TCreateFormGeneric::convertDataType2FormDinType('integer'));
    }

    public function testAddMethodOnClear()
    {
        $this->create->addMethod_onClear(ESP);
        $output = $this->create->getLinesString();
        $this->assertStringContainsString('public function onClear()', $output);
        $this->assertStringContainsString('$this->clearFilters();', $output);
    }

    public function testIsAutoAuditColumnAndFormStyleHelpers()
    {
        $this->assertTrue(TCreateFormGeneric::isAutoAuditColumn('created_at'));
        $this->assertTrue(TCreateFormGeneric::isAutoAuditColumn('UPDATED_BY'));
        $this->assertTrue(TCreateFormGeneric::isAutoAuditColumn('system_unit_id'));
        $this->assertFalse(TCreateFormGeneric::isAutoAuditColumn('nm_teste'));

        $this->assertSame(TableInfo::TP_FORM_STYLE_FORMDIN, $this->create->getFormStyle());
        $this->assertFalse($this->create->isAdiantiFormStyle());

        $this->create->setFormStyle(TableInfo::TP_FORM_STYLE_ADIANTI);
        $this->assertTrue($this->create->isAdiantiFormStyle());
    }
}
