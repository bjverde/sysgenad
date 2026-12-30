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

    private function removeDirRecursive($dir)
    {
        if (!is_dir($dir)) {
            return;
        }
        $it = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($it as $file) {
            if ($file->isDir()) {
                @rmdir($file->getRealPath());
            } else {
                @unlink($file->getRealPath());
            }
        }
        @rmdir($dir);
    }

    public function testValidatePDOAndDBMS()
    {
        $html = new class {
            public $messages = [];
            public function add($msg) { $this->messages[] = $msg; }
        };
        $this->assertFalse(TGeneratorHelper::validatePDOAndDBMS('driver_inexistente_xyz', $html));
        if (extension_loaded('pdo_sqlite')) {
            $this->assertTrue(TGeneratorHelper::validatePDOAndDBMS(TFormDinPdoConnection::DBMS_SQLITE, $html));
        }
    }

    public function testGetConfigGridMySqlAndPostgresql()
    {
        $_SESSION[APPLICATION_NAME]['DBMS'] = ['VERSION' => TableInfo::DBMS_VERSION_MYSQL_8_LT];
        $this->assertSame(FormDinHelper::GRID_SQL_PAGINATION, TGeneratorHelper::getConfigGridMySql(TFormDinPdoConnection::DBMS_MYSQL));

        $_SESSION[APPLICATION_NAME]['DBMS'] = ['VERSION' => TableInfo::DBMS_VERSION_POSTGRES_95_LT];
        $this->assertSame(FormDinHelper::GRID_SCREEN_PAGINATION, TGeneratorHelper::getConfigGridPostgresql(TFormDinPdoConnection::DBMS_POSTGRES));

        $_SESSION[APPLICATION_NAME]['DBMS'] = ['VERSION' => TableInfo::DBMS_VERSION_POSTGRES_96_GTE];
        $this->assertSame(FormDinHelper::GRID_SQL_PAGINATION, TGeneratorHelper::getConfigGridPostgresql(TFormDinPdoConnection::DBMS_POSTGRES));
    }

    public function testLoadTablesFromDatabaseCachedAndLoadTablesSelected()
    {
        $_SESSION[APPLICATION_NAME][TableInfo::LIST_TABLES_DB] = [
            'TABLE_SCHEMA' => ['public', 'public'],
            'TABLE_NAME'   => ['cliente', 'vw_clientes'],
            'TABLE_TYPE'   => [TableInfo::TB_TYPE_TABLE, TableInfo::TB_TYPE_VIEW],
            'idSelected'   => ['publiccliente3TABLE', 'publicvw_clientes2VIEW'],
        ];
        $all = TGeneratorHelper::loadTablesFromDatabase();
        $this->assertCount(2, $all['TABLE_NAME']);

        TSysgenSession::setValue('idTableSelected', ['publiccliente3TABLE']);
        $selected = TGeneratorHelper::loadTablesSelected();
        $this->assertSame(['cliente'], $selected['TABLE_NAME']);

        unset($_SESSION[APPLICATION_NAME][TableInfo::LIST_TABLES_DB]);
        TSysgenSession::setValue('idTableSelected', null);
    }

    public function testGetFKTypeScreenReferenced()
    {
        TSysgenSession::setValue(TableInfo::FK_FIELDS_TABLE_SELECTED, [
            TableInfo::ID_COLUMN_FK_SRSELECTED   => ['publicprodutocategoria_id'],
            TableInfo::FK_TYPE_SCREEN_REFERENCED => [TCreateForm::FORM_FKTYPE_AUTOCOMPLETE],
        ]);
        $listFields = [
            TableInfo::COLUMN_NAME => ['id', 'categoria_id'],
            TableInfo::KEY_TYPE    => [TableInfo::KEY_TYPE_PK, TableInfo::KEY_TYPE_FK],
        ];

        $this->assertNull(TGeneratorHelper::getFKTypeScreenReferencedSelected('produto', 'public', $listFields, 0));
        $this->assertSame(
            TCreateForm::FORM_FKTYPE_AUTOCOMPLETE,
            TGeneratorHelper::getFKTypeScreenReferencedSelected('produto', 'public', $listFields, 1)
        );
        TSysgenSession::setValue(TableInfo::FK_FIELDS_TABLE_SELECTED, null);
    }

    public function testGetUrlNewSystem()
    {
        $prevHost = $_SERVER['HTTP_HOST'] ?? null;
        $prevUri  = $_SERVER['REQUEST_URI'] ?? null;
        $prevName = $_SERVER['SERVER_NAME'] ?? null;
        $prevPort = $_SERVER['SERVER_PORT'] ?? null;
        $_SERVER['HTTP_HOST']   = 'localhost';
        $_SERVER['SERVER_NAME'] = 'localhost';
        $_SERVER['SERVER_PORT'] = '80';
        $_SERVER['REQUEST_URI'] = '/sysgenad/system/engine.php?class=Gen04';

        $url = TGeneratorHelper::getUrlNewSystem();
        $this->assertStringEndsWith('test', $url);

        if ($prevHost === null) { unset($_SERVER['HTTP_HOST']); } else { $_SERVER['HTTP_HOST'] = $prevHost; }
        if ($prevUri === null)  { unset($_SERVER['REQUEST_URI']); } else { $_SERVER['REQUEST_URI'] = $prevUri; }
        if ($prevName === null) { unset($_SERVER['SERVER_NAME']); } else { $_SERVER['SERVER_NAME'] = $prevName; }
        if ($prevPort === null) { unset($_SERVER['SERVER_PORT']); } else { $_SERVER['SERVER_PORT'] = $prevPort; }
    }

    public function testAllCreateFileMethodsGenerateExpectedFiles()
    {
        $tmpAcronym = 'system/tmp/phpunit_helper_'.uniqid();
        TSysgenSession::setValue(TGeneratorHelper::GEN_SYSTEM_ACRONYM, $tmpAcronym);
        TSysgenSession::setValue('GEN_SYSTEM_VERSION', '1.0.0');
        TSysgenSession::setValue('GEN_SYSTEM_NAME', 'Teste Helper');
        TSysgenSession::setValue(TableInfo::TP_SYSTEM, TGeneratorHelper::TP_SYSTEM_FORM_REST);
        TSysgenSession::setValue(TableInfo::TP_PERSISTENCE, TableInfo::TP_PERSISTENCE_DAO_VO);
        TSysgenSession::setValue(TableInfo::TP_SYSTEM_THEME, TGeneratorHelper::THEME_ADMIBS5_V8);
        TSysgenSession::setValue(TableInfo::TP_GRID_FROM_LIST, TableInfo::TP_GRID_FROM_LIST_AD);
        TSysgenSession::setValue('DT_VIEW', Message::MASK_DT_BR);
        TSysgenSession::setValue('DT_DB', Message::MASK_DT_ISO);
        TSysgenSession::setValue('DBMS', ['TYPE' => TFormDinPdoConnection::DBMS_MYSQL, 'HOST' => '127.0.0.1', 'DATABASE' => 'db']);

        $basePath = TGeneratorHelper::getPathNewSystem();
        try {
            TGeneratorHelper::mkDir($basePath.DS.'app'.DS.'config');
            TGeneratorHelper::mkDir($basePath.DS.'app'.DS.'model'.DS.'maindatabase');
            TGeneratorHelper::mkDir($basePath.DS.'app'.DS.'control'.DS.'maindatabase'.DS.'dao');
            TGeneratorHelper::mkDir($basePath.DS.'app'.DS.'control'.DS.'maindatabase'.DS.'controllers');
            TGeneratorHelper::mkDir($basePath.DS.'app'.DS.'control'.DS.'maindatabase'.DS.'views');

            $listTables = [
                'TABLE_NAME' => ['produto', 'vw_resumo'],
                'TABLE_TYPE' => [TableInfo::TB_TYPE_TABLE, TableInfo::TB_TYPE_VIEW],
            ];
            $cols = [
                'COLUMN_NAME'  => ['id', 'nome', 'preco'],
                'DATA_TYPE'    => ['int', 'varchar', 'decimal'],
                'FORMDIN_TYPE' => [
                    TCreateFormGeneric::FORMDIN_TYPE_NUMBER,
                    TCreateFormGeneric::FORMDIN_TYPE_TEXT,
                    TCreateFormGeneric::FORMDIN_TYPE_NUMBER,
                ],
                'CHAR_MAX' => [null, 100, null],
                'REQUIRED' => ['true', 'true', 'false'],
            ];

            TGeneratorHelper::createFileConstants();
            TGeneratorHelper::createFileConfigDataBase();
            TGeneratorHelper::createApiIndexAndRouter($listTables);
            TGeneratorHelper::createFileMenu($listTables);
            TGeneratorHelper::createFilePermissionsSql($listTables);
            TGeneratorHelper::createFilePermissionsMigration($listTables);
            TGeneratorHelper::createFileDashboard($listTables);
            TGeneratorHelper::createFilesFormControllerModelFromTable('produto', $cols, null, TableInfo::TB_TYPE_TABLE);
            TSysgenSession::setValue(TableInfo::GEN_REPORT_TABLES, 'Y');
            TGeneratorHelper::createFilesForms('produto', $cols, null, TableInfo::TB_TYPE_TABLE);
            TGeneratorHelper::createFilesForms('vw_resumo', $cols, null, TableInfo::TB_TYPE_VIEW);
            TGeneratorHelper::createFileMasterDetail('produto', $cols, 'produto_item', 'produto_id', [
                'COLUMN_NAME' => ['id', 'produto_id', 'qtd'],
                'DATA_TYPE'   => ['int', 'int', 'int'],
            ]);
            TGeneratorHelper::createFileInitialMigration(['produto' => $cols]);

            $this->assertFileExists($basePath.DS.'app'.DS.'config'.DS.'application.php');
            $this->assertFileExists($basePath.DS.'app'.DS.'config'.DS.'maindatabase.php');
            $this->assertFileExists($basePath.DS.'app'.DS.'service'.DS.'rest-routes.htaccess');
            $this->assertFileExists($basePath.DS.'rest-secure.php.dist');
            $this->assertFileExists($basePath.DS.'app'.DS.'service'.DS.'ProdutoRestService.php');
            $this->assertFileExists($basePath.DS.'menu.xml');
            $this->assertFileExists($basePath.DS.'app'.DS.'control'.DS.'WelcomeView.php');
            $this->assertFileExists($basePath.DS.'app'.DS.'database'.DS.'permissions_sysgen.sql');
            $this->assertFileExists($basePath.DS.'app'.DS.'database'.DS.'migrations'.DS.'V001CreateSysGenPermissions.php');
            $this->assertFileExists($basePath.DS.'app'.DS.'database'.DS.'migrations'.DS.'V002CreateInitialSchema.php');
            $this->assertFileExists($basePath.DS.'app'.DS.'model'.DS.'maindatabase'.DS.'Produto.php');
            $this->assertFileExists($basePath.DS.'app'.DS.'control'.DS.'maindatabase'.DS.'dao'.DS.'ProdutoDAO.class.php');
            $this->assertFileExists($basePath.DS.'app'.DS.'control'.DS.'maindatabase'.DS.'dao'.DS.'ProdutoVO.class.php');
            $this->assertFileExists($basePath.DS.'app'.DS.'control'.DS.'maindatabase'.DS.'controllers'.DS.'ProdutoController.class.php');
            $this->assertFileExists($basePath.DS.'app'.DS.'control'.DS.'maindatabase'.DS.'views'.DS.'ProdutoForm.php');
            $this->assertFileExists($basePath.DS.'app'.DS.'control'.DS.'maindatabase'.DS.'views'.DS.'ProdutoFormList.php');
            $this->assertFileExists($basePath.DS.'app'.DS.'control'.DS.'maindatabase'.DS.'views'.DS.'ProdutoMasterDetailForm.php');
            $this->assertFileExists($basePath.DS.'app'.DS.'control'.DS.'maindatabase'.DS.'reports'.DS.'ProdutoReport.php');
            $this->assertFileExists($basePath.DS.'app'.DS.'control'.DS.'maindatabase'.DS.'reports'.DS.'VwResumoReport.php');
        } finally {
            $this->removeDirRecursive($basePath);
            TSysgenSession::setValue(TableInfo::GEN_REPORT_TABLES, 'N');
            TSysgenSession::setValue(TGeneratorHelper::GEN_SYSTEM_ACRONYM, 'test');
        }
    }

    public function testBuildMasterDetailOptionsAndCreateFromConfig()
    {
        $fks = [
            'TABLE_NAME'            => ['pedido_item', 'categoria'],
            'COLUMN_NAME'           => ['pedido_id', 'categoria_pai_id'],
            'REFERENCED_TABLE_NAME' => ['pedido', 'categoria'],
        ];
        $options = TGeneratorHelper::buildMasterDetailOptionsFromFks($fks);
        $this->assertCount(1, $options);
        $this->assertArrayHasKey('pedido|pedido_item|pedido_id', $options);
        $this->assertSame('Pedido -> PedidoItem (pedido_id)', $options['pedido|pedido_item|pedido_id']);

        $acronym = 'sysgen_md_'.uniqid();
        TSysgenSession::setValue(TGeneratorHelper::GEN_SYSTEM_ACRONYM, $acronym);
        $basePath = TGeneratorHelper::getPathNewSystem();
        try {
            $fieldsByTable = [
                'pedido' => [
                    'COLUMN_NAME' => ['id', 'dt_pedido'],
                    'DATA_TYPE'   => ['int', 'date'],
                ],
                'pedido_item' => [
                    'COLUMN_NAME' => ['id', 'pedido_id', 'qtd'],
                    'DATA_TYPE'   => ['int', 'int', 'int'],
                ],
            ];
            $generated = TGeneratorHelper::createFilesMasterDetailFromConfig(
                ['pedido|pedido_item|pedido_id'],
                $fieldsByTable,
                TCreateMasterDetailForm::MODE_FIELDLIST
            );
            $this->assertSame(['PedidoMasterDetailForm.php'], $generated);
            $this->assertFileExists($basePath.DS.'app'.DS.'control'.DS.'maindatabase'.DS.'views'.DS.'PedidoMasterDetailForm.php');
        } finally {
            $this->removeDirRecursive($basePath);
            TSysgenSession::setValue(TGeneratorHelper::GEN_SYSTEM_ACRONYM, 'test');
        }
    }
}
