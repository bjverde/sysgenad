<?php
/**
 * SysGen - System Generator with Formdin Framework
 *
 * @author  Bjverde <bjverde@yahoo.com.br>
 * @license https://github.com/bjverde/sysgen/blob/master/LICENSE GPL-3.0
 */

use PHPUnit\Framework\TestCase;

class TCreateModelTest extends TestCase
{
    private $create;

    protected function setUp(): void
    {
        parent::setUp();
        TSysgenSession::setValue(TGeneratorHelper::GEN_SYSTEM_ACRONYM, 'test');
        TSysgenSession::setValue(TableInfo::FK_FIELDS_TABLE_SELECTED, null);
        $listColumnsProperties = [
            'COLUMN_NAME'  => ['id_produto', 'nm_produto', 'vl_preco'],
            'DATA_TYPE'    => ['int', 'varchar', 'decimal'],
            'FORMDIN_TYPE' => [
                TCreateFormGeneric::FORMDIN_TYPE_NUMBER,
                TCreateFormGeneric::FORMDIN_TYPE_TEXT,
                TCreateFormGeneric::FORMDIN_TYPE_NUMBER,
            ],
        ];
        $this->create = new TCreateModel('model', 'Produto', $listColumnsProperties);
    }

    protected function tearDown(): void
    {
        TSysgenSession::setValue(TableInfo::FK_FIELDS_TABLE_SELECTED, null);
        $this->create = null;
        parent::tearDown();
    }

    public function testConstructSetsFileNameAndColumns()
    {
        $this->assertSame('Produto.php', $this->create->getFileName());
        $this->assertSame('id_produto', $this->create->getKeyColumnName());
        $this->assertSame(['nm_produto', 'vl_preco'], $this->create->getColumnsWithOutPkTable());
    }

    public function testShowGeneratesTRecordClass()
    {
        $output = $this->create->show(false);

        $this->assertStringContainsString('class Produto extends TRecord', $output);
        $this->assertStringContainsString("const TABLENAME  = 'produto';", $output);
        $this->assertStringContainsString("const PRIMARYKEY = 'id_produto';", $output);
        $this->assertStringContainsString("const IDPOLICY   = 'serial'; // {max, serial, uuid, uuid7}", $output);
        $this->assertStringContainsString('//use SystemChangeLogTrait;', $output);
        $this->assertStringContainsString("parent::addAttribute('nm_produto');", $output);
        $this->assertStringContainsString("parent::addAttribute('vl_preco');", $output);
        $this->assertStringNotContainsString('?>', $output);
    }

    public function testAuditConstantsAndAttributeOrderMatchPessoaExample()
    {
        $listColumnsProperties = [
            'COLUMN_NAME' => [
                'id', 'created_by', 'nome', 'updated_at', 'tipo_cliente_id',
                'deleted_at', 'system_unit_id', 'created_at', 'updated_by', 'deleted_by', 'email'
            ],
            'DATA_TYPE' => ['int', 'int', 'varchar', 'datetime', 'int', 'datetime', 'int', 'datetime', 'int', 'int', 'varchar'],
            TableInfo::KEY_TYPE => [
                TableInfo::KEY_TYPE_PK, null, null, null, TableInfo::KEY_TYPE_FK,
                null, TableInfo::KEY_TYPE_FK, null, null, null, null
            ],
            'REFERENCED_TABLE_NAME' => [
                null, null, null, null, 'tipo_cliente',
                null, 'system_unit', null, null, null, null
            ],
            'REFERENCED_COLUMN_NAME' => [
                null, null, null, null, 'id',
                null, 'id', null, null, null, null
            ],
        ];

        $model = new TCreateModel('model', 'pessoa', $listColumnsProperties);
        $output = $model->show(false);

        $this->assertSame('Pessoa.php', $model->getFileName());
        $this->assertStringContainsString("const CREATEDBY  = 'created_by'; // Auditoria automática de usuário que incluiu o registro", $output);
        $this->assertStringContainsString("const CREATEDAT  = 'created_at'; // Auditoria automática de data e hora de inclusão do registro", $output);
        $this->assertStringContainsString("const UPDATEDBY  = 'updated_by'; // Auditoria automática de usuário que alterou o registro", $output);
        $this->assertStringContainsString("const UPDATEDAT  = 'updated_at'; // Auditoria automática de data e hora de alteração do registro", $output);
        $this->assertStringContainsString("const DELETEDBY  = 'deleted_by'; // Auditoria automática de usuário que excluiu o registro (softdelete)", $output);
        $this->assertStringContainsString("const DELETEDAT  = 'deleted_at'; // Auditoria automática de data e hora de exclusão do registro (softdelete)", $output);
        $this->assertStringContainsString("const CREATEDIN  = 'system_unit_id'; // Grava TSession::getValue('userunitid') no INSERT", $output);
        $this->assertStringContainsString("//const USERBYATT  = 'userid';       // 'userid' (padrão) | 'login' | 'usercustomcode'", $output);

        // Verifica ordem exata dos addAttribute()
        $expectedOrder = [
            "parent::addAttribute('tipo_cliente_id');",
            "parent::addAttribute('nome');",
            "parent::addAttribute('email');",
            "parent::addAttribute('system_unit_id');",
            "parent::addAttribute('created_at');",
            "parent::addAttribute('updated_at');",
            "parent::addAttribute('deleted_at');",
            "parent::addAttribute('created_by');",
            "parent::addAttribute('updated_by');",
            "parent::addAttribute('deleted_by');",
        ];
        $lastPos = -1;
        foreach ($expectedOrder as $line) {
            $pos = strpos($output, $line);
            $this->assertNotFalse($pos, "Linha não encontrada: {$line}");
            $this->assertGreaterThan($lastPos, $pos, "Ordem incorreta em: {$line}");
            $lastPos = $pos;
        }

        // Verifica propriedades e métodos N:1
        $this->assertStringContainsString('private TipoCliente $tipo_cliente;', $output);
        $this->assertStringContainsString('private SystemUnit $system_unit;', $output);
        $this->assertStringContainsString('public function set_tipo_cliente(TipoCliente $object)', $output);
        $this->assertStringContainsString('public function get_tipo_cliente()', $output);
    }

    public function testDeletedByIsOmittedWithoutDeletedAt()
    {
        $listColumnsProperties = [
            'COLUMN_NAME' => ['id', 'nome', 'deleted_by'],
            'DATA_TYPE'   => ['int', 'varchar', 'int'],
        ];
        $model = new TCreateModel('model', 'cliente', $listColumnsProperties);
        $output = $model->show(false);

        $this->assertStringNotContainsString('const DELETEDBY', $output);
        $this->assertStringContainsString("parent::addAttribute('deleted_by');", $output);
    }

    public function testSelfReferencingForeignKey()
    {
        $listColumnsProperties = [
            'COLUMN_NAME'            => ['id', 'nome', 'categoria_pai_id'],
            'DATA_TYPE'              => ['int', 'varchar', 'int'],
            TableInfo::KEY_TYPE      => [TableInfo::KEY_TYPE_PK, null, TableInfo::KEY_TYPE_FK],
            'REFERENCED_TABLE_NAME'  => [null, null, 'categoria'],
            'REFERENCED_COLUMN_NAME' => [null, null, 'id'],
        ];

        $model = new TCreateModel('model', 'categoria', $listColumnsProperties);
        $output = $model->show(false);

        $this->assertStringContainsString('private ?Categoria $categoria_pai = null;', $output);
        $this->assertStringContainsString('public function set_categoria_pai(?Categoria $object)', $output);
        $this->assertStringContainsString('Um registro não pode referenciar a si mesmo.', $output);
        $this->assertStringContainsString('if (empty($this->categoria_pai) && !empty($this->categoria_pai_id))', $output);
    }

    public function testInverseRelationshipsAndCheckDependencies()
    {
        $listColumnsProperties = [
            'COLUMN_NAME' => ['id', 'nome'],
            'DATA_TYPE'   => ['int', 'varchar'],
        ];
        $model = new TCreateModel('model', 'pessoa', $listColumnsProperties);
        $model->setListInverseFks([
            ['TABLE_NAME' => 'pessoa_endereco', 'COLUMN_NAME' => 'pessoa_id'],
        ]);
        $output = $model->show(false);

        $this->assertStringContainsString('public function getPessoaEnderecos()', $output);
        $this->assertStringContainsString("return PessoaEndereco::getObjects(\$criteria);", $output);
        $this->assertStringContainsString('public function delete($id = NULL)', $output);
        $this->assertStringContainsString("parent::checkDependencies('PessoaEndereco', 'pessoa_id', \$id, 'PessoaEndereco');", $output);
    }

    public function testViewOmitsAuditConstantsChangeLogAndDelete()
    {
        $listColumnsProperties = [
            'COLUMN_NAME' => ['id', 'nome', 'created_at', 'created_by'],
            'DATA_TYPE'   => ['int', 'varchar', 'datetime', 'int'],
        ];
        $model = new TCreateModel('model', 'view_pessoas', $listColumnsProperties);
        $model->setTableType(TableInfo::TB_TYPE_VIEW);
        $model->setListInverseFks([
            ['TABLE_NAME' => 'outra_tabela', 'COLUMN_NAME' => 'pessoa_id'],
        ]);
        $output = $model->show(false);

        $this->assertStringContainsString('class ViewPessoas extends TRecord', $output);
        $this->assertStringNotContainsString('CREATEDAT', $output);
        $this->assertStringNotContainsString('CREATEDBY', $output);
        $this->assertStringNotContainsString('SystemChangeLogTrait', $output);
        $this->assertStringNotContainsString('public function delete(', $output);
    }

    public function testUuidPrimaryKeyDetectsUuidPolicy()
    {
        $listColumnsProperties = [
            'COLUMN_NAME'  => ['id', 'descricao'],
            'DATA_TYPE'    => ['varchar', 'varchar'],
            'FORMDIN_TYPE' => [TCreateFormGeneric::FORMDIN_TYPE_TEXT, TCreateFormGeneric::FORMDIN_TYPE_TEXT],
        ];
        $model = new TCreateModel('model', 'documento', $listColumnsProperties);
        $output = $model->show(false);

        $this->assertStringContainsString("const IDPOLICY   = 'uuid'; // {max, serial, uuid, uuid7}", $output);
    }

    public function testHelperMethodsGetParamsAndRemoveUnderline()
    {
        $this->assertSame('?,?', $this->create->getParams());
        $this->assertSame('nmProduto', $this->create->removeUnderline('nm_produto'));
        $this->assertSame(TCreateFormGeneric::FORMDIN_TYPE_NUMBER, $this->create->getColumnPKeyPropertieFormDinType());
        $this->assertSame('?', $this->create->getCharParam());

        $this->assertSame('', $this->create->hasSchema());
        $this->create->setTableSchema('public');
        $this->assertSame('public', $this->create->getTableSchema());
        $this->assertSame('public.', $this->create->hasSchema());
    }

    public function testExtractInverseFksFromSessionAndNonIdFkName()
    {
        TSysgenSession::setValue(TableInfo::FK_FIELDS_TABLE_SELECTED, [
            TableInfo::TABLE_NAME     => ['pedido_item'],
            TableInfo::COLUMN_NAME    => ['produto_id'],
            'REFERENCED_TABLE_NAME'   => ['produto'],
        ]);

        $cols = [
            'COLUMN_NAME'           => ['id', 'cd_categoria', 'nome'],
            'DATA_TYPE'             => ['int', 'int', 'varchar'],
            TableInfo::KEY_TYPE     => [TableInfo::KEY_TYPE_PK, TableInfo::KEY_TYPE_FK, null],
            'REFERENCED_TABLE_NAME' => [null, 'categoria', null],
        ];
        $model = new TCreateModel('model', 'produto', $cols);
        $output = $model->show(false);

        $this->assertStringContainsString('private Categoria $categoria;', $output);
        $this->assertStringContainsString('public function getPedidoItems()', $output);
        $this->assertStringContainsString("parent::checkDependencies('PedidoItem', 'produto_id', \$id, 'PedidoItem');", $output);
    }

    public function testAuditLogsEnabledUncommentsSystemChangeLogTrait()
    {
        TSysgenSession::setValue(TableInfo::GEN_ENABLE_AUDIT_LOGS, 'Y');
        try {
            $output = $this->create->show(false);
            $this->assertStringContainsString('    use SystemChangeLogTrait;', $output);
            $this->assertStringNotContainsString('//use SystemChangeLogTrait;', $output);
        } finally {
            TSysgenSession::setValue(TableInfo::GEN_ENABLE_AUDIT_LOGS, 'N');
        }
    }
}
