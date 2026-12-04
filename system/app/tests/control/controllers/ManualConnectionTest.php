<?php
/**
 * SysGen - System Generator with Formdin Framework
 *
 * @author  Bjverde <bjverde@yahoo.com.br>
 * @license https://github.com/bjverde/sysgen/blob/master/LICENSE GPL-3.0
 */

use PHPUnit\Framework\TestCase;

class ManualConnectionTest extends TestCase
{
    public function testTransFormParamMapsAllKeys()
    {
        $input = [
            'HOST'     => '127.0.0.1',
            'PORT'     => '3306',
            'DATABASE' => 'meu_banco',
            'USER'     => 'root',
            'PASSWORD' => 'secret',
            'TYPE'     => 'mysql',
            'PREP'     => '1',
        ];

        $result = ManualConnection::transFormParam($input);

        $this->assertSame('127.0.0.1', $result['host']);
        $this->assertSame('3306', $result['port']);
        $this->assertSame('meu_banco', $result['name']);
        $this->assertSame('root', $result['user']);
        $this->assertSame('secret', $result['pass']);
        $this->assertSame('mysql', $result['type']);
        $this->assertSame('1', $result['prep']);
        $this->assertSame('meu_banco', $result['file']);
    }

    public function testTransFormParamHandlesMissingKeys()
    {
        $result = ManualConnection::transFormParam([]);

        $this->assertNull($result['host']);
        $this->assertNull($result['port']);
        $this->assertNull($result['name']);
        $this->assertNull($result['user']);
        $this->assertNull($result['pass']);
        $this->assertNull($result['type']);
        $this->assertNull($result['prep']);
        $this->assertNull($result['file']);
    }

    public function testTestConnectionWithSqliteMemory()
    {
        $conn = ManualConnection::testConnection([
            'HOST'     => '',
            'PORT'     => '',
            'DATABASE' => ':memory:',
            'USER'     => '',
            'PASSWORD' => '',
            'TYPE'     => TFormDinPdoConnection::DBMS_SQLITE,
            'PREP'     => 1,
        ]);

        $this->assertInstanceOf(PDO::class, $conn);
    }
}
