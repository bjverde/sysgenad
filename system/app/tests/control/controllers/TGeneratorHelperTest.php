<?php
/**
 * SysGen - System Generator with Formdin Framework
 * Download Formdin Framework: https://github.com/bjverde/formDin
 *
 * @author  Bjverde <bjverde@yahoo.com.br>
 * @license https://github.com/bjverde/sysgen/blob/master/LICENSE GPL-3.0
 * @link    https://github.com/bjverde/sysgen
 *
 * PHP Version 5.6
 */

$path = __DIR__.'/../../';
require_once $path.'mockDatabase.php';

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Error\Warning;

class TGeneratorHelperTest extends TestCase
{
    private $mockDatabase;
    
    /**
     * Prepares the environment before running a test.
     */
    protected function setUp(): void {
        TSysgenSession::setValue(TGeneratorHelper::GEN_SYSTEM_ACRONYM, 'test');
        parent::setUp();
        $this->mockDatabase = new mockDatabase();
    }
    
    /**
     * Cleans up the environment after running a test.
     */
    protected function tearDown(): void {
        parent::tearDown();
    }
    
    public function testGetGenSystemAcronym(){
        $expected = 'test';        
        $result = TGeneratorHelper::getGenSystemAcronym();
        $this->assertEquals( $expected, $result);
    }

    public function testToPascalCase(){
        $this->assertSame('', TGeneratorHelper::toPascalCase(''));
        $this->assertSame('Produto', TGeneratorHelper::toPascalCase('produto'));
        $this->assertSame('Produto', TGeneratorHelper::toPascalCase('PRODUTO'));
        $this->assertSame('TipoCliente', TGeneratorHelper::toPascalCase('tipo_cliente'));
        $this->assertSame('TipoCliente', TGeneratorHelper::toPascalCase('TIPO_CLIENTE'));
        $this->assertSame('TipoCliente', TGeneratorHelper::toPascalCase('tipoCliente'));
    }

    public function testIsLegacyDaoVoMode(){
        TSysgenSession::setValue(TableInfo::TP_PERSISTENCE, null);
        $this->assertFalse(TGeneratorHelper::isLegacyDaoVoMode());

        TSysgenSession::setValue(TableInfo::TP_PERSISTENCE, TableInfo::TP_PERSISTENCE_TRECORD);
        $this->assertFalse(TGeneratorHelper::isLegacyDaoVoMode());

        TSysgenSession::setValue(TableInfo::TP_PERSISTENCE, TableInfo::TP_PERSISTENCE_DAO_VO);
        $this->assertTrue(TGeneratorHelper::isLegacyDaoVoMode());
    }

    public function testShowAbaDBMSAndShowMsg(){
        $this->assertTrue(TGeneratorHelper::showAbaDBMS('mysql', 'mysql'));
        $this->assertFalse(TGeneratorHelper::showAbaDBMS('mysql', 'pgsql'));

        $this->assertStringContainsString('class="success"', TGeneratorHelper::showMsg(1, 'Ok'));
        $this->assertStringContainsString('class="failure"', TGeneratorHelper::showMsg(0, 'Erro'));
        $this->assertStringContainsString('class="alert"', TGeneratorHelper::showMsg(-1, 'Aviso'));
        $this->assertSame('Texto<br>', TGeneratorHelper::showMsg(99, 'Texto'));
    }

    public function testValidateFolderName(){
        TGeneratorHelper::validateFolderName('meu_sistema_01');
        $this->assertTrue(true);

        try {
            TGeneratorHelper::validateFolderName('sistema inválido!');
            $this->fail('Deveria lançar DomainException');
        } catch (DomainException $e) {
            $this->assertSame(Message::SYSTEM_ACRONYM_INVALID, $e->getMessage());
        }

        try {
            TGeneratorHelper::validateFolderName(12345);
            $this->fail('Deveria lançar DomainException para não-string');
        } catch (DomainException $e) {
            $this->assertSame(Message::SYSTEM_ACRONYM_INVALID, $e->getMessage());
        }
    }

    public function testValidateListsAndGetters(){
        TGeneratorHelper::validateListTableNames(['a']);
        TGeneratorHelper::validateListColumnsProperties(['COLUMN_NAME' => ['id']]);

        $this->assertIsArray(TGeneratorHelper::getListFKTypeScreenReferenced());
        $this->assertIsArray(TGeneratorHelper::getListTypeSystem());
        $this->assertIsArray(TGeneratorHelper::getListTheme());
        $this->assertStringEndsWith('test', TGeneratorHelper::getPathNewSystem());

        try {
            TGeneratorHelper::validateListTableNames([]);
            $this->fail('Esperava InvalidArgumentException');
        } catch (InvalidArgumentException $e) {
            $this->assertSame(Message::ERRO_LIST_TABLE_EMPTY, $e->getMessage());
        }

        try {
            TGeneratorHelper::validateListColumnsProperties('invalido');
            $this->fail('Esperava InvalidArgumentException');
        } catch (InvalidArgumentException $e) {
            $this->assertSame(Message::ERRO_LIST_COLUMNS_NOT_ARRAY, $e->getMessage());
        }
    }

    public function testValidatePDOAndDBMSWithMockHtml(){
        $html = new class {
            public $messages = [];
            public function add($msg) { $this->messages[] = $msg; }
        };

        $this->assertTrue(TGeneratorHelper::testar('PDO', $html));
        $this->assertFalse(TGeneratorHelper::testar('extensao_inexistente_xyz', $html));
        $this->assertTrue(TGeneratorHelper::validatePDO(TFormDinPdoConnection::DBMS_MYSQL, $html));
        TGeneratorHelper::validateDBMS(TFormDinPdoConnection::DBMS_MYSQL, $html);
        TGeneratorHelper::validateDBMS(TFormDinPdoConnection::DBMS_SQLITE, $html);
        TGeneratorHelper::validateDBMS(TFormDinPdoConnection::DBMS_SQLSERVER, $html);
        TGeneratorHelper::validateDBMS(TFormDinPdoConnection::DBMS_POSTGRES, $html);
        TGeneratorHelper::validateDBMS(TFormDinPdoConnection::DBMS_ORACLE, $html);
        TGeneratorHelper::validateDBMS(TFormDinPdoConnection::DBMS_FIREBIRD, $html);
        TGeneratorHelper::validateDBMS(TFormDinPdoConnection::DBMS_ACCESS, $html);
        $this->assertNotEmpty($html->messages);
    }

    public function testGetConfigByDBMSAllDrivers(){
        $method = new ReflectionMethod(TGeneratorHelper::class, 'getConfigByDBMS');
        foreach ([
            TFormDinPdoConnection::DBMS_MYSQL,
            TFormDinPdoConnection::DBMS_SQLSERVER,
            TFormDinPdoConnection::DBMS_POSTGRES,
            TFormDinPdoConnection::DBMS_SQLITE,
            'other',
        ] as $driver) {
            TSysgenSession::setValue('DBMS', ['TYPE' => $driver, 'VERSION' => null]);
            $cfg = $method->invoke(null);
            $this->assertArrayHasKey('SCHEMA', $cfg);
            $this->assertArrayHasKey('TPGRID', $cfg);
        }
    }

    public function testMkDirCreatesDirectory(){
        $tmpDir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'sysgen_mkdir_'.uniqid();
        TGeneratorHelper::mkDir($tmpDir);
        $this->assertDirectoryExists($tmpDir);
        @rmdir($tmpDir);
    }
    
    public function testGetConfigGridSqlServer_ScreenPagination()
    {
        $result = FormDinHelper::GRID_SCREEN_PAGINATION;
        $DBMS = array('VERSION'=>TableInfo::DBMS_VERSION_SQLSERVER_2012_LT);
        TSysgenSession::setValue('DBMS', $DBMS);
        $expected = TGeneratorHelper::getConfigGridSqlServer(TFormDinPdoConnection::DBMS_SQLSERVER);
        $this->assertEquals($expected, $result);
    }
    
    public function testGetConfigGridSqlServer_SqlPagination()
    {
        $result = FormDinHelper::GRID_SQL_PAGINATION;
        $DBMS = array('VERSION'=>TableInfo::DBMS_VERSION_SQLSERVER_2012_GTE);
        TSysgenSession::setValue('DBMS', $DBMS);        
        $expected = TGeneratorHelper::getConfigGridSqlServer(TFormDinPdoConnection::DBMS_SQLSERVER);
        $this->assertEquals($expected, $result);
    }
    
    public function addRowFieldSelectedTable($listFieldSelectedTable
                                            ,$COLUMN_NAME
                                            ,$KEY_TYPE
                                            ,$REFERENCED_TABLE_NAME
                                            ,$REFERENCED_COLUMN_NAME
                                            )
    {
        $listFieldSelectedTable['COLUMN_NAME'][]=$COLUMN_NAME;
        $listFieldSelectedTable['KEY_TYPE'][]=$KEY_TYPE;
        $listFieldSelectedTable['REFERENCED_TABLE_NAME'][]=$REFERENCED_TABLE_NAME;
        $listFieldSelectedTable['REFERENCED_COLUMN_NAME'][]=$REFERENCED_COLUMN_NAME;
        return $listFieldSelectedTable;
    }
    
    public function testRemoveFieldsDuplicateOnSelectedTable_FailNull()
    {
        $this->expectException(InvalidArgumentException::class);
        $listFieldsTable = null;        
        $this->assertNull( TGeneratorHelper::removeFieldsDuplicateOnSelectedTables($listFieldsTable) );
    }
    
    public function testRemoveFieldsDuplicateOnSelectedTable_FailArrayNull()
    {
        $this->expectException(InvalidArgumentException::class);
        $listFieldsTable = array();
        $this->assertNull( TGeneratorHelper::removeFieldsDuplicateOnSelectedTables($listFieldsTable) );
    }
    
    public function testRemoveFieldsDuplicateOnSelectedTable_FailString()
    {
        $this->expectException(InvalidArgumentException::class);
        $listFieldsTable = 'xxx';
        $this->assertNull( TGeneratorHelper::removeFieldsDuplicateOnSelectedTables($listFieldsTable) );
    }
    
    
    public function testRemoveFieldsDuplicateOnSelectedTable_OkNoDuplicate()
    {
        $listFieldsTable = array();
        $listFieldsTable = $this->addRowFieldSelectedTable($listFieldsTable,'idCarro','PK',null,null);
        $listFieldsTable = $this->addRowFieldSelectedTable($listFieldsTable,'idMarca','FK','marca','idMarca');
        $listFieldsTable = $this->addRowFieldSelectedTable($listFieldsTable,'nmCarro',null,null,null);
        $listFieldsTable = $this->addRowFieldSelectedTable($listFieldsTable,'anoCarro',null,null,null);
        
        $expected = $listFieldsTable;
        
        $result = TGeneratorHelper::removeFieldsDuplicateOnSelectedTables($listFieldsTable);
        $sizeResult = CountHelper::count($result['COLUMN_NAME']);
        $this->assertEquals( 4, $sizeResult);
        $this->assertEquals($expected, $result);
    }
    
    /*
    public function testRemoveFieldsDuplicateOnSelectedTable_OkRemoveDuplicate()
    {
        $listFieldsTable = array();
        $listFieldsTable = $this->addRowFieldSelectedTable($listFieldsTable,'idCarro','PK',null,null);
        $listFieldsTable = $this->addRowFieldSelectedTable($listFieldsTable,'idMarca','FK','marca','idMarca');
        $listFieldsTable = $this->addRowFieldSelectedTable($listFieldsTable,'idMarca','UNIQUE','marca','idMarca');
        $listFieldsTable = $this->addRowFieldSelectedTable($listFieldsTable,'nmCarro',null,null,null);
        $listFieldsTable = $this->addRowFieldSelectedTable($listFieldsTable,'anoCarro',null,null,null);
        
        $expected = ArrayHelper::formDinDeleteRowByKeyIndex($listFieldsTable, 2);
        $expected = $expected['formarray'];
        
        $result = TGeneratorHelper::removeFieldsDuplicateOnSelectedTables($listFieldsTable);
        $sizeResult = CountHelper::count($result['COLUMN_NAME']);
        $this->assertEquals( 4, $sizeResult);
        $this->assertEquals($expected, $result);
    }
    */
    
    public function testValidateListTableNames_null()
    {
        $this->expectException(InvalidArgumentException::class);
        TGeneratorHelper::validateListTableNames(null);
    }
    
    public function testValidateListTableNames_string()
    {
        $this->expectException(InvalidArgumentException::class);
        TGeneratorHelper::validateListTableNames('x');
    }
    
    public function testValidateListColumnsProperties_null()
    {
        $this->expectException(InvalidArgumentException::class);
        TGeneratorHelper::validateListColumnsProperties(null);
    }
    
    public function testValidateListColumnsProperties_string()
    {
        $this->expectException(InvalidArgumentException::class);
        TGeneratorHelper::validateListColumnsProperties('x');
    }
}
