<?php
/**
 * SysGen - System Generator with Formdin Framework
 *
 * @author  Bjverde <bjverde@yahoo.com.br>
 * @license https://github.com/bjverde/sysgen/blob/master/LICENSE GPL-3.0
 */

use PHPUnit\Framework\TestCase;

class TCreateFormListTest extends TestCase
{
    private $create;

    protected function setUp(): void
    {
        parent::setUp();
        TSysgenSession::setValue(TGeneratorHelper::GEN_SYSTEM_ACRONYM, 'test');
        TSysgenSession::setValue('EASYLABEL', 'N');
        TSysgenSession::setValue(TableInfo::TP_FORM_STYLE, TableInfo::TP_FORM_STYLE_FORMDIN);
        $listColumnsProperties = [
            'COLUMN_NAME'  => ['id_item', 'categoria_id', 'nm_item', 'vl_preco', 'dt_criacao'],
            'DATA_TYPE'    => ['int', 'int', 'varchar', 'decimal', 'date'],
            'FORMDIN_TYPE' => [
                TCreateFormGeneric::FORMDIN_TYPE_NUMBER,
                TCreateFormGeneric::FORMDIN_TYPE_NUMBER,
                TCreateFormGeneric::FORMDIN_TYPE_TEXT,
                TCreateFormGeneric::FORMDIN_TYPE_NUMBER,
                TCreateFormGeneric::FORMDIN_TYPE_DATE,
            ],
            'CHAR_MAX'              => [null, null, 50, null, null],
            'REQUIRED'              => ['true', 'true', 'true', 'false', 'false'],
            TableInfo::KEY_TYPE     => [TableInfo::KEY_TYPE_PK, TableInfo::KEY_TYPE_FK, null, null, null],
            'REFERENCED_TABLE_NAME' => [null, 'categoria', null, null, null],
        ];
        $this->create = new TCreateFormList('views', 'Item', $listColumnsProperties);
        $this->create->setTableType(TableInfo::TB_TYPE_TABLE);
    }

    protected function tearDown(): void
    {
        $this->create = null;
        parent::tearDown();
    }

    public function testConstructSetsFormListFileNameAndClass()
    {
        $this->assertSame('ItemFormList.php', $this->create->getFileName());
        $this->assertSame('ItemFormList', $this->create->getTableRefClassForm());
    }

    public function testGetSqlOperatorsByType()
    {
        $this->assertSame('like', $this->create->getSqlOperatorsByType(TCreateFormGeneric::FORMDIN_TYPE_TEXT));
        $this->assertSame('=', $this->create->getSqlOperatorsByType(TCreateFormGeneric::FORMDIN_TYPE_NUMBER));
        $this->assertSame('=', $this->create->getSqlOperatorsByType(TCreateFormGeneric::FORMDIN_TYPE_DATE));
        $this->assertSame('=', $this->create->getSqlOperatorsByType(TCreateFormGeneric::FORMDIN_TYPE_DATETIME));
    }

    public function testShowGeneratesModernAdianti8DataGrid()
    {
        $output = $this->create->show(false);

        $this->assertStringContainsString('class ItemFormList extends TPage', $output);
        $this->assertStringContainsString('use Adianti\Base\AdiantiStandardListTrait;', $output);
        $this->assertStringContainsString('use Adianti\Base\AdiantiStandardListExportTrait;', $output);
        $this->assertStringContainsString("\$this->setActiveRecord('Item');", $output);
        $this->assertStringContainsString("\$this->addFilterField('dt_criacao', '>=', 'dt_criacao_ini');", $output);
        $this->assertStringContainsString("\$this->addFilterField('dt_criacao', '<=', 'dt_criacao_fim');", $output);
        $this->assertStringContainsString("new TDBUniqueSearch('categoria_id', 'maindatabase', 'Categoria', 'id', 'nome')", $output);
        $this->assertStringContainsString("\$categoria_id->setMinLength(2);", $output);
        $this->assertStringContainsString("\$categoria_id->setMask('{id} - {nome}');", $output);
        $this->assertStringContainsString("new BootstrapDatagridWrapper(new TDataGrid);", $output);
        $this->assertStringContainsString("new TDataGridColumn('categoria->nome'", $output);
        $this->assertStringContainsString('TFormDinGridTransformer::gridDate($value, $object, $row);', $output);
        $this->assertStringContainsString("\$this->pageNavigation->enableCounters();", $output);
        $this->assertStringContainsString("'exportAsCSV'", $output);
        $this->assertStringContainsString("'exportAsPDF'", $output);
        $this->assertStringContainsString("new TDataGridAction(['ItemForm', 'onEdit']", $output);
        $this->assertStringContainsString("new TAction(['ItemForm', 'onReload'])", $output);
        $this->assertStringContainsString("\$input_search = new TEntry('input_search');", $output);
        $this->assertStringContainsString("\$this->datagrid->enableSearch(\$input_search, 'ID_ITEM, categoria->nome, nm_item, vl_preco, dt_criacao');", $output);
        $this->assertStringContainsString("\$panel->addHeaderWidget(\$input_search);", $output);
        $this->assertStringNotContainsString('TDataGridActionGroup', $output);
        $this->assertStringNotContainsString('?>', $output);
    }

    public function testShowUsesActionGroupWhenMoreThanTwoRowActions()
    {
        $this->create->addRowAction('action_view', 'ItemView', 'onView', 'Visualizar', 'fas:eye #3B82F6');
        $output = $this->create->show(false);

        $this->assertStringContainsString("new TDataGridActionGroup(_t('Actions'), 'fas:th')", $output);
        $this->assertStringContainsString("\$action_group->addHeader(_t('Options'));", $output);
        $this->assertStringContainsString("\$action_group->addAction(\$action_edit);", $output);
        $this->assertStringContainsString("\$action_group->addAction(\$action_view);", $output);
        $this->assertStringContainsString("\$action_group->addSeparator();", $output);
        $this->assertStringContainsString("\$action_group->addAction(\$action_del);", $output);
        $this->assertStringContainsString("\$this->datagrid->addActionGroup(\$action_group);", $output);
    }

    public function testShowCanDisableQuickSearch()
    {
        $this->create->setEnableQuickSearch(false);
        $output = $this->create->show(false);

        $this->assertStringNotContainsString('$this->datagrid->enableSearch', $output);
        $this->assertStringNotContainsString('addHeaderWidget', $output);
    }

    public function testShowUsesDetectedDisplayColumnForFkInFilterAndGrid()
    {
        $this->create->setReferencedTablesColumns([
            'categoria' => [
                'COLUMN_NAME' => ['id', 'descricao', 'created_at'],
                'DATA_TYPE'   => ['int', 'varchar', 'datetime'],
            ],
        ]);
        $output = $this->create->show(false);

        $this->assertStringContainsString("new TDBUniqueSearch('categoria_id', 'maindatabase', 'Categoria', 'id', 'descricao')", $output);
        $this->assertStringContainsString("\$categoria_id->setMask('{id} - {descricao}');", $output);
        $this->assertStringContainsString("new TDataGridColumn('categoria->descricao'", $output);
        $this->assertStringContainsString("categoria->descricao", $output);
    }

    public function testShowForViewIsStrictlyReadOnly()
    {
        $this->create->setTableType(TableInfo::TB_TYPE_VIEW);
        $output = $this->create->show(false);

        $this->assertStringNotContainsString("new TDataGridAction(['ItemForm', 'onEdit']", $output);
        $this->assertStringNotContainsString("'onDelete'", $output);
        $this->assertStringNotContainsString("_t('Register')", $output);
    }

    public function testShowBooleanAndDateTimeColumnsAndProcedure()
    {
        $cols = [
            'COLUMN_NAME'  => ['id', 'fl_ativo', 'dt_evento'],
            'DATA_TYPE'    => ['int', 'boolean', 'datetime'],
            'FORMDIN_TYPE' => [
                TCreateFormGeneric::FORMDIN_TYPE_NUMBER,
                TCreateFormGeneric::FORMDIN_TYPE_TEXT,
                TCreateFormGeneric::FORMDIN_TYPE_DATETIME,
            ],
        ];
        $list = new TCreateFormList('views', 'evento', $cols);
        $list->setTableType(TableInfo::TB_TYPE_TABLE);
        $output = $list->show(false);

        $this->assertStringContainsString('TFormDinGridTransformer::gridDateTime($value, $object, $row);', $output);
        $this->assertStringContainsString('badge bg-success', $output);

        $list->setTableType(TableInfo::TB_TYPE_PROCEDURE);
        $outputProc = $list->show(false);
        $this->assertStringNotContainsString('BootstrapDatagridWrapper', $outputProc);
    }

    public function testShowUploadColumnsRenderTransformersInGridAndNotTFileInSearch()
    {
        $cols = [
            'COLUMN_NAME'  => ['id', 'foto_capa', 'url_arquivo'],
            'DATA_TYPE'    => ['int', 'varchar', 'varchar'],
            'FORMDIN_TYPE' => [
                TCreateFormGeneric::FORMDIN_TYPE_NUMBER,
                TCreateFormGeneric::FORMDIN_TYPE_TEXT,
                TCreateFormGeneric::FORMDIN_TYPE_TEXT,
            ],
        ];
        $list = new TCreateFormList('views', 'galeria', $cols);
        $list->setTableType(TableInfo::TB_TYPE_TABLE);
        $output = $list->show(false);

        $this->assertStringNotContainsString('new TFile(', $output);
        $this->assertStringContainsString('new TImage($value)', $output);
        $this->assertStringContainsString('download.php?file=', $output);
    }
}
