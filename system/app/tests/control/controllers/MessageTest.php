<?php
/**
 * SysGen - System Generator with Formdin Framework
 *
 * @author  Bjverde <bjverde@yahoo.com.br>
 * @license https://github.com/bjverde/sysgen/blob/master/LICENSE GPL-3.0
 */

use PHPUnit\Framework\TestCase;

class MessageTest extends TestCase
{
    public function testKeyMessageConstantsAreDefinedAndNonEmpty()
    {
        $this->assertNotEmpty(Message::GEN00_TITLE);
        $this->assertNotEmpty(Message::GEN01_TITLE);
        $this->assertNotEmpty(Message::GEN02_TITLE);
        $this->assertNotEmpty(Message::GEN03_TITLE);
        $this->assertNotEmpty(Message::GEN04_TITLE);
        $this->assertSame('dd/mm/yyyy', Message::MASK_DT_BR);
        $this->assertSame('yyyy-mm-dd', Message::MASK_DT_ISO);
    }
}
