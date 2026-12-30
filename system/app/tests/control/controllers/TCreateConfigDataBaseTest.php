<?php
/**
 * SysGen - System Generator with Formdin Framework
 *
 * @author  Bjverde <bjverde@yahoo.com.br>
 * @license https://github.com/bjverde/sysgen/blob/master/LICENSE GPL-3.0
 */

use PHPUnit\Framework\TestCase;

class TCreateConfigDataBaseTest extends TestCase
{
    private $create;

    protected function setUp(): void
    {
        parent::setUp();
        TSysgenSession::setValue(TGeneratorHelper::GEN_SYSTEM_ACRONYM, 'test');
        $_SESSION[APPLICATION_NAME]['DBMS'] = [
            'HOST'     => '127.0.0.1',
            'PORT'     => '3306',
            'DATABASE' => 'db_teste',
            'USER'     => 'usr_teste',
            'PASSWORD' => '123456',
            'TYPE'     => 'mysql',
        ];
        $this->create = new TCreateConfigDataBase();
    }

    protected function tearDown(): void
    {
        $this->create = null;
        parent::tearDown();
    }

    public function testConstructSetsFileName()
    {
        $this->assertSame('maindatabase.php', $this->create->getFileName());
    }

    public function testShowGeneratesDatabaseConfigArray()
    {
        $output = $this->create->show(false);

        $this->assertStringContainsString('"host" => "127.0.0.1"', $output);
        $this->assertStringContainsString('"port" => "3306"', $output);
        $this->assertStringContainsString('"name" => "db_teste"', $output);
        $this->assertStringContainsString('"user" => "usr_teste"', $output);
        $this->assertStringContainsString('"pass" => "123456"', $output);
        $this->assertStringContainsString('"type" => "mysql"', $output);
        $this->assertStringContainsString('"prep" => "1"', $output);
        $this->assertStringContainsString('"char" => "utf8mb4"', $output);
        $this->assertStringContainsString('"zone" => "America/Sao_Paulo"', $output);
        $this->assertStringContainsString('// ,"slog" => "SystemSqlLogService"', $output);
    }

    public function testShowHandlesMissingDbmsSessionKeys()
    {
        unset($_SESSION[APPLICATION_NAME]['DBMS']);
        $output = $this->create->show(false);

        $this->assertStringContainsString('"host" => ""', $output);
        $this->assertStringContainsString('"type" => ""', $output);
    }

    public function testAuditLogsEnabledUncommentsSlogAndGeneratesLogAndPermissionConfigs()
    {
        TSysgenSession::setValue(TableInfo::GEN_ENABLE_AUDIT_LOGS, 'Y');
        try {
            $mainOut = $this->create->show(false);
            $this->assertStringContainsString(',"slog" => "SystemSqlLogService"', $mainOut);
            $this->assertStringNotContainsString('// ,"slog"', $mainOut);

            $logOut = $this->create->showLogConfig(false);
            $this->assertStringContainsString('"name" => "db_teste_log"', $logOut);
            $this->assertStringContainsString('"type" => "mysql"', $logOut);
            $this->assertStringContainsString('"char" => "utf8mb4"', $logOut);

            $permOut = $this->create->showPermissionConfig(false);
            $this->assertStringContainsString('"name" => "db_teste"', $permOut);
            $this->assertStringContainsString('"type" => "mysql"', $permOut);

            // Fallback SQLite quando DBMS não está definido
            unset($_SESSION[APPLICATION_NAME]['DBMS']);
            $this->assertStringContainsString('"name" => "app/database/log.db"', $this->create->showLogConfig(false));
            $this->assertStringContainsString('"name" => "app/database/permission.db"', $this->create->showPermissionConfig(false));
        } finally {
            TSysgenSession::setValue(TableInfo::GEN_ENABLE_AUDIT_LOGS, 'N');
        }
    }
}
