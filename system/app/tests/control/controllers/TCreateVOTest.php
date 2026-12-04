<?php
/**
 * SysGen - System Generator with Formdin Framework
 *
 * @author  Bjverde <bjverde@yahoo.com.br>
 * @license https://github.com/bjverde/sysgen/blob/master/LICENSE GPL-3.0
 */

use PHPUnit\Framework\TestCase;

class TCreateVOTest extends TestCase
{
    private $create;

    protected function setUp(): void
    {
        parent::setUp();
        TSysgenSession::setValue(TGeneratorHelper::GEN_SYSTEM_ACRONYM, 'test');
        $listColumnsProperties = [
            'COLUMN_NAME' => ['id_cliente', 'nm_cliente', 'nr_cpf', 'data_cadastro'],
        ];
        $this->create = new TCreateVO('dao', 'Cliente', $listColumnsProperties, TFormDinPdoConnection::DBMS_POSTGRES);
    }

    protected function tearDown(): void
    {
        $this->create = null;
        parent::tearDown();
    }

    public function testConstructSetsFileNameAndPostgresCharParam()
    {
        $this->assertSame('ClienteVO.class.php', $this->create->getFileName());
        $this->assertSame('$1', $this->create->getCharParam());
    }

    public function testShowGeneratesVOClassWithSafePregReplace()
    {
        $output = $this->create->show(false);

        $this->assertStringContainsString('class ClienteVO', $output);
        $this->assertStringContainsString('public function setNr_cpf( $strNewValue = null )', $output);
        $this->assertStringContainsString("preg_replace('/[^0-9]/','',(string)\$strNewValue)", $output);
        $this->assertStringContainsString('public function getData_cadastro()', $output);
    }
}
