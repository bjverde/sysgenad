<?php
/**
 * SysGen - System Generator with Formdin Framework
 *
 * @author  Bjverde <bjverde@yahoo.com.br>
 * @license https://github.com/bjverde/sysgen/blob/master/LICENSE GPL-3.0
 */

use PHPUnit\Framework\TestCase;

class TCreatePermissionSqlTest extends TestCase
{
    private $create;

    protected function setUp(): void
    {
        parent::setUp();
        TSysgenSession::setValue(TGeneratorHelper::GEN_SYSTEM_ACRONYM, 'test');
        $this->create = new TCreatePermissionSql();
    }

    protected function tearDown(): void
    {
        $this->create = null;
        parent::tearDown();
    }

    public function testConstructSetsFileNameAndDefaultGroup()
    {
        $this->assertSame('permissions_sysgen.sql', $this->create->getFileName());
        $this->assertSame(1, $this->create->getGroupId());
    }

    public function testGetProgramsListByTableType()
    {
        $listTables = [
            'TABLE_NAME' => ['tipo_cliente', 'vw_resumo', 'sp_calculo'],
            'TABLE_TYPE' => [TableInfo::TB_TYPE_TABLE, TableInfo::TB_TYPE_VIEW, TableInfo::TB_TYPE_PROCEDURE],
        ];
        $this->create->setListTableNames($listTables);
        $programs = $this->create->getProgramsList();

        $this->assertCount(5, $programs);
        $this->assertSame('TipoClienteFormList', $programs[0]['controller']);
        $this->assertSame('TipoClienteForm', $programs[1]['controller']);
        $this->assertSame('VwResumoFormList', $programs[2]['controller']);
        $this->assertSame('SpCalculoForm', $programs[3]['controller']);
        $this->assertSame('WelcomeView', $programs[4]['controller']);
    }

    public function testShowGeneratesIdempotentPermissionSql()
    {
        $listTables = [
            'TABLE_NAME' => ['produto', 'vw_vendas'],
            'TABLE_TYPE' => [TableInfo::TB_TYPE_TABLE, TableInfo::TB_TYPE_VIEW],
        ];
        $this->create->setGroupId(2);
        $this->create->setListTableNames($listTables);
        $output = $this->create->show(false);

        $this->assertStringContainsString('INSERT INTO system_program (id, name, controller)', $output);
        $this->assertStringContainsString('COALESCE(MAX(id), 0) + 1 FROM (SELECT id FROM system_program) AS tmp', $output);
        $this->assertStringContainsString("'ProdutoFormList'", $output);
        $this->assertStringContainsString("'ProdutoForm'", $output);
        $this->assertStringContainsString("'VwVendasFormList'", $output);
        $this->assertStringNotContainsString("'VwVendasForm'", $output);
        $this->assertStringContainsString('INSERT INTO system_group_program (id, system_group_id, system_program_id)', $output);
        $this->assertStringContainsString('WHERE gp.system_group_id = 2', $output);
        $this->assertStringContainsString('INSERT INTO db_migrations (script_id, description, db_name, system_version, executed_at, status)', $output);
        $this->assertStringContainsString("SELECT 'V001',", $output);
        $this->assertStringContainsString("SELECT 1 FROM db_migrations WHERE script_id = 'V001'", $output);
    }
}
