<?php
/**
 * SysGen - System Generator with Formdin Framework
 *
 * @author  Bjverde <bjverde@yahoo.com.br>
 * @license https://github.com/bjverde/sysgen/blob/master/LICENSE GPL-3.0
 */

use PHPUnit\Framework\TestCase;

class CreateControllersTest extends TestCase
{
    private $create;

    protected function setUp(): void
    {
        parent::setUp();
        TSysgenSession::setValue(TGeneratorHelper::GEN_SYSTEM_ACRONYM, 'test');
        $this->create = new CreateControllers('pessoa');
        $this->create->setFilePath('controllers');
        $listColumnsProperties = [
            'COLUMN_NAME' => ['id_pessoa', 'nm_pessoa'],
            'DATA_TYPE'   => ['int', 'varchar'],
        ];
        $this->create->setListColumnsProperties($listColumnsProperties);
        $this->create->setListColunnsName($listColumnsProperties['COLUMN_NAME']);
    }

    protected function tearDown(): void
    {
        $this->create = null;
        parent::tearDown();
    }

    public function testConstructSetsFileName()
    {
        $this->assertSame('PessoaController.class.php', $this->create->getFileName());
    }

    public function testSetListColunnsNameThrowsWhenNotArray()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->create->setListColunnsName('not_an_array');
    }

    public function testShowForTableContainsCrudMethodsAndNullableCriteria()
    {
        $this->create->setTableType(TableInfo::TB_TYPE_TABLE);
        $this->create->setWithSqlPagination(FormDinHelper::GRID_SQL_PAGINATION);

        $output = $this->create->show(false);

        $this->assertStringContainsString('class PessoaController', $output);
        $this->assertStringContainsString('public function selectById( $id )', $output);
        $this->assertStringContainsString('public function selectAllPagination(', $output);
        $this->assertStringContainsString('public function selectByTCriteria( ?TCriteria $criteria = null)', $output);
        $this->assertStringContainsString('public function selectByTCriteriaCount( ?TCriteria $criteria = null)', $output);
        $this->assertStringContainsString('public function save( PessoaVO $objVo )', $output);
        $this->assertStringContainsString('public function delete( $id )', $output);
    }

    public function testShowForViewOmitsSaveAndDelete()
    {
        $this->create->setTableType(TableInfo::TB_TYPE_VIEW);
        $this->create->setWithSqlPagination(FormDinHelper::GRID_SCREEN_PAGINATION);

        $output = $this->create->show(false);

        $this->assertStringContainsString('public function selectAll(', $output);
        $this->assertStringNotContainsString('public function selectAllPagination(', $output);
        $this->assertStringNotContainsString('public function save(', $output);
        $this->assertStringNotContainsString('public function delete(', $output);
    }

    public function testShowForProcedureContainsExecProcedure()
    {
        $this->create->setTableType(TableInfo::TB_TYPE_PROCEDURE);

        $output = $this->create->show(false);

        $this->assertStringContainsString('public function execProcedure( PessoaVO $objVo )', $output);
        $this->assertStringNotContainsString('public function selectById(', $output);
    }
}
