<?php
/**
 * SysGen - System Generator with Formdin Framework
 * Download Formdin Framework: https://github.com/bjverde/formDin
 *
 * @author  Bjverde <bjverde@yahoo.com.br>
 * @license https://github.com/bjverde/sysgen/blob/master/LICENSE GPL-3.0
 * @link    https://github.com/bjverde/sysgen
 *
 * PHP Version 7.1
 */
class GenStepHelper
{
    const STEP00 = 'Welcome';
    const STEP01 = 'Config DataBase';
    const STEP02 = 'Select Tables';
    const STEP03 = 'Config Fields and Log';
    const STEP04 = 'Result';

    const MD_STEP01 = '1. Mestre e Detalhes';
    const MD_STEP02 = '2. Padrão e Cálculos';
    const MD_STEP03 = '3. Código e Migration';

    public static function getStepPage($stepPage)
    {
        $pagestep = new TPageStep;
        $pagestep->addItem(self::STEP00);
        $pagestep->addItem(self::STEP01);
        $pagestep->addItem(self::STEP02);
        $pagestep->addItem(self::STEP03);
        $pagestep->addItem(self::STEP04);
        $pagestep->select($stepPage);
        return $pagestep;
    }

    public static function getMasterDetailStepPage($stepPage)
    {
        $pagestep = new TPageStep;
        $pagestep->addItem(self::MD_STEP01);
        $pagestep->addItem(self::MD_STEP02);
        $pagestep->addItem(self::MD_STEP03);
        $pagestep->select($stepPage);
        return $pagestep;
    }

}