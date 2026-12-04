<?php
/**
 * SysGen - System Generator with Formdin Framework
 *
 * @author  Bjverde <bjverde@yahoo.com.br>
 * @license https://github.com/bjverde/sysgen/blob/master/LICENSE GPL-3.0
 */

use PHPUnit\Framework\TestCase;

class TCopyFilesHelperTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        TSysgenSession::setValue(TableInfo::TP_SYSTEM, null);
    }

    public function testSystemSkeletonToNewSystemThrowsWhenTpSystemEmpty()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(Message::ERRO_EMPTY_TP_SYSTEM);
        TCopyFilesHelper::systemSkeletonToNewSystem();
    }
}
