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

    public function testGetMasterDetailStepPageReturnsTPageStep()
    {
        $step = GenStepHelper::getMasterDetailStepPage(GenStepHelper::MD_STEP02);
        $this->assertInstanceOf(TPageStep::class, $step);
    }
}
