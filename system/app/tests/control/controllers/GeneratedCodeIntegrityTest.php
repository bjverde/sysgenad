<?php
/**
 * SysGen - System Generator with Formdin Framework
 *
 * @author  Bjverde <bjverde@yahoo.com.br>
 * @license https://github.com/bjverde/sysgen/blob/master/LICENSE GPL-3.0
 */

use PHPUnit\Framework\TestCase;

/**
 * Testes de integridade do código gerado:
 * 1) Validação de sintaxe PHP (php -l) para todos os geradores PHP;
 * 2) Execução real em SQLite in-memory para validar idempotência de permissions_sysgen.sql.
 */
class GeneratedCodeIntegrityTest extends TestCase
{
    private $sampleCols;

    protected function setUp(): void
    {
        parent::setUp();
        TSysgenSession::setValue(TGeneratorHelper::GEN_SYSTEM_ACRONYM, 'test');
        TSysgenSession::setValue('GEN_SYSTEM_VERSION', '1.0.0');
        TSysgenSession::setValue('GEN_SYSTEM_NAME', 'Sistema Teste');
        TSysgenSession::setValue(TableInfo::TP_SYSTEM_THEME, TGeneratorHelper::THEME_ADMIBS5_V8);
        TSysgenSession::setValue(TableInfo::TP_PERSISTENCE, TableInfo::TP_PERSISTENCE_TRECORD);
        TSysgenSession::setValue(TableInfo::TP_FORM_STYLE, TableInfo::TP_FORM_STYLE_FORMDIN);

        $this->sampleCols = [
            'COLUMN_NAME' => ['id', 'categoria_id', 'nome', 'preco', 'ativo', 'dt_cadastro', 'created_at', 'updated_at', 'deleted_at', 'created_by', 'updated_by', 'deleted_by', 'system_unit_id'],
            'DATA_TYPE'   => ['int', 'int', 'varchar', 'decimal', 'boolean', 'date', 'datetime', 'datetime', 'datetime', 'int', 'int', 'int', 'int'],
            'FORMDIN_TYPE' => [
                TCreateFormGeneric::FORMDIN_TYPE_NUMBER,
                TCreateFormGeneric::FORMDIN_TYPE_NUMBER,
                TCreateFormGeneric::FORMDIN_TYPE_TEXT,
                TCreateFormGeneric::FORMDIN_TYPE_NUMBER,
                TCreateFormGeneric::FORMDIN_TYPE_TEXT,
                TCreateFormGeneric::FORMDIN_TYPE_DATE,
                TCreateFormGeneric::FORMDIN_TYPE_DATETIME,
                TCreateFormGeneric::FORMDIN_TYPE_DATETIME,
                TCreateFormGeneric::FORMDIN_TYPE_DATETIME,
                TCreateFormGeneric::FORMDIN_TYPE_NUMBER,
                TCreateFormGeneric::FORMDIN_TYPE_NUMBER,
                TCreateFormGeneric::FORMDIN_TYPE_NUMBER,
                TCreateFormGeneric::FORMDIN_TYPE_NUMBER,
            ],
            'CHAR_MAX'               => [null, null, 120, null, null, null, null, null, null, null, null, null, null],
            'REQUIRED'               => ['true', 'true', 'true', 'false', 'false', 'false', 'false', 'false', 'false', 'false', 'false', 'false', 'false'],
            TableInfo::KEY_TYPE      => [TableInfo::KEY_TYPE_PK, TableInfo::KEY_TYPE_FK, null, null, null, null, null, null, null, null, null, null, TableInfo::KEY_TYPE_FK],
            'REFERENCED_TABLE_NAME'  => [null, 'categoria', null, null, null, null, null, null, null, null, null, null, 'system_unit'],
            'REFERENCED_COLUMN_NAME' => [null, 'id', null, null, null, null, null, null, null, null, null, null, 'id'],
        ];
    }

    private function assertValidPhpSyntax(string $phpCode, string $label): void
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'sysgen_lint_');
        file_put_contents($tmpFile, $phpCode);
        $cmd = escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($tmpFile).' 2>&1';
        $output = [];
        $exitCode = 0;
        exec($cmd, $output, $exitCode);
        @unlink($tmpFile);

        $this->assertSame(0, $exitCode, "Erro de sintaxe PHP em {$label}: ".implode("\n", $output));
    }

    public function testAllGeneratedPhpFilesHaveValidPhpSyntax()
    {
        $listTables = [
            'TABLE_NAME' => ['produto', 'vw_resumo'],
            'TABLE_TYPE' => [TableInfo::TB_TYPE_TABLE, TableInfo::TB_TYPE_VIEW],
        ];

        $model = new TCreateModel('model', 'produto', $this->sampleCols);
        $model->setListInverseFks([['TABLE_NAME' => 'pedido_item', 'COLUMN_NAME' => 'produto_id']]);
        $this->assertValidPhpSyntax($model->show(false), 'TCreateModel');

        $form = new TCreateForm('views', 'produto', $this->sampleCols);
        $form->setTableType(TableInfo::TB_TYPE_TABLE);
        $this->assertValidPhpSyntax($form->show(false), 'TCreateForm (FormDin)');

        $form->setFormStyle(TableInfo::TP_FORM_STYLE_ADIANTI);
        $this->assertValidPhpSyntax($form->show(false), 'TCreateForm (Adianti)');

        $uploadCols = [
            'COLUMN_NAME'  => ['id', 'foto_capa', 'path_pdf', 'anexos'],
            'DATA_TYPE'    => ['int', 'varchar', 'varchar', 'text'],
            'FORMDIN_TYPE' => [
                TCreateFormGeneric::FORMDIN_TYPE_NUMBER,
                TCreateFormGeneric::FORMDIN_TYPE_TEXT,
                TCreateFormGeneric::FORMDIN_TYPE_TEXT,
                TCreateFormGeneric::FORMDIN_TYPE_TEXT,
            ],
        ];
        $uploadForm = new TCreateForm('views', 'arquivo_teste', $uploadCols);
        $uploadForm->setTableType(TableInfo::TB_TYPE_TABLE);
        $this->assertValidPhpSyntax($uploadForm->show(false), 'TCreateForm (Uploads)');

        $uploadList = new TCreateFormList('views', 'arquivo_teste', $uploadCols);
        $uploadList->setTableType(TableInfo::TB_TYPE_TABLE);
        $this->assertValidPhpSyntax($uploadList->show(false), 'TCreateFormList (Uploads)');

        $list = new TCreateFormList('views', 'produto', $this->sampleCols);
        $list->setTableType(TableInfo::TB_TYPE_TABLE);
        $this->assertValidPhpSyntax($list->show(false), 'TCreateFormList');

        $list->addRowAction('action_view', 'ProdutoView', 'onView', 'Visualizar', 'fas:eye #3B82F6');
        $this->assertValidPhpSyntax($list->show(false), 'TCreateFormList (ActionGroup)');

        $rest = new TCreateRestService('service', 'produto', $this->sampleCols);
        $this->assertValidPhpSyntax($rest->show(false), 'TCreateRestService');
        $this->assertValidPhpSyntax(TCreateRestService::buildRestSecureTemplate(), 'rest-secure.php.dist');

        $permMig = new TCreatePermissionMigration();
        $permMig->setListTableNames($listTables);
        $this->assertValidPhpSyntax($permMig->show(false), 'TCreatePermissionMigration');

        $detailCols = [
            'COLUMN_NAME' => ['id', 'produto_id', 'descricao', 'quantidade'],
            'DATA_TYPE'   => ['int', 'int', 'varchar', 'decimal'],
        ];
        $mdGrid = new TCreateMasterDetailForm('views', 'produto', $this->sampleCols, 'produto_item', 'produto_id', $detailCols);
        $this->assertValidPhpSyntax($mdGrid->show(false), 'TCreateMasterDetailForm (DataGrid)');

        $mdList = new TCreateMasterDetailForm('views', 'produto', $this->sampleCols, 'produto_item', 'produto_id', $detailCols);
        $mdList->setMode(TCreateMasterDetailForm::MODE_FIELDLIST);
        $this->assertValidPhpSyntax($mdList->show(false), 'TCreateMasterDetailForm (FieldList)');

        $mdMulti = new TCreateMasterDetailForm('views', 'produto', $this->sampleCols);
        $mdMulti->addDetail('produto_item', 'produto_id', [
            'COLUMN_NAME' => ['id', 'produto_id', 'descricao', 'quantidade', 'preco_unitario'],
            'DATA_TYPE'   => ['int', 'int', 'varchar', 'decimal', 'decimal'],
        ], TCreateMasterDetailForm::MODE_DATAGRID, [
            'qty_column'           => 'quantidade',
            'price_column'         => 'preco_unitario',
            'total_column'         => 'preco',
            'change_action_column' => 'descricao',
        ]);
        $mdMulti->addDetail('produto_anexo', 'produto_id', [
            'COLUMN_NAME' => ['id', 'produto_id', 'titulo', 'quantidade', 'valor'],
            'DATA_TYPE'   => ['int', 'int', 'varchar', 'decimal', 'decimal'],
        ], TCreateMasterDetailForm::MODE_FIELDLIST, [
            'qty_column'   => 'quantidade',
            'price_column' => 'valor',
        ]);
        $this->assertValidPhpSyntax($mdMulti->show(false), 'TCreateMasterDetailForm (Multi-Detail)');
        $this->assertValidPhpSyntax($mdMulti->buildIncrementalPermissionMigration('V003'), 'TCreateMasterDetailForm (Incremental Migration)');

        $report = new TCreateReport('reports', 'vw_resumo', $this->sampleCols);
        $this->assertValidPhpSyntax($report->show(false), 'TCreateReport');

        $mig = new TCreateMigration();
        $mig->addTableSchema('produto', $this->sampleCols);
        $this->assertValidPhpSyntax($mig->show(false), 'TCreateMigration');

        $constants = new TCreateConstants();
        $this->assertValidPhpSyntax($constants->show(false), 'TCreateConstants');

        $dbConfig = new TCreateConfigDataBase();
        $this->assertValidPhpSyntax($dbConfig->show(false), 'TCreateConfigDataBase');
        $this->assertValidPhpSyntax($dbConfig->showLogConfig(false), 'TCreateConfigDataBase (log.php)');
        $this->assertValidPhpSyntax($dbConfig->showPermissionConfig(false), 'TCreateConfigDataBase (permission.php)');

        $dash = new TCreateDashboard();
        $dash->setListTableNames($listTables);
        $this->assertValidPhpSyntax($dash->show(false), 'TCreateDashboard');
    }

    public function testPermissionSqlExecutesIdempotentlyInSqliteMemory()
    {
        if (!extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('Extensão pdo_sqlite não disponível.');
        }

        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $pdo->exec("CREATE TABLE system_program (id INTEGER PRIMARY KEY, name VARCHAR(200), controller VARCHAR(200))");
        $pdo->exec("CREATE TABLE system_group_program (id INTEGER PRIMARY KEY, system_group_id INTEGER, system_program_id INTEGER)");
        $pdo->exec("CREATE TABLE db_migrations (id INTEGER PRIMARY KEY AUTOINCREMENT, script_id VARCHAR(50) UNIQUE, description VARCHAR(255), db_name VARCHAR(100), system_version VARCHAR(20), executed_at TEXT, status TEXT)");

        $permSql = new TCreatePermissionSql();
        $permSql->setListTableNames([
            'TABLE_NAME' => ['tipo_cliente', 'vw_vendas'],
            'TABLE_TYPE' => [TableInfo::TB_TYPE_TABLE, TableInfo::TB_TYPE_VIEW],
        ]);
        $sql = $permSql->show(false);

        // Executa duas vezes para provar idempotência
        $pdo->exec($sql);
        $pdo->exec($sql);

        $progCount  = (int) $pdo->query("SELECT COUNT(*) FROM system_program")->fetchColumn();
        $groupCount = (int) $pdo->query("SELECT COUNT(*) FROM system_group_program")->fetchColumn();
        $migCount   = (int) $pdo->query("SELECT COUNT(*) FROM db_migrations WHERE script_id = 'V001' AND status = 'success'")->fetchColumn();

        $this->assertSame(4, $progCount);
        $this->assertSame(4, $groupCount);
        $this->assertSame(1, $migCount);
    }

    public function testInitialMigrationExecutesUpIdempotentlyAndDownInSqlite()
    {
        if (!extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('Extensão pdo_sqlite não disponível.');
        }

        $dbAlias    = 'sysgen_sqlite_mig_'.uniqid();
        $tmpDbFile  = sys_get_temp_dir().DIRECTORY_SEPARATOR.$dbAlias.'.db';
        $tmpMigFile = sys_get_temp_dir().DIRECTORY_SEPARATOR.'V002CreateInitialSchema_'.uniqid().'.php';
        $cfgFile    = getcwd().DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'config'.DIRECTORY_SEPARATOR.$dbAlias.'.php';

        file_put_contents($cfgFile, "<?php\nreturn ['type' => 'sqlite', 'name' => '".addslashes($tmpDbFile)."', 'prep' => '1'];\n");

        try {
            $mig = new TCreateMigration();
            $mig->setDatabaseName($dbAlias);
            $mig->addTableSchema('categoria', [
                'COLUMN_NAME' => ['id', 'descricao', 'ativo'],
                'DATA_TYPE'   => ['int', 'varchar', 'boolean'],
                'CHAR_MAX'    => [null, 100, null],
                'REQUIRED'    => ['true', 'true', 'false'],
            ]);
            $mig->addTableSchema('produto', $this->sampleCols);

            $code = $mig->show(false);
            $uniqueClass = 'V002CreateInitialSchemaTest'.uniqid();
            $code = str_replace('class V002CreateInitialSchema extends FormDinMigration', 'class '.$uniqueClass.' extends FormDinMigration', $code);
            file_put_contents($tmpMigFile, $code);
            require_once $tmpMigFile;

            /** @var FormDinMigration $instance */
            $instance = new $uniqueClass();
            $this->assertSame('V002', $instance->getVersion());
            $this->assertSame($dbAlias, $instance->getDatabase());

            // Cria tabela de controle db_migrations no SQLite
            $pdo = new PDO('sqlite:'.$tmpDbFile);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->exec("CREATE TABLE db_migrations (id INTEGER PRIMARY KEY AUTOINCREMENT, script_id VARCHAR(50) UNIQUE, description VARCHAR(255), db_name VARCHAR(100), system_version VARCHAR(20), executed_at TEXT, status TEXT)");

            // 1ª execução de up() + registro em db_migrations
            $instance->up();
            $insertTracking = "INSERT INTO db_migrations (script_id, description, db_name, system_version, executed_at, status)
                SELECT 'V002', 'Snapshot inicial', '{$dbAlias}', '1.0.0', CURRENT_TIMESTAMP, 'success'
                WHERE NOT EXISTS (SELECT 1 FROM db_migrations WHERE script_id = 'V002')";
            $pdo->exec($insertTracking);

            $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name IN ('categoria', 'produto') ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);
            $this->assertSame(['categoria', 'produto'], $tables);

            // 2ª execução de up() + registro idempotente (não deve lançar erro nem duplicar)
            $instance->up();
            $pdo->exec($insertTracking);

            $migCount = (int) $pdo->query("SELECT COUNT(*) FROM db_migrations WHERE script_id = 'V002' AND status = 'success'")->fetchColumn();
            $this->assertSame(1, $migCount);

            // Reversão com down()
            $instance->down();
            $tablesAfterDown = $pdo->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name IN ('categoria', 'produto')")->fetchAll(PDO::FETCH_COLUMN);
            $this->assertSame([], $tablesAfterDown);
        } finally {
            $pdo = null;
            @unlink($cfgFile);
            @unlink($tmpMigFile);
            @unlink($tmpDbFile);
        }
    }
}
