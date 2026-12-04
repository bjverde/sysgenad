<?php
/**
 * SysGen - System Generator with Formdin Framework
 *
 * @author  Bjverde <bjverde@yahoo.com.br>
 * @license https://github.com/bjverde/sysgen/blob/master/LICENSE GPL-3.0
 */

use PHPUnit\Framework\TestCase;

class TCreateFormListTest extends TestCase
{
    private $create;

    protected function setUp(): void
    {
        parent::setUp();
        TSysgenSession::setValue(TGeneratorHelper::GEN_SYSTEM_ACRONYM, 'test');
        TSysgenSession::setValue('EASYLABEL', 'N');
        $listColumnsProperties = [
            'COLUMN_NAME'  => ['id_item', 'nm_item', 'dt_criacao'],
            'DATA_TYPE'    => ['int', 'varchar', 'date'],
            'FORMDIN_TYPE' => [
                TCreateFormGeneric::FORMDIN_TYPE_NUMBER,
                TCreateFormGeneric::FORMDIN_TYPE_TEXT,
                TCreateFormGeneric::FORMDIN_TYPE_DATE,
            ],
            'CHAR_MAX'     => [null, 50, null],
            'REQUIRED'     => ['true', 'true', 'false'],
        ];
        $this->create = new TCreateFormList('views', 'Item', $listColumnsProperties);
        $this->create->setTableType(TableInfo::TB_TYPE_TABLE);
    }

    protected function tearDown(): void
    {
        $this->create = null;
        parent::tearDown();
    }

    public function testConstructSetsFormListFileNameAndClass()
    {
        $this->assertSame('ItemFormList.class.php', $this->create->getFileName());
        $this->assertSame('ItemFormList', $this->create->getTableRefClassForm());
    }

    public function testGetSqlOperatorsByType()
    {
        $this->assertSame('like', $this->create->getSqlOperatorsByType(TCreateFormGeneric::FORMDIN_TYPE_TEXT));
        $this->assertSame('=', $this->create->getSqlOperatorsByType(TCreateFormGeneric::FORMDIN_TYPE_NUMBER));
        $this->assertSame('=', $this->create->getSqlOperatorsByType(TCreateFormGeneric::FORMDIN_TYPE_DATE));
        $this->assertSame('=', $this->create->getSqlOperatorsByType(TCreateFormGeneric::FORMDIN_TYPE_DATETIME));
    }

    public function testShowGeneratesFormListClass()
    {
        $output = $this->create->show(false);

        $this->assertStringContainsString('class ItemFormList extends TPage', $output);
        $this->assertStringContainsString("\$this->setActiveRecord('Item');", $output);
        $this->assertStringContainsString("['ItemForm','onReload']", $output);
        $this->assertStringContainsString('use Adianti\Base\AdiantiStandardFormTrait;', $output);
        $this->assertStringContainsString('use Adianti\Base\AdiantiStandardListTrait;', $output);
        $this->assertStringContainsString('$grid = new TFormDinGrid($this,\'gd\',\'Data Grid\');', $output);
        $this->assertStringContainsString('$grid->addColumnFormatDate(\'DT_CRIACAO\'', $output);
    }
}
