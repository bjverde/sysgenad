<?php
/**
 * SysGen - System Generator with Formdin Framework
 *
 * @author  Bjverde <bjverde@yahoo.com.br>
 * @license https://github.com/bjverde/sysgen/blob/master/LICENSE GPL-3.0
 */

use PHPUnit\Framework\TestCase;

class TCreateConstantsTest extends TestCase
{
    private $create;

    protected function setUp(): void
    {
        TSysgenSession::setValue(TableInfo::TP_SYSTEM_THEME, TGeneratorHelper::THEME_ADMIBS5_V8);
        TSysgenSession::setValue(TGeneratorHelper::GEN_SYSTEM_ACRONYM, 'test');
        TSysgenSession::setValue('GEN_SYSTEM_VERSION', '1.2.3');
        TSysgenSession::setValue('GEN_SYSTEM_NAME', 'Mock Test');

        parent::setUp();
        $this->create = new TCreateConstants();
    }

    protected function tearDown(): void
    {
        $this->create = null;
        parent::tearDown();
    }

    public function testConstructSetsApplicationPhpFileName()
    {
        $this->assertSame('application.php', $this->create->getFileName());
    }

    public function testAddTheme()
    {
        $this->create->addTheme(ESP.ESP);
        $result = $this->create->getLinesArray();

        $this->assertCount(1, $result);
        $this->assertSame(ESP.ESP."'theme' => 'adminbs5_v8',".EOL, $result[0]);
    }

    public function testGenerateSeedReturns32HexChars()
    {
        $seed = $this->create->generateSeed();
        $this->assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $seed);
    }

    public function testShowGeneratesValidAdianti8ApplicationPhp()
    {
        $output = $this->create->show(false);

        $this->assertStringContainsString("<?php", $output);
        $this->assertStringContainsString("'general' => [", $output);
        $this->assertStringContainsString("'timezone' => 'America/Sao_Paulo',", $output);
        $this->assertStringContainsString("'application' => 'test',", $output);
        $this->assertStringContainsString("'theme' => 'adminbs5_v8',", $output);
        $this->assertMatchesRegularExpression("/'seed' => '[a-f0-9]{32}',/", $output);
        $this->assertStringContainsString("// 'request_log' => '1',", $output);
        $this->assertStringContainsString("'permission' => [", $output);
        $this->assertStringContainsString("// 'public_classes' =>", $output);
        $this->assertStringContainsString("'system' => [", $output);
        $this->assertStringContainsString("'version' => '1.2.3',", $output);
        $this->assertStringContainsString("'system_name' => 'Mock Test',", $output);
        $this->assertStringContainsString("'logo-link-class' => 'index.php?class=WelcomeView',", $output);
        $this->assertStringNotContainsString('Gen00', $output);
    }

    public function testGetThemeNameAllThemes()
    {
        $map = [
            TGeneratorHelper::THEME_THEME3     => 'theme3',
            TGeneratorHelper::THEME_THEME3V5   => 'theme3_v5',
            TGeneratorHelper::THEME_THEME4     => 'theme4',
            TGeneratorHelper::THEME_THEME4V5   => 'theme4_v5',
            TGeneratorHelper::THEME_ADMIBS5_V8 => 'adminbs5_v8',
            'unknown'                          => 'theme_formdinv',
        ];
        foreach ($map as $sessionTheme => $expected) {
            TSysgenSession::setValue(TableInfo::TP_SYSTEM_THEME, $sessionTheme);
            $this->assertSame($expected, $this->create->getThemeName());
        }
    }

    public function testShowEnablesRequestLogWhenAuditLogsFlagIsYes()
    {
        TSysgenSession::setValue(TableInfo::GEN_ENABLE_AUDIT_LOGS, 'Y');
        try {
            $output = $this->create->show(false);
            $this->assertStringContainsString("'request_log' => '1',", $output);
            $this->assertStringContainsString("'request_log_service' => 'SystemRequestLogService',", $output);
            $this->assertStringContainsString("'request_log_types' => 'cli,web,rest',", $output);
            $this->assertStringNotContainsString("// 'request_log'", $output);
        } finally {
            TSysgenSession::setValue(TableInfo::GEN_ENABLE_AUDIT_LOGS, 'N');
        }
    }
}
