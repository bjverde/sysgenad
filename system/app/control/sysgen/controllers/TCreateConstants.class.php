<?php
/**
 * SysGen - System Generator with Formdin Framework
 * Download Formdin Framework: https://github.com/bjverde/formDin
 *
 * @author  Bjverde <bjverde@yahoo.com.br>
 * @license https://github.com/bjverde/sysgen/blob/master/LICENSE GPL-3.0
 * @link    https://github.com/bjverde/sysgen
 *
 * PHP Version 8.0+
 */

class TCreateConstants extends TCreateFileContent
{
    public function __construct()
    {
        parent::__construct();
        $this->setFileName('application.php');
        $path = TGeneratorHelper::getPathNewSystem().DS.'app'.DS.'config';
        $this->setFilePath($path);
    }

    public function getThemeName()
    {
        $tpSystemTheme = TSysgenSession::getValue(TableInfo::TP_SYSTEM_THEME);

        if ($tpSystemTheme == TGeneratorHelper::THEME_THEME3) {
            return 'theme3';
        } elseif ($tpSystemTheme == TGeneratorHelper::THEME_THEME3V5) {
            return 'theme3_v5';
        } elseif ($tpSystemTheme == TGeneratorHelper::THEME_THEME4) {
            return 'theme4';
        } elseif ($tpSystemTheme == TGeneratorHelper::THEME_THEME4V5) {
            return 'theme4_v5';
        } elseif ($tpSystemTheme == TGeneratorHelper::THEME_ADMIBS5_V8) {
            return 'adminbs5_v8';
        }
        return 'theme_formdinv';
    }

    public function generateSeed()
    {
        return bin2hex(random_bytes(16));
    }

    public function addTheme($qtdTab)
    {
        $prefix = is_string($qtdTab) ? $qtdTab : '';
        $this->addLine($prefix."'theme' => '".$this->getThemeName()."',");
    }

    public function addGeneral($systemAcronym)
    {
        $systemName = (string) TSysgenSession::getValue('GEN_SYSTEM_NAME');
        $safeTitle = addslashes($systemName !== '' ? $systemName : $systemAcronym);
        $this->addLine(ESP."'general' => [");
        $this->addLine(ESP.ESP."'timezone' => 'America/Sao_Paulo',");
        $this->addLine(ESP.ESP."'language' => 'pt',");
        $this->addLine(ESP.ESP."'application' => '".$systemAcronym."',");
        $this->addLine(ESP.ESP."'title' => '".$safeTitle."',");
        $this->addTheme(ESP.ESP);
        $this->addLine(ESP.ESP."'seed' => '".$this->generateSeed()."',");
        $this->addLine(ESP.ESP."'debug' => '1',");
        $this->addLine(ESP.ESP."'strict_request' => '0',");
        if (TCreateConfigDataBase::isAuditLogsEnabled()) {
            $this->addLine(ESP.ESP."'request_log' => '1',");
            $this->addLine(ESP.ESP."'request_log_service' => 'SystemRequestLogService',");
            $this->addLine(ESP.ESP."'request_log_types' => 'cli,web,rest',");
        } else {
            $this->addLine(ESP.ESP."// 'request_log' => '1', // Opcional (adianti-log): exige app/config/log.php");
        }
        $this->addLine(ESP."],");
    }

    public function addPermission()
    {
        $this->addLine(ESP."'permission' => [");
        $this->addLine(ESP.ESP."// 'public_classes' => ['PublicView', 'WelcomeView'], // Opcional (adianti-permission)");
        $this->addLine(ESP."],");
    }

    public function addSystem($systemAcronym)
    {
        $systemName = addslashes((string) TSysgenSession::getValue('GEN_SYSTEM_NAME'));
        $systemVersion = (string) TSysgenSession::getValue('GEN_SYSTEM_VERSION');

        $this->addLine(ESP."'system' => [");
        $this->addLine(ESP.ESP."'formdin_min_version' => '".FormDinHelper::version()."',");
        $this->addLine(ESP.ESP."'adianti_min_version' => '".FormDinHelper::getAdiantiFrameWorkVersion()."',");
        $this->addLine(ESP.ESP."'version' => '".$systemVersion."',");
        $this->addLine(ESP.ESP."'system_name' => '".$systemName."',");
        $this->addLine(ESP.ESP."'system_name_sub' => 'Subtítulo do sistema',");
        $this->addLine(ESP.ESP."'login' => 'login',");
        $this->addLine(ESP.ESP."'logo-lg' => '".$systemAcronym."',");
        $this->addLine(ESP.ESP."'logo-mini' => '/images/icon.png',");
        $this->addLine(ESP.ESP."'logo-link-class' => 'index.php?class=WelcomeView',");
        $this->addLine(ESP.ESP."'login-link' => 'https://localhost/".$systemAcronym."',");
        $this->addLine(ESP."],");
    }

    //--------------------------------------------------------------------------------------
    public function show($print = false)
    {
        $systemAcronym = TGeneratorHelper::getGenSystemAcronym();
        $this->setLinesArrayBranco();
        $this->addLine('<?php');
        $this->addSysGenHeaderNote();
        $this->addLine('return [');
        $this->addGeneral($systemAcronym);
        $this->addPermission();
        $this->addSystem($systemAcronym);
        $this->addLine('];');
        if ($print) {
            echo $this->getLinesString();
        } else {
            return $this->getLinesString();
        }
    }
}
