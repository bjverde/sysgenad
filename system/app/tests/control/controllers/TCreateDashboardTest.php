<?php
/**
 * SysGen - System Generator with Formdin Framework
 *
 * @author  Bjverde <bjverde@yahoo.com.br>
 * @license https://github.com/bjverde/sysgen/blob/master/LICENSE GPL-3.0
 */

use PHPUnit\Framework\TestCase;

class TCreateDashboardTest extends TestCase
{
    private $create;

    protected function setUp(): void
    {
        parent::setUp();
        TSysgenSession::setValue(TGeneratorHelper::GEN_SYSTEM_ACRONYM, 'test');
        TSysgenSession::setValue('GEN_SYSTEM_NAME', 'Sistema Gestão');
        TSysgenSession::setValue('GEN_SYSTEM_VERSION', '2.1.0');
        TSysgenSession::setValue('EASYLABEL', 'N');
        $this->create = new TCreateDashboard();
    }

    protected function tearDown(): void
    {
        $this->create = null;
        parent::tearDown();
    }

    public function testConstructSetsWelcomeViewDefaultAndCustomClassName()
    {
        $this->assertSame('WelcomeView', $this->create->getClassName());
        $this->assertSame('WelcomeView.php', $this->create->getFileName());

        $custom = new TCreateDashboard('DashboardView');
        $this->assertSame('DashboardView', $custom->getClassName());
        $this->assertSame('DashboardView.php', $custom->getFileName());
    }

    public function testShowGeneratesCardsWithModelCountAndRespectsMaxCards()
    {
        $listTables = [
            'TABLE_NAME' => ['produto', 'cliente', 'pedido', 'vw_resumo', 'sp_calc'],
            'TABLE_TYPE' => [
                TableInfo::TB_TYPE_TABLE,
                TableInfo::TB_TYPE_TABLE,
                TableInfo::TB_TYPE_TABLE,
                TableInfo::TB_TYPE_VIEW,
                TableInfo::TB_TYPE_PROCEDURE,
            ],
        ];
        $this->create->setListTableNames($listTables);
        $this->create->setMaxCards(2);

        $entities = $this->create->getDashboardEntities();
        $this->assertCount(2, $entities);

        $output = $this->create->show(false);
        $this->assertStringContainsString('class WelcomeView extends TPage', $output);
        $this->assertStringContainsString('Sistema Gestão <small class="text-muted">v2.1.0</small>', $output);
        $this->assertStringContainsString('TTransaction::openFake(self::$database);', $output);
        $this->assertStringContainsString('$count_produto = Produto::count();', $output);
        $this->assertStringContainsString('$count_cliente = Cliente::count();', $output);
        $this->assertStringContainsString("'ProdutoFormList'", $output);
        $this->assertStringContainsString("'ClienteFormList'", $output);
        $this->assertStringNotContainsString('Pedido::count()', $output);
        $this->assertStringNotContainsString('VwResumo::count()', $output);
        $this->assertStringContainsString('TTransaction::rollback();', $output);
        $this->assertStringNotContainsString('?>', $output);
    }
}
