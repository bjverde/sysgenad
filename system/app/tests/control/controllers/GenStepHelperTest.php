<?php
/**
 * SysGen - System Generator with Formdin Framework
 *
 * @author  Bjverde <bjverde@yahoo.com.br>
 * @license https://github.com/bjverde/sysgen/blob/master/LICENSE GPL-3.0
 */

use PHPUnit\Framework\TestCase;

class GenStepHelperTest extends TestCase
{
    public function testGetStepPageReturnsTPageStep()
    {
        $step = GenStepHelper::getStepPage(GenStepHelper::STEP01);
        $this->assertInstanceOf(TPageStep::class, $step);
    }
}
