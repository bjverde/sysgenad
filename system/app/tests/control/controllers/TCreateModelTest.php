<?php
/**
 * SysGen - System Generator with Formdin Framework
 *
 * @author  Bjverde <bjverde@yahoo.com.br>
 * @license https://github.com/bjverde/sysgen/blob/master/LICENSE GPL-3.0
 */

use PHPUnit\Framework\TestCase;

class TCreateModelTest extends TestCase
{
    private $create;

    protected function setUp(): void
    {
        parent::setUp();
        TSysgenSession::setValue(TGeneratorHelper::GEN_SYSTEM_ACRONYM, 'test');
        $listColumnsProperties = [
            'COLUMN_NAME'  => ['id_produto', 'nm_produto', 'vl_preco'],
            'DATA_TYPE'    => ['int', 'varchar', 'decimal'],
            'FORMDIN_TYPE' => [
                TCreateFormGeneric::FORMDIN_TYPE_NUMBER,
                TCreateFormGeneric::FORMDIN_TYPE_TEXT,
                TCreateFormGeneric::FORMDIN_TYPE_NUMBER,
            ],
        ];
        $this->create = new TCreateModel('model', 'Produto', $listColumnsProperties);
    }

    protected function tearDown(): void
    {
        $this->create = null;
        parent::tearDown();
    }

    public function testConstructSetsFileNameAndColumns()
    {
        $this->assertSame('produto.class.php', $this->create->getFileName());
        $this->assertSame('id_produto', $this->create->getKeyColumnName());
        $this->assertSame(['nm_produto', 'vl_preco'], $this->create->getColumnsWithOutPkTable());
    }

    public function testShowGeneratesTRecordClass()
    {
        $output = $this->create->show(false);

        $this->assertStringContainsString('class produto extends TRecord', $output);
        $this->assertStringContainsString("const TABLENAME = 'produto';", $output);
        $this->assertStringContainsString("const PRIMARYKEY= 'ID_PRODUTO';", $output);
        $this->assertStringContainsString("parent::addAttribute('NM_PRODUTO');", $output);
        $this->assertStringContainsString("parent::addAttribute('VL_PRECO');", $output);
    }

    public function testHelperMethodsGetParamsAndRemoveUnderline()
    {
        $this->assertSame('?,?', $this->create->getParams());
        $this->assertSame('nmProduto', $this->create->removeUnderline('nm_produto'));
        $this->assertSame(TCreateFormGeneric::FORMDIN_TYPE_NUMBER, $this->create->getColumnPKeyPropertieFormDinType());
    }
}
