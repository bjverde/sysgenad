<?php
/**
 * SysGen - System Generator with Formdin Framework
 *
 * @author  Bjverde <bjverde@yahoo.com.br>
 * @license https://github.com/bjverde/sysgen/blob/master/LICENSE GPL-3.0
 */

use PHPUnit\Framework\TestCase;

class TCreatePermissionMigrationTest extends TestCase
{
    private $create;

    protected function setUp(): void
    {
        parent::setUp();
        TSysgenSession::setValue(TGeneratorHelper::GEN_SYSTEM_ACRONYM, 'test');
        TSysgenSession::setValue('GEN_SYSTEM_VERSION', '1.2.3');
        $this->create = new TCreatePermissionMigration();
    }

    protected function tearDown(): void
    {
        $this->create = null;
        parent::tearDown();
    }

    public function testConstructSetsDefaultClassAndFileName()
    {
        $this->assertSame('V001CreateSysGenPermissions', $this->create->getClassName());
        $this->assertSame('V001CreateSysGenPermissions.php', $this->create->getFileName());
        $this->assertSame('V001', $this->create->getMigrationVersion());
    }

    public function testSetMigrationVersionUpdatesClassAndFileName()
    {
        $this->create->setMigrationVersion('V005');
        $this->assertSame('V005CreateSysGenPermissions', $this->create->getClassName());
        $this->assertSame('V005CreateSysGenPermissions.php', $this->create->getFileName());
    }

    public function testShowGeneratesValidFormDinMigrationWithUpAndDown()
    {
        $listTables = [
            'TABLE_NAME' => ['tipo_cliente', 'vw_resumo'],
            'TABLE_TYPE' => [TableInfo::TB_TYPE_TABLE, TableInfo::TB_TYPE_VIEW],
        ];
        $this->create->setListTableNames($listTables);
        $output = $this->create->show(false);

        $this->assertStringContainsString('class V001CreateSysGenPermissions extends FormDinMigration', $output);
        $this->assertStringContainsString("return 'V001';", $output);
        $this->assertStringContainsString("return 'permission';", $output);
        $this->assertStringContainsString("return '1.2.3';", $output);
        $this->assertStringContainsString("['controller' => 'TipoClienteFormList', 'name' => 'Listagem de TipoCliente'],", $output);
        $this->assertStringContainsString("['controller' => 'TipoClienteForm', 'name' => 'Cadastro de TipoCliente'],", $output);
        $this->assertStringContainsString("['controller' => 'VwResumoFormList', 'name' => 'Consulta de VwResumo'],", $output);
        $this->assertStringContainsString('public function up(): void', $output);
        $this->assertStringContainsString("'{\$name}',", $output);
        $this->assertStringContainsString("'{\$controller}'", $output);
        $this->assertStringContainsString('public function down(): void', $output);

        // Verifica ordem segura de rollback no down()
        $posMethodRole = strpos($output, 'DELETE FROM system_program_method_role');
        $posUserProg   = strpos($output, 'DELETE FROM system_user_program');
        $posGroupProg  = strpos($output, 'DELETE FROM system_group_program');
        $posProg       = strpos($output, 'DELETE FROM system_program WHERE');
        $this->assertNotFalse($posMethodRole);
        $this->assertGreaterThan($posMethodRole, $posUserProg);
        $this->assertGreaterThan($posUserProg, $posGroupProg);
        $this->assertGreaterThan($posGroupProg, $posProg);
        $this->assertStringNotContainsString('?>', $output);
    }
}
