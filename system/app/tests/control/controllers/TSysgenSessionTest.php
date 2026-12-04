<?php
/**
 * SysGen - System Generator with Formdin Framework
 *
 * @author  Bjverde <bjverde@yahoo.com.br>
 * @license https://github.com/bjverde/sysgen/blob/master/LICENSE GPL-3.0
 */

use PHPUnit\Framework\TestCase;

class TSysgenSessionTest extends TestCase
{
    public function testGetTpSysgenReturnsAdianti()
    {
        $this->assertSame(TSysgenSession::TP_SYSGEN_ADIANTI, TSysgenSession::getTpSysgen());
    }

    public function testSetAndGetValue()
    {
        TSysgenSession::setValue('UNIT_TEST_KEY', 'valor_teste');
        $this->assertSame('valor_teste', TSysgenSession::getValue('UNIT_TEST_KEY'));

        TSysgenSession::setValue('UNIT_TEST_KEY', null);
        $this->assertNull(TSysgenSession::getValue('UNIT_TEST_KEY'));
    }
}
